<?php

namespace App\Http\Controllers\Seller;

use App\Contracts\LogisticsProvider;
use App\Http\Controllers\Controller;
use App\Models\SellerPickupAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class PickupAddressController extends Controller
{
    public function index(Request $request): View
    {
        $profile = $request->user()->sellerProfile()->firstOrFail();
        return view('seller.pickup-addresses.index', ['profile' => $profile, 'addresses' => $profile->pickupAddresses()->latest()->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $profile = $request->user()->sellerProfile()->firstOrFail();
        $data = $this->validated($request);
        $data['operating_hours'] = ! empty($data['operating_hours']) ? ['notes' => $data['operating_hours']] : null;
        DB::transaction(function () use ($profile, $data): void {
            if ($profile->pickupAddresses()->doesntExist() || ($data['is_default'] ?? false)) {
                $profile->pickupAddresses()->update(['is_default' => false]);
                $data['is_default'] = true;
            }
            $profile->pickupAddresses()->create($data);
        });
        return back()->with('status', 'Pickup address saved. Validate it with Shipbubble before using courier delivery.');
    }

    public function update(Request $request, SellerPickupAddress $pickupAddress): RedirectResponse
    {
        $profile = $request->user()->sellerProfile()->firstOrFail();
        $address = $profile->pickupAddresses()->findOrFail($pickupAddress->id);
        $data = $this->validated($request);
        $data['operating_hours'] = ! empty($data['operating_hours']) ? ['notes' => $data['operating_hours']] : null;
        $data['provider_address_code'] = null;
        $data['provider_validated_at'] = null;
        DB::transaction(function () use ($profile, $address, $data): void {
            if ($data['is_default'] ?? false) $profile->pickupAddresses()->update(['is_default' => false]);
            $address->update($data);
        });
        return back()->with('status', 'Pickup address updated. Validate it again before courier delivery.');
    }

    public function validateAddress(Request $request, SellerPickupAddress $pickupAddress, LogisticsProvider $provider): RedirectResponse
    {
        $address = $request->user()->sellerProfile()->firstOrFail()->pickupAddresses()->findOrFail($pickupAddress->id);
        try {
            $result = $provider->validateAddress([
                'name' => $address->contact_name, 'email' => $address->email, 'phone' => $address->phone,
                'address' => trim(implode(', ', array_filter([$address->street_address, $address->landmark, $address->city, $address->state, $address->country, $address->postal_code]))),
            ]);
            $code = $result['address_code'] ?? null;
            if (! is_numeric($code) || (int) $code < 1) return back()->withErrors(['pickup' => 'Shipbubble did not return a reusable address code. Review the address and try again.']);
            $address->update(['provider_address_code' => (string) $code, 'provider_validated_at' => now()]);
        } catch (Throwable $exception) {
            report($exception);
            return back()->withErrors(['pickup' => 'Shipbubble could not validate this address right now. Please check it and retry.']);
        }
        return back()->with('status', 'Pickup address validated by Shipbubble.');
    }

    public function makeDefault(Request $request, SellerPickupAddress $pickupAddress): RedirectResponse
    {
        $profile = $request->user()->sellerProfile()->firstOrFail();
        $address = $profile->pickupAddresses()->findOrFail($pickupAddress->id);
        $profile->pickupAddresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);
        return back()->with('status', 'Default pickup address updated.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:80'], 'contact_name' => ['required', 'string', 'max:150'],
            'business_name' => ['required', 'string', 'max:150'], 'phone' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'max:255'], 'street_address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'], 'state' => ['required', Rule::in(config('marketplace.states'))],
            'country' => ['required', 'string', 'max:80'], 'postal_code' => ['nullable', 'string', 'max:20'],
            'landmark' => ['nullable', 'string', 'max:180'], 'pickup_instructions' => ['nullable', 'string', 'max:1000'],
            'operating_hours' => ['nullable', 'string', 'max:500'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }
}
