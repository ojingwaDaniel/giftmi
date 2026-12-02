<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        SupportTicket::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'type' => 'feedback',
            'status' => 'open',
        ]);

        return redirect()->route('seller.dashboard')->with('status', 'Thank you. Your feedback has been sent to Giftmi.');
    }
}
