<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\SellerOrder;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SellerReportController extends Controller
{
    public function store(Request $request, SellerOrder $sellerOrder): RedirectResponse
    {
        $sellerOrder->loadMissing(['order', 'sellerProfile']);
        abort_unless(
            $sellerOrder->order?->user_id === $request->user()->id
                && $sellerOrder->order?->payment_status === 'paid'
                && $sellerOrder->status === 'delivered'
                && $sellerOrder->customer_confirmed_at !== null,
            404,
        );

        $reasons = [
            'damaged_item' => 'Item arrived damaged',
            'wrong_or_missing_item' => 'Wrong or missing item',
            'not_as_described' => 'Item or service was not as described',
            'service_not_delivered' => 'Service was not delivered',
            'delivery_problem' => 'Delivery was late or not completed',
            'seller_communication' => 'Seller communication or conduct',
            'other' => 'Other issue with this order',
        ];

        $validated = $request->validate([
            'reason' => ['required', 'string', 'in:'.implode(',', array_keys($reasons))],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        SupportTicket::query()->create([
            'user_id' => $request->user()->id,
            'order_id' => $sellerOrder->order_id,
            'seller_profile_id' => $sellerOrder->seller_profile_id,
            'type' => 'seller_report',
            'subject' => 'Order issue · '.$reasons[$validated['reason']],
            'message' => $validated['message'],
            'status' => 'open',
        ]);

        return back()->with('status', 'Your report has been sent to Giftmi support for review.');
    }
}
