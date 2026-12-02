<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellerPayoutRequest;
use App\Services\PaystackGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class PayoutController extends Controller
{
    public function index(): View
    {
        $daysUntilWednesday = (3 - (int) now()->dayOfWeek + 7) % 7;

        return view('admin.payouts.index', [
            'active' => 'payouts',
            'requests' => SellerPayoutRequest::query()->with('sellerProfile')->latest('requested_at')->paginate(25),
            'isPayoutDay' => now()->isWednesday(),
            'nextPayoutDate' => now()->startOfDay()->addDays($daysUntilWednesday),
        ]);
    }

    public function dispatch(SellerPayoutRequest $sellerPayoutRequest, PaystackGateway $paystack): RedirectResponse
    {
        abort_unless(now()->isWednesday(), 409, 'Paystack payout transfers can only be dispatched on Wednesdays.');

        $payout = $sellerPayoutRequest->load('sellerProfile');
        abort_unless($payout->status === 'pending' && $payout->sellerProfile?->payout_recipient_code, 409);
        $claimed = SellerPayoutRequest::query()->whereKey($payout->id)->where('status', 'pending')->update(['status' => 'processing']);
        abort_unless($claimed === 1, 409, 'This payout is already being processed.');
        try {
            $transfer = $paystack->initiateTransfer((int) round((float) $payout->amount * 100), $payout->sellerProfile->payout_recipient_code, $payout->paystack_reference, 'Merrivanta seller payout');
        } catch (Throwable $exception) {
            report($exception);
            $payout->update(['status' => 'processing', 'admin_note' => 'Paystack response needs reconciliation before retrying to prevent a duplicate transfer.']);
            $payout->sellerOrders()->update(['payout_status' => 'processing']);
            return back()->with('status', 'Paystack could not confirm the transfer request. It is held for reconciliation to prevent duplicate payment.');
        }

        $payout->update(['status' => $transfer['status'] === 'otp' ? 'otp_required' : ($transfer['status'] === 'success' ? 'paid' : 'processing'), 'paystack_transfer_code' => $transfer['transfer_code']]);
        if ($transfer['status'] === 'success') {
            $this->markPaid($payout);
        } else {
            $payout->sellerOrders()->update(['payout_status' => $transfer['status'] === 'otp' ? 'otp_required' : 'processing']);
        }

        return back()->with('status', $transfer['status'] === 'otp' ? 'Paystack requires an OTP to finalize this payout.' : 'The payout transfer has been submitted to Paystack.');
    }

    public function finalize(Request $request, SellerPayoutRequest $sellerPayoutRequest, PaystackGateway $paystack): RedirectResponse
    {
        $validated = $request->validate(['otp' => ['required', 'digits:6']]);
        abort_unless($sellerPayoutRequest->status === 'otp_required' && $sellerPayoutRequest->paystack_transfer_code, 409);
        $claimed = SellerPayoutRequest::query()->whereKey($sellerPayoutRequest->id)->where('status', 'otp_required')->update(['status' => 'processing']);
        abort_unless($claimed === 1, 409, 'This transfer is already being finalized.');
        $sellerPayoutRequest->sellerOrders()->update(['payout_status' => 'processing']);
        try {
            $result = $paystack->finalizeTransfer($sellerPayoutRequest->paystack_transfer_code, $validated['otp']);
        } catch (Throwable $exception) {
            report($exception);
            $sellerPayoutRequest->update(['status' => 'otp_required']);
            $sellerPayoutRequest->sellerOrders()->update(['payout_status' => 'otp_required']);
            return back()->withErrors(['otp' => 'Paystack could not finalize this transfer. Check the OTP and retry.']);
        }
        if (($result['status'] ?? null) === 'success') {
            DB::transaction(function () use ($sellerPayoutRequest): void {
                $sellerPayoutRequest->update(['status' => 'paid', 'processed_at' => now(), 'admin_note' => null]);
                $this->markPaid($sellerPayoutRequest);
            });
        }

        return back()->with('status', 'Paystack transfer finalization status: '.($result['status'] ?? 'pending').'.');
    }

    private function markPaid(SellerPayoutRequest $payout): void
    {
        $payout->update(['status' => 'paid', 'processed_at' => now()]);
        $payout->sellerOrders()->update(['payout_status' => 'paid', 'payout_reference' => $payout->paystack_reference]);
    }
}
