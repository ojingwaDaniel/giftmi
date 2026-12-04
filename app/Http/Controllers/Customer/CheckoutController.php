<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Mail\CustomerOrderReceipt;
use App\Mail\SellerNewOrder;
use App\MarketplaceListingStatus;
use App\MarketplaceListingType;
use App\Models\CustomerCartItem;
use App\Models\DeliveryZone;
use App\Models\MarketplaceListing;
use App\Models\LogisticsQuote;
use App\Models\LogisticsShipment;
use App\Models\LogisticsShipmentItem;
use App\Models\Order;
use App\Models\User;
use App\SellerApplicationStatus;
use App\Services\CheckoutPricingService;
use App\Services\PaystackGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
            return redirect()->route('cart.index')->with('status', session('cart_notice') ?: 'Add an item from another seller to your bag before checkout.');
        }

        $hasProducts = $items->contains(fn (array $item): bool => $item['listing']->type === MarketplaceListingType::Product);
        $hasServices = $items->contains(fn (array $item): bool => $item['listing']->type === MarketplaceListingType::Service);
        $earliestDeliveryDate = now()->addHours($hasServices ? 120 : ($hasProducts ? 48 : 120))->toDateString();
        $requestedDeliveryDate = old('requested_delivery_date', now()->addDays($hasServices ? 5 : 3)->toDateString());
        $rushDelivery = $hasProducts && ! $hasServices && $this->isRushDate($requestedDeliveryDate);
        $zones = DeliveryZone::query()->where('is_active', true)
            ->orderBy('state')->orderByDesc('delivery_fee')->orderByDesc('id')->get()
            ->unique(fn (DeliveryZone $candidate): string => mb_strtolower(trim($candidate->state)))
            ->values();
        $zone = $zones->first(fn (DeliveryZone $candidate): bool => strcasecmp(trim($candidate->state), trim((string) $customer->state)) === 0);

        $pricingSettings = \App\Models\MarketplacePricingSetting::query()->pluck('value', 'key');
        $configuredMethods = config('logistics.enabled') ? array_map('trim', explode(',', (string) ($pricingSettings['logistics_enabled_methods'] ?? implode(',', config('logistics.enabled_methods', ['seller']))))) : ['seller'];
        $effectiveMethods = array_values(array_intersect(config('logistics.enabled') ? config('logistics.enabled_methods', ['seller']) : ['seller'], $configuredMethods));
        return view('checkout.index', [
            'customer' => $customer,
            'items' => $items,
            'zones' => $zones,
            'hasProducts' => $hasProducts,
            'hasServices' => $hasServices,
            'earliestDeliveryDate' => $earliestDeliveryDate,
            'latestSelectableDate' => now()->addDays(90)->toDateString(),
            'requestedDeliveryDate' => $requestedDeliveryDate,
            'deliveryMethods' => $effectiveMethods ?: ['seller'],
            'logisticsQuoteUrl' => route('checkout.logistics.quotes'),
            'productSellerGroups' => $items->filter(fn (array $item): bool => $item['listing']->type === MarketplaceListingType::Product)->groupBy(fn (array $item): int => (int) $item['listing']->seller_profile_id)->map(fn ($group) => ['sellerId' => (int) $group->first()['listing']->seller_profile_id, 'sellerName' => $group->first()['listing']->sellerProfile->business_name])->values(),
            'selectedZone' => $zone,
            'quote' => $this->pricing->quote($items, $zone, $rushDelivery),
            'states' => config('marketplace.states'),
            'csrfToken' => csrf_token(),
            'statusMessage' => session('cart_notice') ?? session('status'),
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
        $hasServices = $items->contains(fn (array $item): bool => $item['listing']->type === MarketplaceListingType::Service);
        $requestedMethod = $request->input('delivery_method', 'seller');
        $needsAddress = $hasProducts && $requestedMethod !== 'pickup';
        $currentSettings = \App\Models\MarketplacePricingSetting::query()->pluck('value', 'key');
        $configuredDeliveryMethods = array_map('trim', explode(',', (string) ($currentSettings['logistics_enabled_methods'] ?? implode(',', config('logistics.enabled_methods', ['seller'])))));
        $allowedDeliveryMethods = config('logistics.enabled')
            ? array_values(array_intersect(config('logistics.enabled_methods', ['seller']), $configuredDeliveryMethods))
            : ['seller'];
        $minimumDeliveryDate = now()->addHours($hasServices ? 120 : ($hasProducts ? 48 : 120));
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'address_line_1' => [$needsAddress ? 'required' : 'nullable', 'string', 'max:180'],
            'address_line_2' => ['nullable', 'string', 'max:180'],
            'city' => [$needsAddress ? 'required' : 'nullable', 'string', 'max:100'],
            'state' => [$needsAddress ? 'required' : 'nullable', Rule::in(config('marketplace.states'))],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'delivery_method' => ['nullable', Rule::in($allowedDeliveryMethods ?: ['seller'])],
            'logistics_quote_ids' => ['required_if:delivery_method,shipbubble', 'array', 'min:1'],
            'logistics_quote_ids.*' => ['integer', 'distinct', 'exists:logistics_quotes,id'],
            'recipient_name' => ['required_if:delivery_method,shipbubble', 'nullable', 'string', 'max:150'],
            'recipient_phone' => ['required_if:delivery_method,shipbubble', 'nullable', 'string', 'max:32'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'delivery_instructions' => ['nullable', 'string', 'max:1000'], 'gift_message' => ['nullable', 'string', 'max:500'],
            'is_anonymous_gift' => ['sometimes', 'boolean'],
            'delivery_zone_id' => [($hasProducts && ($request->input('delivery_method', 'seller') === 'seller')) ? 'required' : 'nullable', 'nullable', 'integer', 'exists:delivery_zones,id'],
            'requested_delivery_date' => ['required', 'date', 'after_or_equal:'.$minimumDeliveryDate->toDateString(), 'before_or_equal:'.now()->addDays(90)->toDateString()],
        ]);
        $requestedDeliveryDate = Carbon::parse($validated['requested_delivery_date'])->endOfDay();
        if ($requestedDeliveryDate->lt(now()->addHours($hasServices ? 120 : ($hasProducts ? 48 : 120)))) {
            throw ValidationException::withMessages(['requested_delivery_date' => $hasServices
                ? 'Services need at least 5 days before the requested delivery date.'
                : 'Please allow at least 48 hours before the requested delivery date.']);
        }
        $rushDelivery = $hasProducts && ! $hasServices && $requestedDeliveryDate->lt(now()->addHours(72));
        $zone = null;
        $deliveryMethod = $validated['delivery_method'] ?? 'seller';
        $productSellerIds = $items->filter(fn (array $item): bool => $item['listing']->type === MarketplaceListingType::Product)->pluck('listing.seller_profile_id')->unique()->map(fn ($id): int => (int) $id)->values();
        $selectedLogisticsQuotes = collect();
        if ($deliveryMethod === 'shipbubble') {
            $selectedLogisticsQuotes = LogisticsQuote::query()->with('pickupAddress')
                ->where('customer_id', $customer->id)->where('provider', 'shipbubble')->whereIn('id', $validated['logistics_quote_ids'] ?? [])
                ->where('checkout_expires_at', '>', now())->where('expires_at', '>', now())->get();
            $quotedSellerIds = $selectedLogisticsQuotes->pluck('seller_profile_id')->map(fn ($id): int => (int) $id)->unique()->sort()->values();
            abort_unless($quotedSellerIds->all() === $productSellerIds->sort()->values()->all() && $selectedLogisticsQuotes->count() === $productSellerIds->count(), 422, 'Choose one current courier quote for every seller in your bag.');
            foreach ($selectedLogisticsQuotes as $shippingQuote) {
                abort_unless($shippingQuote->service_type === 'pickup' && $shippingQuote->pickupAddress?->provider_validated_at, 422, 'This courier quote is no longer available. Refresh delivery options.');
                abort_unless(($shippingQuote->address_snapshot['date'] ?? null) === $validated['requested_delivery_date'] && strcasecmp((string) ($shippingQuote->address_snapshot['city'] ?? ''), $validated['city']) === 0 && strcasecmp((string) ($shippingQuote->address_snapshot['state'] ?? ''), $validated['state']) === 0, 422, 'The courier quote does not match your delivery address or date. Refresh delivery options.');
            }
        }
        if ($hasProducts && $deliveryMethod === 'seller') {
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
            'phone' => $validated['phone'], 'address_line_1' => $validated['address_line_1'] ?? null,
            'address_line_2' => $validated['address_line_2'] ?? null, 'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null, 'postal_code' => $validated['postal_code'] ?? null,
        ]);
        $quote = $this->pricing->quote($items, $deliveryMethod === 'seller' ? $zone : null, $rushDelivery && $deliveryMethod === 'seller');
        $logisticsTotal = 0.0;
        $logisticsMarkup = 0.0;
        if ($deliveryMethod === 'shipbubble') {
            $logisticsTotal = (float) $selectedLogisticsQuotes->sum('amount');
            $selectedMarkup = (float) $selectedLogisticsQuotes->sum('markup_amount');
            $logisticsMarkup = $selectedMarkup;
            $quote['rush_delivery_fee'] = $rushDelivery ? round($logisticsTotal * ((float) $quote['rush_delivery_rate'] / 100), 2) : 0.0;
            $quote['base_shipping'] = round($logisticsTotal + $selectedMarkup + array_sum(array_column($quote['items'], 'delivery_surcharge')), 2);
            $quote['shipping'] = round($quote['base_shipping'] + $quote['rush_delivery_fee'], 2);
            $quote['total'] = round($quote['subtotal'] + $quote['shipping'] + $quote['service_fee'], 2);
        } elseif ($deliveryMethod === 'pickup') {
            $quote['shipping'] = $quote['base_shipping'] = $quote['rush_delivery_fee'] = 0.0;
            $quote['total'] = round($quote['subtotal'] + $quote['service_fee'], 2);
        }
        $reference = 'MV-'.Str::upper(Str::random(18));

        $order = DB::transaction(function () use ($customer, $validated, $zone, $quote, $reference, $requestedDeliveryDate, $deliveryMethod, $selectedLogisticsQuotes, $logisticsTotal, $logisticsMarkup): Order {
            $order = $customer->orders()->create([
                'order_number' => $reference, 'status' => 'pending', 'payment_status' => 'pending', 'currency' => 'NGN',
                'subtotal' => $quote['subtotal'], 'shipping_total' => $quote['shipping'], 'service_fee' => $quote['service_fee'],
                'commission_total' => $quote['commission'], 'delivery_margin_total' => $quote['delivery_margin'],
                'total' => $quote['total'], 'delivery_zone_id' => $zone?->id, 'delivery_zone_name' => $zone?->state,
                'requested_delivery_date' => $requestedDeliveryDate->toDateString(),
                'rush_delivery_fee' => $quote['rush_delivery_fee'],
                'recipient_name' => $validated['recipient_name'] ?? $customer->name,
                'recipient_phone' => $validated['recipient_phone'] ?? $validated['phone'],
                'recipient_email' => $validated['recipient_email'] ?? null,
                'delivery_instructions' => $validated['delivery_instructions'] ?? null,
                'gift_message' => $validated['gift_message'] ?? null,
                'is_anonymous_gift' => (bool) ($validated['is_anonymous_gift'] ?? false),
                'logistics_total' => $logisticsTotal, 'logistics_markup_total' => $logisticsMarkup,
                'delivery_address' => $validated['address_line_1'] ?? null, 'delivery_address_line_2' => $validated['address_line_2'] ?? null,
                'delivery_city' => $validated['city'] ?? null, 'delivery_state' => $validated['state'] ?? null,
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
            $sellerGroups = collect($quote['items'])->groupBy(fn (array $line): int => (int) $line['listing']->seller_profile_id);
            $productSellerCount = $productSellerIds->count();
            $rushShare = $productSellerCount > 0 ? round($quote['rush_delivery_fee'] / $productSellerCount, 2) : 0.0;
            $allocatedRush = 0.0;
            $productSellerIds = $productSellerIds->values();

            foreach ($sellerGroups as $sellerProfileId => $sellerLines) {
                $sellerHasProducts = $sellerLines->contains(fn (array $line): bool => $line['listing']->type === MarketplaceListingType::Product);
                $rushShareForSeller = 0.0;
                if ($productSellerIds->contains((int) $sellerProfileId)) {
                    $isLastProductSeller = (int) $productSellerIds->last() === (int) $sellerProfileId;
                    $rushShareForSeller = $isLastProductSeller
                        ? round($quote['rush_delivery_fee'] - $allocatedRush, 2)
                        : $rushShare;
                    $allocatedRush += $rushShareForSeller;
                }
                $deliveryAmount = $deliveryMethod === 'seller' && $sellerHasProducts
                    ? (float) ($zone?->delivery_fee ?? 0) + (float) $sellerLines->sum('delivery_surcharge') + $rushShareForSeller
                    : 0.0;
                $sellerOrder = $order->sellerOrders()->create([
                    'seller_profile_id' => $sellerProfileId,
                    'item_subtotal' => $sellerLines->sum('line_total'),
                    'commission_amount' => $sellerLines->sum('commission_amount'),
                    'delivery_amount' => $deliveryAmount,
                    'seller_amount' => $sellerLines->sum('seller_amount') + ($deliveryMethod === 'seller' ? $deliveryAmount : 0),
                    'status' => 'processing',
                    'payout_status' => 'held',
                    'delivery_method' => $sellerHasProducts ? $deliveryMethod : 'service',
                ]);

                $order->items()->where('seller_profile_id', $sellerProfileId)->update(['seller_order_id' => $sellerOrder->id]);
                if ($deliveryMethod === 'shipbubble' && $sellerHasProducts) {
                    $shippingQuote = $selectedLogisticsQuotes->firstWhere('seller_profile_id', (int) $sellerProfileId);
                    $pickup = $shippingQuote->pickupAddress;
                    $shipment = LogisticsShipment::create([
                        'seller_order_id' => $sellerOrder->id, 'logistics_quote_id' => $shippingQuote->id,
                        'provider' => 'shipbubble', 'status' => 'awaiting_seller_preparation',
                        'courier_id' => $shippingQuote->courier_id, 'courier_name' => $shippingQuote->courier_name,
                        'shipping_cost' => $shippingQuote->provider_wallet_amount ?: $shippingQuote->amount, 'currency' => 'NGN',
                        'pickup_snapshot' => ['business' => $pickup->business_name, 'contact' => $pickup->contact_name, 'phone' => $pickup->phone, 'email' => $pickup->email, 'address' => $pickup->street_address, 'city' => $pickup->city, 'state' => $pickup->state],
                        'recipient_snapshot' => ['name' => $validated['recipient_name'], 'phone' => $validated['recipient_phone'], 'email' => $validated['recipient_email'] ?? null, 'address' => $validated['address_line_1'], 'address_line_2' => $validated['address_line_2'] ?? null, 'city' => $validated['city'], 'state' => $validated['state'], 'postal_code' => $validated['postal_code'] ?? null, 'instructions' => $validated['delivery_instructions'] ?? null, 'anonymous' => (bool) ($validated['is_anonymous_gift'] ?? false)],
                    ]);
                    foreach ($sellerLines->filter(fn (array $line): bool => $line['listing']->type === MarketplaceListingType::Product) as $line) {
                        $item = $order->items()->where('marketplace_listing_id', $line['listing']->id)->first();
                        if ($item) LogisticsShipmentItem::create(['logistics_shipment_id' => $shipment->id, 'order_item_id' => $item->id, 'quantity' => $line['quantity'], 'item_snapshot' => ['title' => $line['listing']->title, 'weight_kg' => $line['listing']->weight_kg, 'length_cm' => $line['listing']->package_length_cm, 'width_cm' => $line['listing']->package_width_cm, 'height_cm' => $line['listing']->package_height_cm]]);
                    }
                }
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

    public function webhook(Request $request, PaystackGateway $paystack): Response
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
            $deliveryDueAt = $lockedOrder->requested_delivery_date?->copy()->endOfDay() ?? now()->addDays(5);
            $lockedOrder->sellerOrders()->whereNull('delivery_due_at')->update(['delivery_due_at' => $deliveryDueAt]);
            $shippingOrders = $lockedOrder->sellerOrders()->with('logisticsShipment.quote')->get();
            foreach ($shippingOrders as $sellerOrder) {
                $shippingQuote = $sellerOrder->logisticsShipment?->quote;
                if (! $shippingQuote) continue;
                \App\Models\LogisticsFinancialTransaction::firstOrCreate(['reference' => 'customer-delivery-'.$sellerOrder->id], [
                    'order_id' => $lockedOrder->id, 'seller_order_id' => $sellerOrder->id,
                    'logistics_shipment_id' => $sellerOrder->logisticsShipment->id, 'transaction_type' => 'customer_delivery_charge',
                    'amount' => (float) $shippingQuote->amount + (float) $shippingQuote->markup_amount + (float) $sellerOrder->items->sum('delivery_surcharge'), 'currency' => 'NGN',
                ]);
                if ((float) $shippingQuote->markup_amount > 0) {
                    \App\Models\LogisticsFinancialTransaction::firstOrCreate(['reference' => 'delivery-handling-'.$sellerOrder->id], [
                        'order_id' => $lockedOrder->id, 'seller_order_id' => $sellerOrder->id,
                        'logistics_shipment_id' => $sellerOrder->logisticsShipment->id, 'transaction_type' => 'delivery_handling_revenue',
                        'amount' => $shippingQuote->markup_amount, 'currency' => 'NGN',
                    ]);
                }
            }
            if ((float) $lockedOrder->rush_delivery_fee > 0) {
                \App\Models\LogisticsFinancialTransaction::firstOrCreate(['reference' => 'priority-delivery-'.$lockedOrder->id], [
                    'order_id' => $lockedOrder->id, 'transaction_type' => 'priority_delivery_fee',
                    'amount' => (float) $lockedOrder->rush_delivery_fee, 'currency' => 'NGN',
                ]);
            }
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

    /** @return Collection<int, array{listing: MarketplaceListing, quantity: int}> */
    private function cartItems(User $customer): Collection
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

    private function isRushDate(?string $date): bool
    {
        if (! $date) {
            return false;
        }

        try {
            return Carbon::parse($date)->endOfDay()->lt(now()->addHours(72));
        } catch (Throwable) {
            return false;
        }
    }
}
