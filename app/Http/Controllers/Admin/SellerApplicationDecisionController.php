<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SellerReviewRequest;
use App\Models\Role;
use App\Models\SellerProfile;
use App\SellerApplicationStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class SellerApplicationDecisionController extends Controller
{
    public function approve(SellerReviewRequest $request, SellerProfile $sellerProfile): RedirectResponse
    {
        DB::transaction(function () use ($request, $sellerProfile): void {
            $sellerProfile = SellerProfile::query()->lockForUpdate()->findOrFail($sellerProfile->id);
            abort_unless($sellerProfile->status === SellerApplicationStatus::Pending, 409);

            $sellerProfile->update([
                'status' => SellerApplicationStatus::Approved,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $request->validated('review_notes'),
            ]);
            $sellerProfile->verificationDocuments()->where('status', 'pending')->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $sellerRole = Role::query()->firstOrCreate(
                ['name' => 'seller'],
                ['label' => 'Seller'],
            );
            $sellerProfile->user->roles()->syncWithoutDetaching([$sellerRole->id]);
        });

        return redirect()->route('admin.seller-applications.show', $sellerProfile)
            ->with('status', 'Seller application approved.');
    }

    public function reject(SellerReviewRequest $request, SellerProfile $sellerProfile): RedirectResponse
    {
        DB::transaction(function () use ($request, $sellerProfile): void {
            $sellerProfile = SellerProfile::query()->lockForUpdate()->findOrFail($sellerProfile->id);
            abort_unless($sellerProfile->status === SellerApplicationStatus::Pending, 409);

            $sellerProfile->update([
                'status' => SellerApplicationStatus::Rejected,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $request->validated('review_notes'),
            ]);
            $sellerProfile->verificationDocuments()->where('status', 'pending')->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'review_notes' => $request->validated('review_notes'),
            ]);
        });

        return redirect()->route('admin.seller-applications.show', $sellerProfile)
            ->with('status', 'Seller application rejected.');
    }
}
