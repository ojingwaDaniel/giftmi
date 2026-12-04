<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\MarketplaceListingStatus;
use App\Models\CustomerCartItem;
use App\Models\CustomerWishlistItem;
use App\Models\SupportTicket;
use App\SellerApplicationStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $sellerProfile = $user->sellerProfile;
        $cartItems = $user->customerCart?->items()->with('listing.sellerProfile')->get() ?? collect();
        $wishlistItems = $user->customerWishlist?->items()->with('listing.sellerProfile')->get() ?? collect();
        $orders = $user->orders()->with(['items.review', 'items.sellerOrder', 'sellerOrders.sellerProfile', 'sellerOrders.items', 'sellerOrders.logisticsShipment'])->latest('placed_at')->limit(10)->get();
        $supportTickets = $user->supportTickets()->with('order:id,order_number')->latest()->limit(10)->get();
        $followedSellers = $user->followedSellers()
            ->with('businessCategory')
            ->withCount(['listings' => fn ($query) => $query->where('status', 'published')])
            ->latest('seller_follows.created_at')
            ->get();

        return view('customer.dashboard', [
            'page' => [
                'customerName' => $user->name,
                'customerEmail' => $user->email,
                'csrfToken' => csrf_token(),
                'homeUrl' => route('home'),
                'checkoutUrl' => route('checkout'),
                'logoutUrl' => route('logout'),
                'dashboardUrl' => route('customer.dashboard'),
                'sellerPortalUrl' => $sellerProfile?->status === SellerApplicationStatus::Approved
                    ? route('seller.dashboard')
                    : route('seller.application.create'),
                'sellerPortalLabel' => match ($sellerProfile?->status) {
                    SellerApplicationStatus::Approved => 'Seller studio',
                    SellerApplicationStatus::Pending => 'Seller application',
                    SellerApplicationStatus::Rejected => 'Reapply as a seller',
                    SellerApplicationStatus::Suspended => 'Seller access',
                    default => 'Become a seller',
                },
                'supportStoreUrl' => route('customer.support.store'),
                'statusMessage' => session('status'),
                'cartItems' => $cartItems->map(fn (CustomerCartItem $item): array => [
                    'id' => $item->id,
                    'title' => $item->listing?->title ?? 'Unavailable listing',
                    'seller' => $item->listing?->sellerProfile?->business_name ?? 'Seller unavailable',
                    'sellerProfileUrl' => $item->listing?->sellerProfile?->status->value === 'approved' ? route('marketplace.sellers.show', $item->listing->sellerProfile) : null,
                    'type' => $item->listing?->type->value ?? 'product',
                    'price' => (float) ($item->listing?->price ?? 0),
                    'quantity' => $item->quantity,
                    'available' => $item->listing?->status === MarketplaceListingStatus::Published
                        && $item->listing?->sellerProfile?->status?->value === 'approved'
                        && ($item->listing?->type->value === 'service' || $item->listing?->stock_quantity >= $item->quantity),
                    'stock' => $item->listing?->type->value === 'service' ? 1 : ($item->listing?->stock_quantity ?? 0),
                    'imageUrl' => $item->listing?->imageUrl() ?? asset('images/gift-set.svg'),
                    'updateUrl' => route('customer.cart.update', $item->listing),
                    'deleteUrl' => route('customer.cart.destroy', $item->listing),
                ]),
                'wishlistItems' => $wishlistItems->map(fn (CustomerWishlistItem $item): array => [
                    'id' => $item->id,
                    'title' => $item->listing?->title ?? 'Unavailable listing',
                    'seller' => $item->listing?->sellerProfile?->business_name ?? 'Seller unavailable',
                    'sellerProfileUrl' => $item->listing?->sellerProfile?->status->value === 'approved' ? route('marketplace.sellers.show', $item->listing->sellerProfile) : null,
                    'price' => (float) ($item->listing?->price ?? 0),
                    'available' => $item->listing?->status === MarketplaceListingStatus::Published
                        && $item->listing?->sellerProfile?->status?->value === 'approved',
                    'imageUrl' => $item->listing?->imageUrl() ?? asset('images/gift-set.svg'),
                    'removeUrl' => $item->listing
                        ? route('customer.wishlist.destroy', $item->listing)
                        : route('customer.dashboard'),
                    'addToCartUrl' => $item->listing
                        ? route('customer.cart.store', $item->listing)
                        : null,
                ]),
                'errors' => session('errors')?->getBag('default')->toArray() ?? [],
                'orders' => $orders->map(fn ($order): array => [
                    'databaseId' => $order->id,
                    'id' => $order->order_number,
                    'status' => $this->customerFulfillmentStatus($order),
                    'paymentStatus' => str($order->payment_status)->replace('_', ' ')->headline()->toString(),
                    'total' => (float) $order->total,
                    'receiptUrl' => $order->payment_status === 'paid' ? route('customer.orders.receipt', $order) : null,
                    'continueUrl' => $order->payment_status === 'paid' ? null : route('customer.orders.continue', $order),
                    'placedAt' => $order->placed_at?->format('M j, Y'),
                    'requestedDeliveryDate' => $order->requested_delivery_date?->format('M j, Y'),
                    'rushDelivery' => (float) $order->rush_delivery_fee > 0,
                    'items' => $order->items->map(fn ($item): array => [
                        'title' => $item->listing_title,
                        'quantity' => $item->quantity,
                        'reviewUrl' => $item->sellerOrder?->customer_confirmed_at && $order->payment_status === 'paid'
                            ? route('customer.reviews.store', $item) : null,
                        'reviewed' => $item->review !== null,
                        'rating' => $item->review?->rating,
                        'reviewBody' => $item->review?->body,
                    ]),
                    'deliveries' => $order->sellerOrders->map(fn ($sellerOrder): array => [
                        'id' => $sellerOrder->id,
                        'seller' => $sellerOrder->sellerProfile?->business_name ?? 'Seller',
                        'status' => str($sellerOrder->status)->replace('_', ' ')->headline()->toString(),
                        'rawStatus' => $sellerOrder->status,
                        'deliveryMethod' => $sellerOrder->delivery_method,
                        'courierStatus' => $sellerOrder->logisticsShipment ? str($sellerOrder->logisticsShipment->status)->replace('_', ' ')->headline()->toString() : null,
                        'trackingUrl' => $sellerOrder->logisticsShipment?->tracking_url,
                        'confirmed' => $sellerOrder->customer_confirmed_at !== null,
                        'confirmUrl' => route('customer.orders.confirm-delivery', $sellerOrder),
                        'reportUrl' => $order->payment_status === 'paid'
                            && $sellerOrder->status === 'delivered'
                            && $sellerOrder->customer_confirmed_at !== null
                                ? route('customer.seller-reports.store', $sellerOrder) : null,
                    ]),
                ]),
                'supportTickets' => $supportTickets->map(fn (SupportTicket $ticket): array => [
                    'id' => $ticket->id,
                    'subject' => $ticket->subject,
                    'type' => $ticket->type,
                    'message' => $ticket->message,
                    'status' => str($ticket->status)->headline()->toString(),
                    'reply' => $ticket->admin_reply,
                    'orderNumber' => $ticket->order?->order_number,
                    'createdAt' => $ticket->created_at->format('M j, Y'),
                ]),
                'followedSellers' => $followedSellers->map(fn ($seller): array => [
                    'id' => $seller->id,
                    'name' => $seller->business_name,
                    'description' => $seller->business_description,
                    'category' => $seller->businessCategory?->name ?? str($seller->business_category)->replace('-', ' ')->headline()->toString(),
                    'listingCount' => $seller->listings_count,
                    'isAvailable' => $seller->status->value === 'approved',
                    'profileUrl' => $seller->status->value === 'approved' ? route('marketplace.sellers.show', $seller) : null,
                    'logoUrl' => $seller->business_logo_path ? route('marketplace.sellers.asset', [$seller, 'logo']) : null,
                    'unfollowUrl' => route('customer.sellers.unfollow', $seller),
                ]),
                'counts' => [
                    'cart' => $cartItems->sum('quantity'),
                    'wishlist' => $wishlistItems->count(),
                    'orders' => $orders->count(),
                ],
            ],
        ]);
    }

    private function customerFulfillmentStatus($order): string
    {
        if ($order->payment_status !== 'paid') {
            return 'Payment pending';
        }

        $statuses = $order->sellerOrders->pluck('status');

        return match (true) {
            $statuses->isEmpty() => str($order->status)->replace('_', ' ')->headline()->toString(),
            $statuses->every(fn (string $status): bool => $status === 'delivered') => 'Delivered',
            $statuses->contains('dispatched') && $statuses->contains('processing') => 'Partly dispatched',
            $statuses->contains('dispatched') => 'Dispatched',
            $statuses->contains('delivered') => 'Partly delivered',
            default => 'Preparing',
        };
    }
}
