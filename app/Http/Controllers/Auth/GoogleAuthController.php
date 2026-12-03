<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\SellerApplicationStatus;
use App\Services\CustomerCartService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->googleIsConfigured()) {
            return redirect()->route('login')->with('status', 'Google sign-in is not available right now. Please sign in with your email and password.');
        }

        $state = Str::random(48);
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_oauth_account_type', $request->query('account_type') === 'seller' ? 'seller' : 'customer');

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->googleRedirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request, CustomerCartService $customerCartService): RedirectResponse
    {
        $expectedState = $request->session()->pull('google_oauth_state');
        $accountType = $request->session()->pull('google_oauth_account_type', 'customer');

        if ($request->filled('error')) {
            return redirect()->route('login')->with('status', 'Google sign-in was cancelled. You can try again or use your password.');
        }

        if (! is_string($expectedState) || ! $request->filled('state') || ! hash_equals($expectedState, $request->string('state')->toString())) {
            return redirect()->route('login')->with('status', 'That Google sign-in link expired. Please try again.');
        }

        if (! $this->googleIsConfigured() || ! $request->filled('code')) {
            return redirect()->route('login')->with('status', 'Google could not complete sign-in. Please try again or use your password.');
        }

        try {
            $tokenResponse = Http::asForm()->acceptJson()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'code' => $request->string('code')->toString(),
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->googleRedirectUri(),
                'grant_type' => 'authorization_code',
            ]);

            if (! $tokenResponse->successful() || ! is_string($tokenResponse->json('access_token'))) {
                Log::warning('Google sign-in token exchange failed.', ['status' => $tokenResponse->status()]);

                return redirect()->route('login')->with('status', 'Google could not complete sign-in. Please try again or use your password.');
            }

            $profileResponse = Http::withToken($tokenResponse->json('access_token'))
                ->acceptJson()
                ->timeout(10)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');

            if (! $profileResponse->successful()) {
                Log::warning('Google sign-in profile lookup failed.', ['status' => $profileResponse->status()]);

                return redirect()->route('login')->with('status', 'Google could not verify your account. Please try again or use your password.');
            }
        } catch (ConnectionException $exception) {
            report($exception);

            return redirect()->route('login')->with('status', 'Google sign-in is temporarily unavailable. Please try again or use your password.');
        }

        $googleProfile = $profileResponse->json();
        $googleId = is_array($googleProfile) ? ($googleProfile['sub'] ?? null) : null;
        $email = is_array($googleProfile) && is_string($googleProfile['email'] ?? null)
            ? mb_strtolower(trim($googleProfile['email']))
            : null;
        $emailIsVerified = filter_var($googleProfile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! is_string($googleId) || $googleId === '' || ! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $emailIsVerified) {
            return redirect()->route('login')->with('status', 'Use a Google account with a verified email address to continue.');
        }

        $account = DB::transaction(function () use ($googleId, $email, $googleProfile): ?array {
            $user = User::query()->where('google_id', $googleId)->lockForUpdate()->first();

            if (! $user) {
                $user = User::query()
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();
            }

            if ($user && $user->google_id && ! hash_equals($user->google_id, $googleId)) {
                return null;
            }

            if (! $user) {
                $customerRole = Role::query()->firstOrCreate(
                    ['name' => 'customer'],
                    ['label' => 'Customer'],
                );
                $name = is_string($googleProfile['name'] ?? null) && trim($googleProfile['name']) !== ''
                    ? trim($googleProfile['name'])
                    : str($email)->before('@')->replace(['.', '_', '-'], ' ')->title()->toString();

                $user = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Str::random(64),
                    'google_id' => $googleId,
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
                $user->roles()->attach($customerRole);

                return ['user' => $user];
            }

            $user->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            return ['user' => $user];
        });

        if ($account === null) {
            return redirect()->route('login')->with('status', 'This email is connected to a different Google account. Sign in with your password or contact Giftmi support.');
        }

        /** @var User $user */
        $user = $account['user'];
        Auth::login($user);
        $request->session()->regenerate();
        $customerCartService->mergeGuestCart($request, $user);

        if ($user->hasRole('super_administrator') || $user->hasRole('administrator')) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($accountType === 'seller') {
            $sellerProfile = $user->sellerProfile;

            if (! $sellerProfile || $sellerProfile->status === SellerApplicationStatus::Rejected) {
                return redirect()->route('seller.application.create')->with('status', 'Your Google sign-in is connected to your account. Complete your seller application below to finish registration and begin onboarding.');
            }

            return redirect()->intended(route('seller.dashboard'));
        }

        if ($user->hasRole('seller') || $user->sellerProfile()->exists()) {
            return redirect()->intended(route('seller.dashboard'));
        }

        return redirect()->intended(route('customer.dashboard'));
    }

    private function googleIsConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled($this->googleRedirectUri());
    }

    private function googleRedirectUri(): string
    {
        $applicationUrl = rtrim((string) config('app.url'), '/');
        $redirectUri = trim((string) config('services.google.redirect'));

        if ($redirectUri === '') {
            return $applicationUrl.'/auth/google/callback';
        }

        return str_replace(['${APP_URL}', '$APP_URL'], $applicationUrl, $redirectUri);
    }
}
