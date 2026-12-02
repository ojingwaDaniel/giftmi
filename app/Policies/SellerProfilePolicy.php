<?php

namespace App\Policies;

use App\Models\SellerProfile;
use App\Models\User;
use App\SellerApplicationStatus;

class SellerProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('review_sellers');
    }

    public function view(User $user, SellerProfile $sellerProfile): bool
    {
        return $user->id === $sellerProfile->user_id || $user->hasPermission('review_sellers');
    }

    public function create(User $user): bool
    {
        if (! $user->canShop()) {
            return false;
        }

        $sellerProfile = $user->sellerProfile()->first();

        return ! $sellerProfile || $sellerProfile->status === SellerApplicationStatus::Rejected;
    }

    public function review(User $user, SellerProfile $sellerProfile): bool
    {
        return $user->hasPermission('review_sellers')
            && $sellerProfile->status === SellerApplicationStatus::Pending;
    }
}
