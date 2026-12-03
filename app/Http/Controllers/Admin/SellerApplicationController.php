<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellerProfile;
use App\Models\SellerVerificationDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        $verificationDocuments = $sellerProfile->verificationDocuments()->latest()->get()->map(function (SellerVerificationDocument $document) use ($sellerProfile): array {
            $disk = Storage::disk(config('filesystems.seller_uploads_disk', 'local'));
            if (! $disk->exists($document->file_path)) {
                $disk = Storage::disk('local');
            }

            return [
                'document' => $document,
                'available' => $disk->exists($document->file_path),
                'mimeType' => $disk->exists($document->file_path) ? ($disk->mimeType($document->file_path) ?? 'application/octet-stream') : 'application/octet-stream',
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

        return view('admin.seller-applications.show', compact('sellerProfile', 'verificationDocuments'));
    }

    public function previewDocument(SellerProfile $sellerProfile, SellerVerificationDocument $document): StreamedResponse
    {
        Gate::authorize('view', $sellerProfile);
        abort_unless($document->seller_profile_id === $sellerProfile->id, 404);

        $disk = Storage::disk(config('filesystems.seller_uploads_disk', 'local'));
        if (! $disk->exists($document->file_path)) {
            $disk = Storage::disk('local');
        }
        abort_unless($disk->exists($document->file_path), 404);

        $mimeType = $disk->mimeType($document->file_path);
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

        $disk = Storage::disk(config('filesystems.seller_uploads_disk', 'local'));
        if (! $disk->exists($document->file_path)) {
            $disk = Storage::disk('local');
        }
        abort_unless($disk->exists($document->file_path), 404);

        return $disk->download($document->file_path);
    }
}
