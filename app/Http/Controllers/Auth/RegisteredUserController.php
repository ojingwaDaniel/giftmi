<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\CustomerCartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, CustomerCartService $customerCartService): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $customerRole = Role::query()->firstOrCreate(
                ['name' => 'customer'],
                ['label' => 'Customer'],
            );
            $user = User::query()->create($request->safe()->only(['name', 'email', 'password']));
            $user->roles()->attach($customerRole);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $customerCartService->mergeGuestCart($request, $user);

        if ($request->validated('account_type') === 'seller') {
            return redirect()->route('seller.application.create');
        }

        return redirect()->intended(route('customer.dashboard'));
    }
}
