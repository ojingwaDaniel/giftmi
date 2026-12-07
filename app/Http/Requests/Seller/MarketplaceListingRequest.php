<?php

namespace App\Http\Requests\Seller;

use App\MarketplaceListingType;
use App\Models\MarketplaceListing;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarketplaceListingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $methods = $this->input('eligible_delivery_methods');

        if (is_array($methods)) {
            $this->merge(['eligible_delivery_methods' => array_values(array_intersect($methods, ['shipbubble', 'seller']))]);
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $listing = $this->route('listing');

        if (! $user) {
            return false;
        }

        return $listing instanceof MarketplaceListing
            ? $user->can('update', $listing)
            : $user->can('create', MarketplaceListing::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $sellerProfile = $this->user()?->sellerProfile;
        $listingType = $this->input('type');
        $allowedTypes = match ($sellerProfile?->business_type) {
            'products' => [MarketplaceListingType::Product->value],
            'services' => [MarketplaceListingType::Service->value],
            'both' => array_column(MarketplaceListingType::cases(), 'value'),
            default => [],
        };
        $listing = $this->route('listing');

        return [
            'type' => ['required', 'string', Rule::in($allowedTypes)],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => [
                'required',
                'string',
                Rule::exists('marketplace_categories', 'slug')
                    ->where('is_active', true)
                    ->whereIn('category_type', [$listingType, 'both']),
            ],
            'price' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'mimes:webp', 'extensions:webp', 'dimensions:width=1200,height=1200', 'max:5120'],
            'occasions' => ['nullable', 'array', 'max:8'],
            'occasions.*' => [
                'integer',
                Rule::exists('marketplace_occasions', 'id')->where('is_active', true),
            ],
            'sku' => [
                'exclude_unless:type,product',
                'nullable',
                'string',
                'max:64',
                Rule::unique('marketplace_listings', 'sku')
                    ->where('seller_profile_id', $sellerProfile?->id)
                    ->ignore($listing instanceof MarketplaceListing ? $listing->id : null),
            ],
            'stock_quantity' => ['exclude_unless:type,product', 'required', 'integer', 'min:0', 'max:1000000'],
            'duration_minutes' => ['exclude_unless:type,service', 'required', 'integer', 'min:1', 'max:1440'],
            'service_location' => ['exclude_unless:type,service', 'required', 'string', 'max:150'],
            'availability_notes' => ['exclude_unless:type,service', 'nullable', 'string', 'max:2000'],
            'weight_kg' => ['exclude_unless:type,product', 'nullable', 'numeric', 'gt:0', 'max:1000'],
            'package_length_cm' => ['exclude_unless:type,product', 'nullable', 'numeric', 'gt:0', 'max:10000'],
            'package_width_cm' => ['exclude_unless:type,product', 'nullable', 'numeric', 'gt:0', 'max:10000'],
            'package_height_cm' => ['exclude_unless:type,product', 'nullable', 'numeric', 'gt:0', 'max:10000'],
            'is_fragile' => ['exclude_unless:type,product', 'sometimes', 'boolean'],
            'is_perishable' => ['exclude_unless:type,product', 'sometimes', 'boolean'],
            'shipping_category_id' => ['exclude_unless:type,product', 'nullable', 'integer', 'min:1'],
            'preparation_minutes' => ['exclude_unless:type,product', 'nullable', 'integer', 'min:0', 'max:10080'],
            'eligible_delivery_methods' => ['exclude_unless:type,product', 'nullable', 'array', 'max:2'],
            'eligible_delivery_methods.*' => ['string', Rule::in(['shipbubble', 'seller'])],
            'submit_for_review' => ['sometimes', 'boolean'],
        ];
    }
}
