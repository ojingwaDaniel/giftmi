<?php

namespace App\Http\Requests;

use App\Models\SellerProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SellerApplicationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', SellerProfile::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:150'],
            'business_description' => ['required', 'string', 'max:3000'],
            'business_category' => [
                'required',
                'string',
                Rule::exists('marketplace_categories', 'slug')
                    ->where('is_active', true)
                    ->whereIn('category_type', ['seller', 'both']),
            ],
            'business_type' => ['required', Rule::in(['products', 'services', 'both'])],
            'business_address' => ['required', 'string', 'max:500'],
            'business_city' => ['required', 'string', 'max:100'],
            'business_state' => ['required', Rule::in(config('marketplace.states'))],
            'business_phone' => ['required', 'string', 'max:30'],
            'business_registration_number' => ['nullable', 'string', 'max:100'],
            'business_logo' => ['nullable', 'image', 'mimes:webp,jpg,jpeg,png', 'extensions:webp,jpg,jpeg,png', 'dimensions:width=512,height=512', 'max:5120'],
            'business_banner' => ['nullable', 'image', 'mimes:webp,jpg,jpeg,png', 'extensions:webp,jpg,jpeg,png', 'dimensions:width=1600,height=600', 'max:8192'],
            'verification_documents' => ['nullable', 'array', 'max:5'],
            'verification_documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }
}
