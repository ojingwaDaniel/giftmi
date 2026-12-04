<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\CustomerCartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, CustomerCartService $customerCartService): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();
        if ($user->canShop()) {
            $customerCartService->mergeGuestCart($request, $user);
        }

        if ($user->hasRole('super_administrator') || $user->hasRole('administrator')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('seller') || $user->sellerProfile()->exists()) {
            return redirect()->intended(route('seller.dashboard'));
        }

        return $user->hasRole('customer')
            ? redirect()->intended(route('customer.dashboard'))
            : redirect()->route('home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
