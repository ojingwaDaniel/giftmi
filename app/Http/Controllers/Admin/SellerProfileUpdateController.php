<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SellerProfileUpdateController extends Controller
{
    private const FIELDS = [
        'business_name', 'business_description', 'business_category', 'business_type',
        'business_address', 'business_city', 'business_state', 'business_phone', 'business_registration_number',
        'business_logo_path', 'business_banner_path',
    ];

    public function index(Request $request): View
    {
        $this->authorizeManagement($request);
        $profiles = SellerProfile::query()->where('profile_update_status', 'pending')
            ->with(['user:id,name,email', 'businessCategory:id,name,slug'])
            ->latest('profile_update_submitted_at')->paginate(20);

        return view('admin.seller-profile-updates.index', compact('profiles'));
    }

    public function preview(Request $request, SellerProfile $sellerProfile, string $asset): StreamedResponse
    {
        $this->authorizeManagement($request);
        abort_unless(in_array($asset, ['logo', 'banner'], true), 404);
        $path = data_get($sellerProfile->pending_profile_changes, $asset === 'logo' ? 'business_logo_path' : 'business_banner_path');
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

    public function approve(Request $request, SellerProfile $sellerProfile): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate(['review_notes' => ['nullable', 'string', 'max:1000']]);
        $oldAssets = [];
        DB::transaction(function () use ($request, $sellerProfile, $validated, &$oldAssets): void {
            $profile = SellerProfile::query()->lockForUpdate()->findOrFail($sellerProfile->id);
            abort_unless($profile->status->value === 'approved' && $profile->profile_update_status === 'pending' && is_array($profile->pending_profile_changes), 409);
            $pending = array_intersect_key($profile->pending_profile_changes, array_flip(self::FIELDS));
            foreach (['business_logo_path', 'business_banner_path'] as $assetField) {
                if (! empty($pending[$assetField]) && $pending[$assetField] !== $profile->{$assetField}) {
                    $oldAssets[] = $profile->{$assetField};
                }
            }
            $profile->forceFill($pending + [])->forceFill([
                'pending_profile_changes' => null,
                'profile_update_status' => 'approved',
                'profile_update_reviewed_at' => now(),
                'profile_update_reviewed_by' => $request->user()->id,
                'profile_update_notes' => $validated['review_notes'] ?? null,
            ])->save();
        });
        foreach ($oldAssets as $path) {
            $this->deleteUploadedFile($path);
        }

        return redirect()->route('admin.seller-profile-updates.index')->with('status', "Approved {$sellerProfile->business_name}'s storefront changes.");
    }

    public function reject(Request $request, SellerProfile $sellerProfile): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate(['review_notes' => ['required', 'string', 'max:1000']]);
        $profile = DB::transaction(function () use ($request, $sellerProfile, $validated): SellerProfile {
            $profile = SellerProfile::query()->lockForUpdate()->findOrFail($sellerProfile->id);
            if ($profile->status->value !== 'approved' || $profile->profile_update_status !== 'pending') {
                throw ValidationException::withMessages(['profile' => 'This profile update is no longer awaiting review.']);
            }
            $profile->forceFill([
                'profile_update_status' => 'rejected',
                'profile_update_reviewed_at' => now(),
                'profile_update_reviewed_by' => $request->user()->id,
                'profile_update_notes' => $validated['review_notes'],
            ])->save();

            return $profile;
        });

        return redirect()->route('admin.seller-profile-updates.index')->with('status', "Returned {$profile->business_name}'s storefront changes with feedback.");
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('manage_marketplace'), 403);
    }

    private function existingUploadDisk(string $path): ?FilesystemAdapter
    {
        foreach (array_unique([config('filesystems.seller_uploads_disk', 'local'), 'local']) as $name) {
            try {
                $disk = Storage::disk($name);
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
        if (! $path) {
            return;
        }
        foreach (array_unique([config('filesystems.seller_uploads_disk', 'local'), 'local']) as $name) {
            try {
                if (Storage::disk($name)->exists($path)) {
                    Storage::disk($name)->delete($path);

                    return;
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
