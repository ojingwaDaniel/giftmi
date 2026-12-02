<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(): View
    {
        return view('admin.support.index', [
            'tickets' => SupportTicket::query()->with(['user:id,name,email', 'order:id,order_number', 'sellerProfile:id,business_name'])->latest()->paginate(25),
            'active' => 'support',
            'statusMessage' => session('status'),
        ]);
    }

    public function reply(Request $request, SupportTicket $supportTicket): RedirectResponse
    {
        $validated = $request->validate([
            'admin_reply' => ['required', 'string', 'max:5000'],
            'status' => ['required', 'in:open,resolved'],
        ]);
        $supportTicket->update([
            'admin_reply' => $validated['admin_reply'],
            'status' => $validated['status'],
            'replied_at' => now(),
        ]);

        return back()->with('status', 'Support ticket updated.');
    }
}
