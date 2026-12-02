<?php

namespace App\Http\Requests\Admin;

use App\Models\MarketplaceListing;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarketplaceListingReviewRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $listing = $this->route('listing');

        return $listing instanceof MarketplaceListing
            && ($this->user()?->can('moderate', $listing) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in(['publish', 'reject'])],
            'review_notes' => ['required_if:decision,reject', 'nullable', 'string', 'max:1000'],
        ];
    }
}
