<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SellerFollowController extends Controller
{
    public function store(Request $request, SellerProfile $sellerProfile): JsonResponse
    {
        abort_unless($sellerProfile->status->value === 'approved' && $sellerProfile->user_id !== $request->user()->id, 404);
        $request->user()->followedSellers()->syncWithoutDetaching([$sellerProfile->id]);

        return response()->json(['following' => true]);
    }

    public function destroy(Request $request, SellerProfile $sellerProfile): JsonResponse
    {
        $request->user()->followedSellers()->detach($sellerProfile->id);

        return response()->json(['following' => false]);
    }
}
