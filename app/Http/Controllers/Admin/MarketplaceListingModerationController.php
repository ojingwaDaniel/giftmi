<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MarketplaceListingReviewRequest;
use App\MarketplaceListingStatus;
use App\Models\MarketplaceListing;
use App\Services\ListingSubmissionSnapshot;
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
            ->with(['sellerProfile:id,business_name,user_id', 'sellerProfile.user:id,name,email', 'categoryRecord:id,name,slug', 'occasions:id,name'])
            ->latest('submitted_at')
            ->paginate(20);

        $snapshots = app(ListingSubmissionSnapshot::class);
        $listings->getCollection()->each(function (MarketplaceListing $listing) use ($snapshots): void {
            $listing->setAttribute('submission_changes', $snapshots->changes($listing->previous_submission, $listing));
        });

        return view('admin.marketplace-listings.index', compact('listings'));
    }

    public function review(MarketplaceListingReviewRequest $request, MarketplaceListing $listing): RedirectResponse
    {
        Gate::authorize('moderate', $listing);

        DB::transaction(function () use ($request, $listing): void {
            $listing = MarketplaceListing::query()->lockForUpdate()->findOrFail($listing->id);
            abort_unless($listing->status === MarketplaceListingStatus::PendingReview, 409);
            $isApproved = $request->validated('decision') === 'publish';
            $previousSubmission = $isApproved
                ? null
                : app(ListingSubmissionSnapshot::class)->capture($listing);

            $listing->update([
                'status' => $isApproved
                    ? MarketplaceListingStatus::Published
                    : MarketplaceListingStatus::Rejected,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $request->validated('review_notes'),
                'previous_submission' => $previousSubmission,
            ]);
        });

        return redirect()->route('admin.marketplace-listings.index')
            ->with('status', $request->validated('decision') === 'publish'
                ? 'Listing published on the marketplace.'
                : 'Listing returned to the seller with review notes.');
    }
}
