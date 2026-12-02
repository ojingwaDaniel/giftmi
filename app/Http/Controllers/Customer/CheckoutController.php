<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\MarketplaceListingStatus;
use App\MarketplaceListingType;
use App\Models\CustomerCartItem;
use App\Models\DeliveryZone;
use App\Models\MarketplaceListing;
use App\Models\Order;
use App\Models\SellerOrder;
use App\Models\User;
use App\Mail\CustomerOrderReceipt;
use App\Mail\SellerNewOrder;
use App\SellerApplicationStatus;
use App\Services\CheckoutPricingService;
use App\Services\PaystackGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutPricingService $pricing) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        $customer = $request->user();

        if (! $customer) {
            return redirect()->guest(route('login'))->with('status', 'Sign in or create a customer account to continue. Your shopping bag will be saved.');
        }
        if (! $customer->canShop()) {
            return redirect()->route('home')->with('status', 'Checkout is available with a customer account.');
        }

        $items = $this->cartItems($customer);
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Add an item to your bag before checkout.');
        }

        $hasProducts = $items->contains(fn (array $item): bool => $item['listing']->type === MarketplaceListingType::Product);
        $zones = DeliveryZone::query()->where('is_active', true)
            ->orderBy('state')->orderByDesc('delivery_fee')->orderByDesc('id')->get()
            ->unique(fn (DeliveryZone $candidate): string => mb_strtolower(trim($candidate->state)))
            ->values();
        $zone = $zones->first(fn (DeliveryZone $candidate): bool => strcasecmp(trim($candidate->state), trim((string) $customer->state)) === 0);

        return view('checkout.index', [
            'customer' => $customer,
            'items' => $items,
            'zones' => $zones,
            'hasProducts' => $hasProducts,
            'selectedZone' => $zone,
            'quote' => $this->pricing->quote($items, $zone),
            'states' => config('marketplace.states'),
            'csrfToken' => csrf_token(),
            'statusMessage' => session('status'),
        ]);
    }

    public function place(Request $request, PaystackGateway $paystack): RedirectResponse
    {
        /** @var User $customer */
        $customer = $request->user();
        abort_unless($customer->canShop(), 403);
        $items = $this->cartItems($customer);
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Your bag is empty.');
        }

        $hasProducts = $items->contains(fn (array $item): bool => $item['listing']->type === MarketplaceListingType::Product);
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'address_line_1' => ['required', 'string', 'max:180'],
            'address_line_2' => ['nullable', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', \Illuminate\Validation\Rule::in(config('marketplace.states'))],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'delivery_zone_id' => [$hasProducts ? 'required' : 'nullable', 'nullable', 'integer', 'exists:delivery_zones,id'],
        ]);
        $zone = null;
        if ($hasProducts) {
            $requestedZone = DeliveryZone::query()->where('is_active', true)->find($validated['delivery_zone_id']);
            if (! $requestedZone || strcasecmp(trim($requestedZone->state), trim($validated['state'])) !== 0) {
                throw ValidationException::withMessages(['delivery_zone_id' => 'Choose the delivery fee for your selected state.']);
            }
            $zone = DeliveryZone::query()->where('is_active', true)
                ->where('state', $validated['state'])
                ->orderByDesc('delivery_fee')->orderByDesc('id')->first();
        }

        foreach ($items as $item) {
            $listing = $item['listing'];
            if ($listing->type === MarketplaceListingType::Product && $listing->stock_quantity < $item['quantity']) {
                throw ValidationException::withMessages(['cart' => "There is not enough stock for {$listing->title}."]);
            }
        }

        $customer->update([
            'phone' => $validated['phone'], 'address_line_1' => $validated['address_line_1'],
            'address_line_2' => $validated['address_line_2'] ?? null, 'city' => $validated['city'],
            'state' => $validated['state'], 'postal_code' => $validated['postal_code'] ?? null,
        ]);
        $quote = $this->pricing->quote($items, $zone);
        $reference = 'MV-'.Str::upper(Str::random(18));

        $order = DB::transaction(function () use ($customer, $validated, $zone, $quote, $reference): Order {
            $order = $customer->orders()->create([
                'order_number' => $reference, 'status' => 'pending', 'payment_status' => 'pending', 'currency' => 'NGN',
                'subtotal' => $quote['subtotal'], 'shipping_total' => $quote['shipping'], 'service_fee' => $quote['service_fee'],
                'commission_total' => $quote['commission'], 'delivery_margin_total' => $quote['delivery_margin'],
                'total' => $quote['total'], 'delivery_zone_id' => $zone?->id, 'delivery_zone_name' => $zone?->state,
                'delivery_address' => $validated['address_line_1'], 'delivery_address_line_2' => $validated['address_line_2'] ?? null,
                'delivery_city' => $validated['city'], 'delivery_state' => $validated['state'],
                'delivery_postal_code' => $validated['postal_code'] ?? null, 'delivery_country' => 'Nigeria',
                'payment_provider' => 'paystack', 'payment_reference' => $reference,
            ]);

            foreach ($quote['items'] as $line) {
                $listing = $line['listing'];
                $order->items()->create([
                    'marketplace_listing_id' => $listing->id, 'listing_title' => $listing->title,
                    'quantity' => $line['quantity'], 'unit_price' => $listing->price, 'total' => $line['line_total'],
                    'seller_profile_id' => $listing->seller_profile_id,
                    'category_name' => $listing->categoryRecord?->name,
                    'commission_rate' => $line['commission_rate'], 'commission_amount' => $line['commission_amount'],
                    'seller_amount' => $line['seller_amount'], 'delivery_surcharge' => $line['delivery_surcharge'],
                ]);
            }

            $productSellerIds = collect($quote['items'])
                ->filter(fn (array $line): bool => $line['listing']->type === MarketplaceListingType::Product)
                ->pluck('listing.seller_profile_id')
                ->unique();

            foreach (collect($quote['items'])->groupBy(fn (array $line): int => (int) $line['listing']->seller_profile_id) as $sellerProfileId => $sellerLines) {
                $deliveryAmount = ($productSellerIds->contains((int) $sellerProfileId) ? (float) ($zone?->delivery_fee ?? 0) : 0)
                    + (float) $sellerLines->sum('delivery_surcharge');
                $sellerOrder = $order->sellerOrders()->create([
                    'seller_profile_id' => $sellerProfileId,
                    'item_subtotal' => $sellerLines->sum('line_total'),
                    'commission_amount' => $sellerLines->sum('commission_amount'),
                    'delivery_amount' => $deliveryAmount,
                    'seller_amount' => $sellerLines->sum('seller_amount') + $deliveryAmount,
                    'status' => 'processing',
                    'payout_status' => 'held',
                ]);

                $order->items()->where('seller_profile_id', $sellerProfileId)->update(['seller_order_id' => $sellerOrder->id]);
            }

            return $order;
        });

        try {
            $payment = $paystack->initialize($customer->email, (int) round($quote['total'] * 100), route('checkout.callback'), $reference);
        } catch (Throwable $exception) {
            report($exception);
            $order->update(['payment_status' => 'failed']);
            return redirect()->route('checkout')->withInput()->withErrors(['payment' => 'We could not start your Paystack payment. Your bag is unchanged; please try again.']);
        }

        $order->update(['payment_authorization_url' => $payment['authorization_url']]);

        return redirect()->away($payment['authorization_url']);
    }

    public function continueOrder(Request $request, Order $order, PaystackGateway $paystack): RedirectResponse
    {
        $order = $request->user()->orders()->findOrFail($order->id);
        if ($order->payment_status === 'paid') {
            return redirect()->route('customer.orders.receipt', $order);
        }
        abort_unless(in_array($order->payment_status, ['pending', 'failed'], true), 409);

        if ($order->payment_authorization_url && $order->payment_status === 'pending') {
            return redirect()->away($order->payment_authorization_url);
        }

        $reference = 'MV-'.Str::upper(Str::random(18));
        try {
            $payment = $paystack->initialize($request->user()->email, (int) round((float) $order->total * 100), route('checkout.callback'), $reference);
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->route('customer.dashboard')->with('status', 'We could not restart this payment. Please contact support if the issue continues.');
        }

        $order->update(['payment_status' => 'pending', 'payment_reference' => $reference, 'payment_authorization_url' => $payment['authorization_url']]);

        return redirect()->away($payment['authorization_url']);
    }

    public function callback(Request $request, PaystackGateway $paystack): RedirectResponse
    {
        $reference = $request->string('reference')->toString();
        $order = Order::query()->where('payment_reference', $reference)->where('user_id', $request->user()?->id)->firstOrFail();

        try {
            $transaction = $paystack->verify($reference);
        } catch (Throwable $exception) {
            report($exception);
            return redirect()->route('customer.dashboard')->with('status', 'Payment verification is delayed. Your order will update when Paystack confirms it.');
        }

        if (($transaction['status'] ?? null) !== 'success'
            || (int) ($transaction['amount'] ?? 0) !== (int) round((float) $order->total * 100)
            || ($transaction['currency'] ?? null) !== 'NGN'
            || ($transaction['reference'] ?? null) !== $reference) {
            return redirect()->route('customer.dashboard')->with('status', 'Paystack has not confirmed this payment. The order remains unpaid.');
        }

        $this->markPaid($order, $transaction);
        return redirect()->route('customer.orders.receipt', $order)->with('status', 'Payment received. Your order is confirmed.');
    }

    public function webhook(Request $request, PaystackGateway $paystack): \Illuminate\Http\Response
    {
        $payload = $request->getContent();
        $signature = $request->header('x-paystack-signature', '');
        abort_unless($paystack->validWebhookSignature($payload, $signature), 401);
        $event = json_decode($payload, true);
        if (($event['event'] ?? null) === 'charge.success') {
            $data = $event['data'] ?? [];
            $order = Order::query()->where('payment_reference', $data['reference'] ?? '')->first();
            if ($order && ($data['status'] ?? null) === 'success'
                && (int) ($data['amount'] ?? 0) === (int) round((float) $order->total * 100)
                && ($data['currency'] ?? null) === 'NGN') {
                $this->markPaid($order, $data);
            }
        }
        return response('ok');
    }

    /** @param array<string, mixed> $transaction */
    private function markPaid(Order $order, array $transaction): void
    {
        $wasMarkedPaid = DB::transaction(function () use ($order, $transaction): bool {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->payment_status === 'paid') {
                return false;
            }
            $lockedOrder->update([
                'payment_status' => 'paid', 'status' => 'processing', 'placed_at' => now(),
                'payment_transaction_id' => isset($transaction['id']) ? (int) $transaction['id'] : null,
            ]);
            $lockedOrder->sellerOrders()->whereNull('delivery_due_at')->update(['delivery_due_at' => now()->addDays(5)]);
            foreach ($lockedOrder->items()->with('listing')->get() as $item) {
                if ($item->listing?->type === MarketplaceListingType::Product) {
                    $item->listing->decrement('stock_quantity', $item->quantity);
                }
            }
            $cart = $lockedOrder->user->customerCart;
            $cart?->items()->delete();

            return true;
        });

        if (! $wasMarkedPaid) {
            return;
        }

        $order->load(['user', 'sellerOrders.sellerProfile.user', 'sellerOrders.items']);
        try {
            Mail::to($order->user->email)->send(new CustomerOrderReceipt($order));
        } catch (Throwable $exception) {
            report($exception);
        }

        foreach ($order->sellerOrders as $sellerOrder) {
            $sellerEmail = $sellerOrder->sellerProfile?->user?->email;
            if ($sellerEmail) {
                try {
                    Mail::to($sellerEmail)->send(new SellerNewOrder($sellerOrder));
                } catch (Throwable $exception) {
                    report($exception);
                }
            }
        }
    }

    /** @return \Illuminate\Support\Collection<int, array{listing: MarketplaceListing, quantity: int}> */
    private function cartItems(User $customer): \Illuminate\Support\Collection
    {
        return ($customer->customerCart?->items()->with(['listing.sellerProfile', 'listing.categoryRecord'])->get() ?? collect())
            ->map(fn (CustomerCartItem $item): ?array => $item->listing
                && $item->listing->status === MarketplaceListingStatus::Published
                && $item->listing->sellerProfile?->status === SellerApplicationStatus::Approved
                && (int) $item->listing->seller_profile_id !== (int) ($customer->sellerProfile?->id ?? 0)
                    ? ['listing' => $item->listing, 'quantity' => (int) $item->quantity]
                    : null)
            ->filter()->values();
    }
}
