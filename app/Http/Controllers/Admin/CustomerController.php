<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('manage_marketplace'), 403);

        $customers = User::query()
            ->with('roles:id,name,label')
            ->whereHas('roles', fn ($query) => $query->where('name', 'customer'))
            ->whereDoesntHave('sellerProfile')
            ->latest()
            ->paginate(25);

        return view('admin.customers.index', compact('customers'));
    }
}
