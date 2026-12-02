<?php

namespace App\Policies;

use App\MarketplaceListingStatus;
use App\Models\MarketplaceListing;
use App\Models\User;
use App\SellerApplicationStatus;

class MarketplaceListingPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $this->approvedSeller($user) || $user->hasPermission('moderate_products');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, MarketplaceListing $marketplaceListing): bool
    {
        return $marketplaceListing->status === MarketplaceListingStatus::Published
            && $marketplaceListing->sellerProfile?->status === SellerApplicationStatus::Approved;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->approvedSeller($user);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, MarketplaceListing $marketplaceListing): bool
    {
        return $this->owns($user, $marketplaceListing)
            && $this->approvedSeller($user)
            && in_array($marketplaceListing->status, [
                MarketplaceListingStatus::Draft,
                MarketplaceListingStatus::Rejected,
                MarketplaceListingStatus::Published,
            ], true);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, MarketplaceListing $marketplaceListing): bool
    {
        return $this->owns($user, $marketplaceListing)
            && $this->approvedSeller($user)
            && in_array($marketplaceListing->status, [
                MarketplaceListingStatus::Draft,
                MarketplaceListingStatus::Rejected,
            ], true);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, MarketplaceListing $marketplaceListing): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, MarketplaceListing $marketplaceListing): bool
    {
        return false;
    }

    public function moderate(User $user, MarketplaceListing $marketplaceListing): bool
    {
        return $user->hasPermission('moderate_products')
            && $marketplaceListing->status === MarketplaceListingStatus::PendingReview;
    }

    private function approvedSeller(User $user): bool
    {
        return $user->hasRole('seller')
            && $user->sellerProfile?->status === SellerApplicationStatus::Approved;
    }

    private function owns(User $user, MarketplaceListing $marketplaceListing): bool
    {
        return $marketplaceListing->sellerProfile?->user_id === $user->id;
    }
}
