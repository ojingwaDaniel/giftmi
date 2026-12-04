<?php

namespace App\Services;

use App\Models\MarketplaceListing;

class ListingSubmissionSnapshot
{
    /** @return array<string, mixed> */
    public function capture(MarketplaceListing $listing): array
    {
        $listing->loadMissing(['categoryRecord:id,name,slug', 'occasions:id,name']);

        return [
            'type' => $listing->type->value,
            'title' => $listing->title,
            'description' => $listing->description,
            'category' => $listing->categoryRecord?->name ?? $listing->category,
            'price' => $listing->currency.' '.number_format((float) $listing->price, 2, '.', ''),
            'sku' => $listing->sku,
            'stock_quantity' => $listing->stock_quantity === null ? null : (string) $listing->stock_quantity,
            'duration_minutes' => $listing->duration_minutes === null ? null : (string) $listing->duration_minutes,
            'service_location' => $listing->service_location,
            'availability_notes' => $listing->availability_notes,
            'occasions' => $listing->occasions->pluck('name')->sort()->values()->all(),
            'photos' => array_values(array_filter([$listing->image_path, ...($listing->image_gallery ?? [])])),
        ];
    }

    /** @param array<string, mixed>|null $previous
     * @return array<int, array{label: string, previous: string, current: string}>
     */
    public function changes(?array $previous, MarketplaceListing $listing): array
    {
        if ($previous === null) {
            return [];
        }

        $current = $this->capture($listing);
        $labels = [
            'type' => 'Listing type',
            'title' => 'Title',
            'description' => 'Description',
            'category' => 'Category',
            'price' => 'Price',
            'sku' => 'SKU',
            'stock_quantity' => 'Available quantity',
            'duration_minutes' => 'Duration',
            'service_location' => 'Service location',
            'availability_notes' => 'Availability notes',
            'occasions' => 'Occasions',
            'photos' => 'Photos',
        ];
        $changes = [];

        foreach ($labels as $key => $label) {
            $before = $previous[$key] ?? null;
            $after = $current[$key] ?? null;
            if ($before === $after) {
                continue;
            }

            $changes[] = [
                'label' => $label,
                'previous' => $key === 'photos' ? $this->photoValue($before, 'previous') : $this->displayValue($key, $before),
                'current' => $key === 'photos' ? $this->photoValue($after, 'current') : $this->displayValue($key, $after),
            ];
        }

        return $changes;
    }

    private function displayValue(string $key, mixed $value): string
    {
        if ($key === 'photos') {
            return $this->photoValue($value, '');
        }

        if ($key === 'occasions') {
            return is_array($value) && $value !== [] ? implode(', ', $value) : 'None';
        }

        if ($key === 'stock_quantity') {
            return $value === null ? 'Not applicable' : (string) $value;
        }

        if ($key === 'duration_minutes') {
            return $value === null ? 'Not applicable' : $value.' minutes';
        }

        return is_string($value) && $value !== '' ? $value : 'Not provided';
    }

    private function photoValue(mixed $value, string $version): string
    {
        $count = count(is_array($value) ? $value : []);
        if ($count === 0) {
            return 'No photos';
        }

        return $count.' '.($count === 1 ? 'photo' : 'photos').($version !== '' ? ' ('.$version.' gallery)' : '');
    }
}
