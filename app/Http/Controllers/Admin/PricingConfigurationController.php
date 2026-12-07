<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\MarketplaceCategory;
use App\Models\MarketplacePricingSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PricingConfigurationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeManagement($request);

        return view('admin.pricing.index', [
            'settings' => MarketplacePricingSetting::query()->pluck('value', 'key'),
            'zones' => DeliveryZone::query()
                ->orderBy('state')->orderByDesc('is_active')->orderByDesc('delivery_fee')->orderByDesc('id')->get()
                ->unique(fn (DeliveryZone $zone): string => mb_strtolower(trim($zone->state)))
                ->values(),
            'categories' => MarketplaceCategory::query()->where('category_type', '!=', 'seller')->orderBy('name')->get(),
            'states' => config('marketplace.states'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);
        $validated = $request->validate([
            'product_commission_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'service_commission_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'customer_service_fee_rate' => ['required', 'numeric', 'min:0', 'max:10'],
            'delivery_platform_margin_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'rush_delivery_surcharge_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        DB::transaction(function () use ($validated): void {
            foreach ($validated as $key => $value) {
                MarketplacePricingSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });

        return back()->with('status', 'Marketplace fees updated. New orders will use these rates.');
    }

    public function updateLogistics(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);
        $allowed = array_values(array_intersect(['seller', 'shipbubble'], config('logistics.enabled_methods', ['seller', 'shipbubble'])));
        $validated = $request->validate([
            'logistics_markup_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'logistics_handling_fee' => ['required', 'numeric', 'min:0', 'max:100000'],
            'logistics_enabled_methods' => ['required', 'array', 'min:1'],
            'logistics_enabled_methods.*' => ['string', Rule::in($allowed)],
        ]);
        DB::transaction(function () use ($validated): void {
            MarketplacePricingSetting::updateOrCreate(['key' => 'logistics_markup_percent'], ['value' => $validated['logistics_markup_percent']]);
            MarketplacePricingSetting::updateOrCreate(['key' => 'logistics_handling_fee'], ['value' => $validated['logistics_handling_fee']]);
            MarketplacePricingSetting::updateOrCreate(['key' => 'logistics_enabled_methods'], ['value' => implode(',', $validated['logistics_enabled_methods'])]);
        });
        return back()->with('status', 'Logistics markup, handling fee and enabled delivery methods saved.');
    }

    public function storeZone(Request $request): RedirectResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'state' => ['required', Rule::in(config('marketplace.states'))],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ]);
        DB::transaction(function () use ($data): void {
            $zone = DeliveryZone::query()->where('state', $data['state'])
                ->orderByDesc('is_active')->orderByDesc('delivery_fee')->orderByDesc('id')->first();

            if ($zone) {
                DeliveryZone::query()->where('state', $data['state'])->where('id', '!=', $zone->id)->update(['is_active' => false]);
                $zone->update(['city' => null, 'delivery_fee' => $data['delivery_fee'], 'is_active' => true]);

                return;
            }

            DeliveryZone::query()->create([
                'name' => 'State delivery - '.$data['state'],
                'state' => $data['state'],
                'city' => null,
                'delivery_fee' => $data['delivery_fee'],
                'is_active' => true,
            ]);
        });

        return back()->with('status', 'State delivery fee saved.');
    }

    public function toggleZone(Request $request, DeliveryZone $deliveryZone): RedirectResponse
    {
        $this->authorizeManagement($request);
        $activate = ! $deliveryZone->is_active;
        DB::transaction(function () use ($deliveryZone, $activate): void {
            DeliveryZone::query()->where('state', $deliveryZone->state)->update(['is_active' => false]);
            if ($activate) {
                $deliveryZone->update(['is_active' => true]);
            }
        });

        return back()->with('status', $activate ? 'State delivery fee activated.' : 'State delivery fee paused.');
    }

    public function updateCategory(Request $request, MarketplaceCategory $marketplaceCategory): RedirectResponse
    {
        $this->authorizeManagement($request);
        $data = $request->validate([
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'delivery_surcharge' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ]);
        $marketplaceCategory->update($data);

        return back()->with('status', 'Category pricing updated.');
    }

    private function authorizeManagement(Request $request): void
    {
        abort_unless($request->user()?->hasPermission('manage_marketplace'), 403);
    }
}
