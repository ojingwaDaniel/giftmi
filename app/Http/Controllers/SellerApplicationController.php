<?php

namespace App\Http\Controllers;

use App\Http\Requests\SellerApplicationRequest;
use App\Models\SellerProfile;
use App\Models\MarketplaceCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class SellerApplicationController extends Controller
{
    public function create(): View
    {
        $existingApplication = auth()->user()->sellerProfile;

        if ($existingApplication) {
            return view('seller.application.status', ['sellerProfile' => $existingApplication]);
        }

        Gate::authorize('create', SellerProfile::class);

        return view('seller.application.create', [
            'businessCategories' => MarketplaceCategory::query()
                ->where('is_active', true)
                ->whereIn('category_type', ['seller', 'both'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['name', 'slug']),
        ]);
    }

    public function store(SellerApplicationRequest $request): RedirectResponse
    {
        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, &$storedPaths): void {
                $brandAssetPaths = [];
                $attributes = $request->safe()->only([
                    'business_name', 'business_description', 'business_category', 'business_type',
                    'business_address', 'business_phone', 'business_registration_number',
                ]);

                foreach (['business_logo', 'business_banner'] as $imageField) {
                    if ($request->hasFile($imageField)) {
                        $path = $request->file($imageField)->store('seller-applications/brand-assets', 'local');
                        if ($path === false) {
                            throw new RuntimeException('The seller brand asset could not be stored.');
                        }

                        $storedPaths[] = $path;
                        $attributes[$imageField.'_path'] = $path;
                        $brandAssetPaths[$imageField] = $path;
                    }
                }

                $sellerProfile = $request->user()->sellerProfile()->create($attributes);

                foreach ($brandAssetPaths as $imageField => $path) {
                    $sellerProfile->verificationDocuments()->create([
                        'document_type' => $imageField,
                        'file_path' => $path,
                    ]);
                }

                foreach ($request->file('verification_documents', []) as $document) {
                    $path = $document->store('seller-applications/documents', 'local');
                    if ($path === false) {
                        throw new RuntimeException('A seller verification document could not be stored.');
                    }

                    $storedPaths[] = $path;
                    $sellerProfile->verificationDocuments()->create([
                        'document_type' => 'business_verification',
                        'file_path' => $path,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        return redirect()->route('seller.dashboard')
            ->with('status', 'Your seller application has been submitted for review.');
    }
}
