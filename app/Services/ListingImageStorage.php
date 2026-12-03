<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ListingImageStorage
{
    public function diskName(): string
    {
        return (string) config('filesystems.listing_images_disk', 'public');
    }

    public function store(UploadedFile $image): string|false
    {
        $diskName = $this->diskName();

        try {
            $isObjectStorage = config("filesystems.disks.{$diskName}.driver") === 's3';
            $path = $isObjectStorage
                ? $image->store('marketplace-listings', $diskName)
                : $image->storePublicly('marketplace-listings', $diskName);

            if (! $path) {
                logger()->error('Listing photo storage returned no path.', ['disk' => $diskName]);
            }

            return $path;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    public function storeMany(array $images): Collection
    {
        return collect($images)->map(fn (UploadedFile $image): string|false => $this->store($image));
    }

    public function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        foreach (array_unique([$this->diskName(), 'public']) as $diskName) {
            try {
                $disk = Storage::disk($diskName);

                if ($disk->exists($path)) {
                    return $this->urlForDisk($disk, $diskName, $path);
                }
            } catch (Throwable) {
                // A disk may be unconfigured on a local or preview environment.
            }
        }

        try {
            $diskName = $this->diskName();

            return $this->urlForDisk(Storage::disk($diskName), $diskName, $path);
        } catch (Throwable) {
            return null;
        }
    }

    public function urls(array $paths): Collection
    {
        return collect($paths)
            ->filter()
            ->map(fn (string $path): ?string => $this->url($path))
            ->filter()
            ->values();
    }

    public function delete(array|string|null $paths): void
    {
        $paths = collect(is_array($paths) ? $paths : [$paths])->filter()->unique();

        foreach (array_unique([$this->diskName(), 'public']) as $diskName) {
            try {
                Storage::disk($diskName)->delete($paths->all());
            } catch (Throwable) {
                // Continue to the fallback disk if one is unavailable.
            }
        }
    }

    private function secureUrl(string $url): string
    {
        if (app()->environment('production') && str_starts_with($url, 'http://')) {
            return 'https://'.substr($url, 7);
        }

        return $url;
    }

    private function urlForDisk(mixed $disk, string $diskName, string $path): string
    {
        if (config("filesystems.disks.{$diskName}.driver") === 's3') {
            try {
                return $this->secureUrl($disk->temporaryUrl($path, now()->addDays(6)));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $this->secureUrl($disk->url($path));
    }
}
