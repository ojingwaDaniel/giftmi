<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Mail\AdminSellerPayoutRequested;
use App\Models\SellerOrder;
use App\Models\User;
use App\Services\PaystackGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PayoutController extends Controller
{
    public function index(Request $request, PaystackGateway $paystack): View
    {
        $profile = $request->user()->sellerProfile()->firstOrFail();
        try { $banks = $paystack->banks(); } catch (Throwable $exception) { report($exception); $banks = []; }
        $eligibleAmount = $profile->sellerOrders()->where('payout_status', 'eligible')->whereNull('payout_request_id')->whereNotNull('customer_confirmed_at')->whereHas('order', fn ($query) => $query->where('payment_status', 'paid'))->sum('seller_amount');
        $isPayoutDay = now()->isWednesday();
        $daysUntilWednesday = (3 - (int) now()->dayOfWeek + 7) % 7;
        $nextPayoutDate = now()->startOfDay()->addDays($daysUntilWednesday);

        return view('seller.payouts.index', [
            'profile' => $profile,
            'banks' => $banks,
            'eligibleAmount' => (float) $eligibleAmount,
            'isPayoutDay' => $isPayoutDay,
            'nextPayoutDate' => $nextPayoutDate,
            'requests' => $profile->payoutRequests()->latest()->paginate(20),
            'dashboardUrl' => route('seller.dashboard'),
            'listingUrl' => route('seller.listings.index'),
            'ordersUrl' => route('seller.orders.index'),
            'payoutUrl' => route('seller.payouts.index'),
            'homeUrl' => route('home'),
            'logoutUrl' => route('logout'),
        ]);
    }

    public function saveBank(Request $request, PaystackGateway $paystack): RedirectResponse
    {
        $profile = $request->user()->sellerProfile()->firstOrFail();
        $banks = $paystack->banks();
        $validated = $request->validate(['bank_code' => ['required', 'string', \Illuminate\Validation\Rule::in(array_column($banks, 'code'))], 'account_number' => ['required', 'digits:10']]);
        $bank = collect($banks)->firstWhere('code', $validated['bank_code']);
        try {
            $resolved = $paystack->resolveBankAccount($validated['account_number'], $validated['bank_code']);
            $recipientCode = $paystack->createTransferRecipient($resolved['account_name'], $resolved['account_number'], $validated['bank_code']);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['bank_code' => 'Paystack could not verify this account. Check the account details and try again.'])->withInput();
        }
        $profile->update([
            'payout_bank_code' => $validated['bank_code'], 'payout_bank_name' => $bank['name'],
            'payout_account_name' => $resolved['account_name'], 'payout_account_number' => $resolved['account_number'],
            'payout_details_verified_at' => now(), 'payout_recipient_code' => $recipientCode,
        ]);

        return back()->with('status', 'Your bank account has been verified and saved.');
    }

    public function requestPayout(Request $request): RedirectResponse
    {
        if (! now()->isWednesday()) {
            return back()->withErrors(['payout' => 'Payout requests are available on Wednesdays. Please return on '.$this->nextWednesdayLabel().'.']);
        }

        $profile = $request->user()->sellerProfile()->firstOrFail();
        abort_unless($profile->payout_details_verified_at && $profile->payout_recipient_code, 409, 'Verify your bank account before requesting a payout.');

        $payout = DB::transaction(function () use ($profile) {
            $eligible = $profile->sellerOrders()->where('payout_status', 'eligible')->whereNull('payout_request_id')->whereNotNull('customer_confirmed_at')->whereHas('order', fn ($query) => $query->where('payment_status', 'paid'))->lockForUpdate()->get();
            $amount = (float) $eligible->sum('seller_amount');
            abort_if($amount < 0.01, 409, 'There is no confirmed balance available to request.');
            $payout = $profile->payoutRequests()->create([
                'amount' => $amount, 'currency' => 'NGN', 'status' => 'pending',
                'paystack_reference' => 'MVPAY-'.Str::upper(Str::random(16)), 'requested_at' => now(),
            ]);
            $profile->sellerOrders()->whereIn('id', $eligible->modelKeys())->update(['payout_request_id' => $payout->id, 'payout_status' => 'requested']);

            return $payout->load('sellerProfile.user');
        });

        try {
            $adminEmails = User::query()->whereHas('roles', fn ($query) => $query->whereIn('name', ['administrator', 'super_administrator']))->pluck('email')->filter()->all();
            if ($adminEmails !== []) {
                Mail::to($adminEmails)->send(new AdminSellerPayoutRequested($payout));
            }
        } catch (Throwable $exception) {
            report($exception);
        }

        return back()->with('status', 'Your payout request has been sent to Giftmi for processing.');
    }

    private function nextWednesdayLabel(): string
    {
        $daysUntilWednesday = (3 - (int) now()->dayOfWeek + 7) % 7;

        return now()->startOfDay()->addDays($daysUntilWednesday)->format('l, F j');
    }
}
