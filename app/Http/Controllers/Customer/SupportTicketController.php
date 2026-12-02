<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SupportTicketController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string', 'in:support,feedback'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:5000'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ]);
        $orderId = $validated['order_id'] ?? null;

        if ($orderId) {
            abort_unless(Order::query()->whereKey($orderId)->where('user_id', $request->user()->id)->exists(), 404);
        }

        SupportTicket::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'order_id' => $orderId,
            'type' => $validated['type'] ?? 'support',
            'status' => 'open',
        ]);

        return redirect()->route('customer.dashboard')->with('status', 'Your support request has been sent.');
    }
}
