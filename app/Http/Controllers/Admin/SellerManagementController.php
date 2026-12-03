<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use App\SellerApplicationStatus;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SellerManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeManagement($request);
        $states = config('marketplace.states');
        $selectedState = $request->query('state');

        $sellerProfiles = SellerProfile::query()
            ->with([
                'user:id,name,email,city,state',
                'businessCategory:id,name,slug',
                'listings' => function (HasMany $query): void {
                    $query->select([
                        'id', 'seller_profile_id', 'type', 'title', 'description', 'category',
                        'price', 'currency', 'status', 'sku', 'stock_quantity',
                        'duration_minutes', 'service_location', 'image_path', 'updated_at',
                    ])
                    ->with('categoryRecord:id,name,slug')
                    ->latest('updated_at');
                },
            ])
            ->when(in_array($selectedState, $states, true), fn ($query) => $query->where('business_state', $selectedState))
            ->when($selectedState === 'unlisted', fn ($query) => $query->whereNull('business_state'))
            ->withCount('listings')
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.sellers.index', compact('sellerProfiles', 'states', 'selectedState'));
    }

    public function updateLocation(Request $request, SellerProfile $sellerProfile): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'business_city' => ['nullable', 'string', 'max:100'],
            'business_state' => ['nullable', Rule::in(config('marketplace.states'))],
        ]);

        if (filled($validated['business_city'] ?? null) !== filled($validated['business_state'] ?? null)) {
            return back()->withErrors(['business_city' => 'Enter both the business city and state, or leave both blank.']);
        }

        $sellerProfile->update([
            'business_city' => $validated['business_city'] ?? null,
            'business_state' => $validated['business_state'] ?? null,
        ]);

        return back()->with('status', 'Seller business location updated.');
    }

    public function suspend(Request $request, SellerProfile $sellerProfile): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate(['review_notes' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($request, $sellerProfile, $validated): void {
            $sellerProfile = SellerProfile::query()->lockForUpdate()->findOrFail($sellerProfile->id);
            abort_unless($sellerProfile->status === SellerApplicationStatus::Approved, 409);

            $sellerProfile->update([
                'status' => SellerApplicationStatus::Suspended,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'],
            ]);
        });

        return back()->with('status', 'Seller access suspended. Existing listings are no longer shown publicly.');
    }

    public function reinstate(Request $request, SellerProfile $sellerProfile): RedirectResponse
    {
        $this->authorizeManagement($request);

        DB::transaction(function () use ($request, $sellerProfile): void {
            $sellerProfile = SellerProfile::query()->lockForUpdate()->findOrFail($sellerProfile->id);
            abort_unless($sellerProfile->status === SellerApplicationStatus::Suspended, 409);

            $sellerProfile->update([
                'status' => SellerApplicationStatus::Approved,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => null,
            ]);
        });

        return back()->with('status', 'Seller access reinstated.');
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('manage_marketplace'), 403);
    }
}
