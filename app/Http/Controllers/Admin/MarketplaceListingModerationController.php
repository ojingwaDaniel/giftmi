<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MarketplaceListingReviewRequest;
use App\MarketplaceListingStatus;
use App\Models\MarketplaceListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MarketplaceListingModerationController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', MarketplaceListing::class);

        $listings = MarketplaceListing::query()
            ->where('status', MarketplaceListingStatus::PendingReview)
            ->with('sellerProfile:id,business_name,user_id', 'sellerProfile.user:id,name,email')
            ->latest('submitted_at')
            ->paginate(20);

        return view('admin.marketplace-listings.index', compact('listings'));
    }

    public function review(MarketplaceListingReviewRequest $request, MarketplaceListing $listing): RedirectResponse
    {
        Gate::authorize('moderate', $listing);

        DB::transaction(function () use ($request, $listing): void {
            $listing = MarketplaceListing::query()->lockForUpdate()->findOrFail($listing->id);
            abort_unless($listing->status === MarketplaceListingStatus::PendingReview, 409);

            $listing->update([
                'status' => $request->validated('decision') === 'publish'
                    ? MarketplaceListingStatus::Published
                    : MarketplaceListingStatus::Rejected,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $request->validated('review_notes'),
            ]);
        });

        return redirect()->route('admin.marketplace-listings.index')
            ->with('status', $request->validated('decision') === 'publish'
                ? 'Listing published on the marketplace.'
                : 'Listing returned to the seller with review notes.');
    }
}
