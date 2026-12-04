<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceCategory;
use App\Models\SellerProfile;
use App\SellerApplicationStatus;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfileSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $this->approvedProfile($request);

        return view('seller.profile-settings', [
            'profile' => $profile,
            'categories' => MarketplaceCategory::query()->where('is_active', true)->whereIn('category_type', ['seller', 'both'])->orderBy('name')->get(['name', 'slug']),
            'states' => config('marketplace.states'),
            'dashboardUrl' => route('seller.dashboard'),
            'profileSettingsUrl' => route('seller.profile.edit'),
            'listingIndexUrl' => route('seller.listings.index'),
            'ordersUrl' => route('seller.orders.index'),
            'payoutUrl' => route('seller.payouts.index'),
            'customerOrdersUrl' => route('customer.dashboard').'#orders',
            'applicationUrl' => route('seller.application.create'),
            'homeUrl' => route('home'),
            'logoutUrl' => route('logout'),
            'logoUrl' => asset('images/giftmi-wordmark.svg'),
            'csrfToken' => csrf_token(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $profile = $this->approvedProfile($request);
        abort_if($profile->profile_update_status === 'pending', 409, 'Your current profile update is still under review.');

        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:150'],
            'business_description' => ['required', 'string', 'max:3000'],
            'business_category' => ['required', 'string', Rule::exists('marketplace_categories', 'slug')->where('is_active', true)->whereIn('category_type', ['seller', 'both'])],
            'business_type' => ['required', Rule::in(['products', 'services', 'both'])],
            'business_address' => ['required', 'string', 'max:500'],
            'business_city' => ['required', 'string', 'max:100'],
            'business_state' => ['required', Rule::in(config('marketplace.states'))],
            'business_phone' => ['required', 'string', 'max:30'],
            'business_registration_number' => ['nullable', 'string', 'max:100'],
            'business_logo' => ['nullable', 'image', 'mimes:webp,jpg,jpeg,png', 'extensions:webp,jpg,jpeg,png', 'dimensions:width=512,height=512', 'max:5120'],
            'business_banner' => ['nullable', 'image', 'mimes:webp,jpg,jpeg,png', 'extensions:webp,jpg,jpeg,png', 'dimensions:width=1600,height=600', 'max:8192'],
        ]);

        $previousPending = $profile->pending_profile_changes ?? [];
        $changes = collect([
            'business_name', 'business_description', 'business_category', 'business_type',
            'business_address', 'business_city', 'business_state', 'business_phone', 'business_registration_number',
        ])->mapWithKeys(fn (string $field): array => [$field => $validated[$field] ?? null])->all();
        $changes = array_filter($changes, fn ($value, string $field): bool => $value !== $profile->{$field}, ARRAY_FILTER_USE_BOTH);
        $diskName = config('filesystems.seller_uploads_disk', 'local');
        $storedPaths = [];

        try {
            foreach (['business_logo' => 'business_logo_path', 'business_banner' => 'business_banner_path'] as $input => $field) {
                if (! empty($previousPending[$field])) {
                    $changes[$field] = $previousPending[$field];
                }
                if ($request->hasFile($input)) {
                    $path = $request->file($input)->store("seller-profiles/{$profile->id}/pending", $diskName);
                    if (! $path || ! Storage::disk($diskName)->exists($path)) {
                        throw new \RuntimeException("Could not store {$input} on {$diskName}.");
                    }
                    $storedPaths[] = $path;
                    $changes[$field] = $path;
                }
            }
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk($diskName)->delete($path);
            }
            report($exception);

            return back()->withInput()->withErrors(['business_logo' => 'Giftmi could not save the new profile images. Please try again.']);
        }

        if ($changes === []) {
            foreach ($storedPaths as $path) {
                Storage::disk($diskName)->delete($path);
            }

            return back()->withInput()->withErrors(['profile' => 'There are no changes to submit. Update at least one profile detail or image.']);
        }

        foreach (['business_logo_path', 'business_banner_path'] as $field) {
            $oldPending = $previousPending[$field] ?? null;
            if ($oldPending && $oldPending !== $changes[$field]) {
                $this->deleteUploadedFile($oldPending);
            }
        }

        $profile->forceFill([
            'pending_profile_changes' => $changes,
            'profile_update_status' => 'pending',
            'profile_update_submitted_at' => now(),
            'profile_update_reviewed_at' => null,
            'profile_update_reviewed_by' => null,
            'profile_update_notes' => null,
        ])->save();

        return redirect()->route('seller.profile.edit')->with('status', 'Your profile changes have been submitted to Giftmi for review. Your current public profile will remain visible until the changes are approved.');
    }

    public function preview(Request $request, string $asset): StreamedResponse
    {
        abort_unless(in_array($asset, ['logo', 'banner', 'pending-logo', 'pending-banner'], true), 404);
        $profile = $this->approvedProfile($request);
        $pending = str_starts_with($asset, 'pending-');
        $kind = str_ends_with($asset, 'logo') ? 'logo' : 'banner';
        $path = $pending
            ? data_get($profile->pending_profile_changes, $kind === 'logo' ? 'business_logo_path' : 'business_banner_path')
            : ($kind === 'logo' ? $profile->business_logo_path : $profile->business_banner_path);
        abort_unless($path, 404);
        $disk = $this->existingUploadDisk($path);
        abort_unless($disk, 404);
        try {
            $mime = $disk->mimeType($path);
        } catch (Throwable $exception) {
            report($exception);
            abort(404);
        }
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 415);

        return $disk->response($path, null, ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'], 'inline');
    }

    private function approvedProfile(Request $request): SellerProfile
    {
        $profile = $request->user()->sellerProfile()->firstOrFail();
        abort_unless($profile->status === SellerApplicationStatus::Approved, 403);

        return $profile;
    }

    private function existingUploadDisk(string $path): ?FilesystemAdapter
    {
        foreach (array_unique([config('filesystems.seller_uploads_disk', 'local'), 'local']) as $diskName) {
            try {
                $disk = Storage::disk($diskName);
                if ($disk->exists($path)) {
                    return $disk;
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return null;
    }

    private function deleteUploadedFile(string $path): void
    {
        if (! str_contains($path, '/pending/')) {
            return;
        }
        foreach (array_unique([config('filesystems.seller_uploads_disk', 'local'), 'local']) as $diskName) {
            try {
                if (Storage::disk($diskName)->exists($path)) {
                    Storage::disk($diskName)->delete($path);

                    return;
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
