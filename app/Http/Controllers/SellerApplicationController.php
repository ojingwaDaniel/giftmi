<?php

namespace App\Http\Controllers;

use App\Http\Requests\SellerApplicationRequest;
use App\Models\MarketplaceCategory;
use App\Models\SellerProfile;
use App\SellerApplicationStatus;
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

        if ($existingApplication && $existingApplication->status !== SellerApplicationStatus::Rejected) {
            return view('seller.application.status', ['sellerProfile' => $existingApplication]);
        }

        Gate::authorize('create', SellerProfile::class);

        return view('seller.application.create', [
            'sellerProfile' => $existingApplication,
            'businessCategories' => MarketplaceCategory::query()
                ->where('is_active', true)
                ->whereIn('category_type', ['seller', 'both'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['name', 'slug']),
            'states' => config('marketplace.states'),
        ]);
    }

    public function store(SellerApplicationRequest $request): RedirectResponse
    {
        $storedPaths = [];
        $isReapplication = false;
        $uploadDisk = config('filesystems.seller_uploads_disk', 'local');

        try {
            DB::transaction(function () use ($request, $uploadDisk, &$storedPaths, &$isReapplication): void {
                $attributes = $request->safe()->only([
                    'business_name', 'business_description', 'business_category', 'business_type',
                    'business_address', 'business_city', 'business_state', 'business_phone', 'business_registration_number',
                ]);
                $brandAssetPaths = [];

                foreach (['business_logo', 'business_banner'] as $imageField) {
                    if ($request->hasFile($imageField)) {
                        $path = $request->file($imageField)->store('seller-applications/brand-assets', $uploadDisk);
                        if ($path === false) {
                            throw new RuntimeException('The seller brand asset could not be stored.');
                        }

                        $storedPaths[] = $path;
                        $attributes[$imageField.'_path'] = $path;
                        $brandAssetPaths[$imageField] = $path;
                    }
                }

                $sellerProfile = $request->user()->sellerProfile()->lockForUpdate()->first();

                if ($sellerProfile) {
                    abort_unless($sellerProfile->status === SellerApplicationStatus::Rejected, 409);
                    $isReapplication = true;
                    $sellerProfile->update([
                        ...$attributes,
                        'status' => SellerApplicationStatus::Pending,
                        'reviewed_by' => null,
                        'reviewed_at' => null,
                        'review_notes' => null,
                    ]);
                } else {
                    $sellerProfile = $request->user()->sellerProfile()->create($attributes);
                }

                foreach ($brandAssetPaths as $imageField => $path) {
                    if ($isReapplication) {
                        $sellerProfile->verificationDocuments()
                            ->where('document_type', $imageField)
                            ->update(['status' => 'superseded']);
                    }

                    $sellerProfile->verificationDocuments()->create([
                        'document_type' => $imageField,
                        'file_path' => $path,
                    ]);
                }

                $verificationDocuments = $request->file('verification_documents') ?? [];

                if ($isReapplication && count($verificationDocuments)) {
                    $sellerProfile->verificationDocuments()
                        ->where('document_type', 'business_verification')
                        ->update(['status' => 'superseded']);
                }

                foreach ($verificationDocuments as $document) {
                    $path = $document->store('seller-applications/documents', $uploadDisk);
                    if ($path === false) {
                        throw new RuntimeException('A seller verification document could not be stored.');
                    }

                    $storedPaths[] = $path;
                    $sellerProfile->verificationDocuments()->create([
                        'document_type' => 'business_verification',
                        'file_path' => $path,
                    ]);
                }

                $defaultPickup = $sellerProfile->pickupAddresses()->where('is_default', true)->first();
                if (! $defaultPickup && trim((string) $sellerProfile->business_address) !== '') {
                    $sellerProfile->pickupAddresses()->create([
                        'label' => 'Business address', 'contact_name' => $request->user()->name,
                        'business_name' => $sellerProfile->business_name, 'phone' => $sellerProfile->business_phone,
                        'email' => $request->user()->email, 'street_address' => $sellerProfile->business_address,
                        'city' => $sellerProfile->business_city, 'state' => $sellerProfile->business_state,
                        'country' => 'Nigeria', 'is_default' => true,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk($uploadDisk)->delete($storedPaths);
            throw $exception;
        }

        return redirect()->route('seller.dashboard')->with('status', $isReapplication
            ? 'Your updated seller application has been resubmitted for review.'
            : 'Your seller application has been submitted for review.');
    }
}
