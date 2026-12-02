<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use App\SellerApplicationStatus;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SellerManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeManagement($request);

        $sellerProfiles = SellerProfile::query()
            ->with([
                'user:id,name,email',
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
            ->withCount('listings')
            ->latest()
            ->paginate(25);

        return view('admin.sellers.index', compact('sellerProfiles'));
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
