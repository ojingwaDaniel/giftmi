<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\MarketplaceListingStatus;
use App\MarketplaceListingType;
use App\Models\CustomerCartItem;
use App\Models\MarketplaceListing;
use App\SellerApplicationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShoppingCartController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user?->canShop()) {
            $cartItems = $user->customerCart?->items()
                ->with(['listing.sellerProfile', 'listing.categoryRecord'])
                ->get() ?? collect();
            $ownSellerProfileId = (int) ($user->sellerProfile?->id ?? 0);
            $items = $cartItems->map(fn (CustomerCartItem $item): ?array => $item->listing
                    && (! $ownSellerProfileId || (int) $item->listing->seller_profile_id !== $ownSellerProfileId)
                    ? $this->itemData($item->listing, $item->quantity)
                    : null)
                ->filter()
                ->values();
        } else {
            $guestCart = $request->session()->get('guest_cart', []);
            $guestCart = is_array($guestCart) ? $guestCart : [];
            $listings = MarketplaceListing::query()
                ->with(['sellerProfile', 'categoryRecord'])
                ->whereKey(array_keys($guestCart))
                ->where('status', MarketplaceListingStatus::Published)
                ->whereHas('sellerProfile', fn (Builder $query): Builder => $query->where('status', SellerApplicationStatus::Approved))
                ->get()
                ->keyBy('id');

            $items = collect($guestCart)
                ->map(fn (int|string $quantity, int|string $listingId): ?array => $listings->has((int) $listingId)
                    ? $this->itemData($listings->get((int) $listingId), (int) $quantity)
                    : null)
                ->filter()
                ->values();
        }

        return view('cart.index', [
            'page' => [
                'items' => $items,
                'itemCount' => $items->sum('quantity'),
                'subtotal' => $items->sum(fn (array $item): float => $item['price'] * $item['quantity']),
                'isCustomerAccount' => $user?->canShop() ?? false,
                'homeUrl' => route('home'),
                'checkoutUrl' => route('checkout'),
                'csrfToken' => csrf_token(),
                'statusMessage' => session('cart_notice') ?? session('status'),
            ],
        ]);
    }

    /** @return array<string, int|float|string|bool|null> */
    private function itemData(MarketplaceListing $listing, int $quantity): array
    {
        $isProduct = $listing->type === MarketplaceListingType::Product;

        return [
            'listingId' => $listing->id,
            'updateUrl' => route('customer.cart.update', $listing),
            'deleteUrl' => route('customer.cart.destroy', $listing),
            'title' => $listing->title,
            'description' => $listing->description,
            'seller' => $listing->sellerProfile?->business_name ?? 'Independent maker',
            'type' => $listing->type->value,
            'category' => $listing->categoryRecord?->name ?? str($listing->category)->replace('-', ' ')->headline()->toString(),
            'price' => (float) $listing->price,
            'quantity' => $quantity,
            'stock' => $isProduct ? (int) $listing->stock_quantity : 1,
            'available' => $listing->status === MarketplaceListingStatus::Published
                && $listing->sellerProfile?->status === SellerApplicationStatus::Approved
                && (! $isProduct || $listing->stock_quantity >= $quantity),
            'imageUrl' => $listing->imageUrl()
                ?? asset($isProduct ? 'images/gift-set.svg' : 'images/event-styling.svg'),
        ];
    }
}
