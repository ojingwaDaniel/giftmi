<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use App\Models\SellerVerificationDocument;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SellerApplicationController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', SellerProfile::class);

        $sellerProfiles = SellerProfile::query()
            ->with('user:id,name,email')
            ->where('status', 'pending')
            ->latest()
            ->paginate(20);

        return view('admin.seller-applications.index', compact('sellerProfiles'));
    }

    public function show(SellerProfile $sellerProfile): View
    {
        Gate::authorize('view', $sellerProfile);
        $sellerProfile->load('user:id,name,email');

        $brandAssets = collect([
            'logo' => ['label' => 'Business logo', 'path' => $sellerProfile->business_logo_path],
            'banner' => ['label' => 'Business banner', 'path' => $sellerProfile->business_banner_path],
        ])->filter(fn (array $asset): bool => filled($asset['path']))->map(function (array $asset, string $key) use ($sellerProfile): array {
            $disk = $this->existingUploadDisk($asset['path']);
            $mimeType = null;
            if ($disk) {
                try {
                    $mimeType = $disk->mimeType($asset['path']);
                } catch (Throwable $exception) {
                    report($exception);
                }
            }

            return [...$asset, 'available' => $disk !== null, 'mimeType' => $mimeType, 'previewUrl' => route('admin.seller-applications.brand-assets.preview', [$sellerProfile, $key])];
        });

        $verificationDocuments = $sellerProfile->verificationDocuments()
            ->where('document_type', 'business_verification')
            ->latest()->get()->map(function (SellerVerificationDocument $document) use ($sellerProfile): array {
                $disk = $this->existingUploadDisk($document->file_path);
                $mimeType = 'application/octet-stream';
                if ($disk) {
                    try {
                        $mimeType = $disk->mimeType($document->file_path) ?? $mimeType;
                    } catch (Throwable $exception) {
                        report($exception);
                    }
                }

                return [
                    'document' => $document,
                    'available' => $disk !== null,
                    'mimeType' => $mimeType,
                    'statusLabel' => match ($document->status) {
                        'pending' => 'Current submission',
                        'rejected' => 'Rejected in previous review',
                        'superseded' => 'Replaced with a newer file',
                        'approved' => 'Approved previously',
                        default => str($document->status)->headline()->toString(),
                    },
                    'previewUrl' => route('admin.seller-applications.documents.preview', [$sellerProfile, $document]),
                    'downloadUrl' => route('admin.seller-applications.documents.download', [$sellerProfile, $document]),
                ];
            });

        return view('admin.seller-applications.show', compact('sellerProfile', 'brandAssets', 'verificationDocuments'));
    }

    public function previewBrandAsset(SellerProfile $sellerProfile, string $asset): StreamedResponse
    {
        Gate::authorize('view', $sellerProfile);
        $path = match ($asset) {
            'logo' => $sellerProfile->business_logo_path,
            'banner' => $sellerProfile->business_banner_path,
            default => null,
        };
        abort_unless($path, 404);
        $disk = $this->existingUploadDisk($path);
        abort_unless($disk, 404);
        try {
            $mimeType = $disk->mimeType($path);
        } catch (Throwable $exception) {
            report($exception);
            abort(404);
        }
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true), 415);

        return $disk->response($path, null, ['Content-Type' => $mimeType, 'X-Content-Type-Options' => 'nosniff'], 'inline');
    }

    public function previewDocument(SellerProfile $sellerProfile, SellerVerificationDocument $document): StreamedResponse
    {
        Gate::authorize('view', $sellerProfile);
        abort_unless($document->seller_profile_id === $sellerProfile->id, 404);

        $disk = $this->existingUploadDisk($document->file_path);
        abort_unless($disk, 404);

        try {
            $mimeType = $disk->mimeType($document->file_path);
        } catch (Throwable $exception) {
            report($exception);
            abort(404);
        }
        abort_unless(in_array($mimeType, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true), 415);

        return $disk->response($document->file_path, null, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function downloadDocument(SellerProfile $sellerProfile, SellerVerificationDocument $document): StreamedResponse
    {
        Gate::authorize('view', $sellerProfile);
        abort_unless($document->seller_profile_id === $sellerProfile->id, 404);

        $disk = $this->existingUploadDisk($document->file_path);
        abort_unless($disk, 404);

        return $disk->download($document->file_path);
    }

    private function existingUploadDisk(string $path): ?FilesystemAdapter
    {
        $diskNames = array_unique([config('filesystems.seller_uploads_disk', 'local'), 'local']);

        foreach ($diskNames as $diskName) {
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
}
