# Giftmi logistics deployment notes

This module adds Shipbubble as the first courier adapter. The feature flag is off by default. Do not enable production bookings until sandbox checkout, wallet funding, webhook delivery, refund handling, and full seller/customer confirmation have been verified.

## Environment

Set these on the application server (never in Vite variables or client code):

```dotenv
LOGISTICS_ENABLED=false
LOGISTICS_PROVIDER=shipbubble
LOGISTICS_DEFAULT_DELIVERY_METHOD=seller
LOGISTICS_ENABLED_METHODS=seller,pickup,shipbubble
LOGISTICS_MARKUP_PERCENT=0
LOGISTICS_HANDLING_FEE=0
LOGISTICS_QUOTE_LIFETIME_MINUTES=30
SHIPBUBBLE_API_KEY=sb_sandbox_replace_with_test_key
SHIPBUBBLE_ENV=sandbox
SHIPBUBBLE_BASE_URL=https://api.shipbubble.com/v1
SHIPBUBBLE_TIMEOUT=15
SHIPBUBBLE_CONNECT_TIMEOUT=5
```

Use a Shipbubble sandbox key first. Shipbubble documents Bearer API keys with `sb_sandbox` and `sb_prod` prefixes. Store the live key only in protected runtime environment variables. Keep `LOGISTICS_ENABLED=false` until required setup and validation are complete.

To expose Shipbubble at checkout after setup, set `LOGISTICS_ENABLED=true`, keep `shipbubble` in `LOGISTICS_ENABLED_METHODS`, and enable it in **Admin → Pricing & delivery → Logistics**. The admin setting cannot enable methods that the server environment has not allowed.

## Database and runtime

Deploy code, then run:

```sh
php artisan migrate --force
php artisan config:cache
php artisan view:clear
```

Run a persistent Laravel queue worker (`php artisan queue:work --tries=4`). Shipment booking and verified webhook processing are asynchronous; a web-only process is insufficient. Configure the host scheduler to run `php artisan schedule:run` every minute. Giftmi schedules `logistics:reconcile` every 15 minutes; the scheduler must be active for missed webhook recovery.

## Seller setup

Each seller must add at least one pickup address under **Seller studio → Pickup addresses**, validate it with Shipbubble, and select a default address. Physical product listings need accurate weight, package dimensions, Shipbubble category, preparation time, and Shipbubble as an eligible method. Product stock remains independently enforced. Services and pickup-only products do not create courier shipments.

## Webhook

Configure the Shipbubble webhook URL as `https://YOUR_DOMAIN/webhooks/shipbubble`. The documented webhook example does not describe a signature-verification contract. Giftmi therefore treats each event as a hint and fetches current shipment state with the authenticated API before updating an order. Keep the endpoint HTTPS and rate-limited. If Shipbubble provides a signed webhook option for the account, add its verification secret before relying on webhook-only updates.

## Sandbox validation

1. Keep `SHIPBUBBLE_ENV=sandbox` and use a sandbox API key.
2. Validate pickup and recipient addresses; add a seller with a verified default pickup location.
3. Create a courier-enabled physical product with realistic weight, dimensions, category, and preparation time.
4. Create a customer cart with one seller, then with multiple sellers; request quotes and confirm each seller receives a separate quote and fee.
5. Confirm the total in Giftmi matches the server-calculated Paystack authorization, including delivery and any configured handling/priority fees.
6. Complete payment only through Paystack verification, mark each seller shipment ready, and verify that exactly one Shipbubble label is created per seller order.
7. Send sandbox webhook events, repeat events, and reconcile from Admin → Logistics. Confirm customer and seller delivery confirmations are both required before payout eligibility.
8. Test address rejection, unavailable quotes, provider timeout, expired checkout quote, wallet insufficiency, cancellation, and dispute/refund recovery with Shipbubble support/sandbox facilities.

Never create a live shipment during tests. The automated provider tests mock Shipbubble HTTP calls.

## Known rollout limits

- Shipbubble rates are only requested for dates within its documented seven-day pickup window. For later preferred gift dates, checkout currently directs customers to seller-managed delivery or to obtain courier rates closer to dispatch; a deferred scheduled-quote workflow is not implemented yet.
- Mixed products for one seller are currently represented as one stacked parcel (maximum length and width, summed heights by quantity). Verify that this packaging assumption fits the seller’s actual packing process before live use; complex cartons/multiple parcels require a package-planning UI and provider model.
- Shipbubble exposes estimates, not a guaranteed arrival date. Giftmi filters available options against the customer's requested latest date using the provider's ETA timestamp, but delivery can still be delayed in transit.
- The documented tracking API is a paginated list; reconciliation scans at most 100 pages. Very high shipment volumes may require provider-side lookup support.
- Shipbubble documents customer-facing `rate_card_amount` separately from the platform wallet `total`; the booking response's `payment.shipping_fee` is saved as actual courier expense. Confirm account-specific settlement and rate behavior with Shipbubble before production.
- Courier delivery does not automatically release seller funds. Seller fulfilment, courier delivery, customer confirmation, and the existing payout controls remain required.
- Alternative providers, multi-parcel cartonization, shipments for future delivery dates outside the provider window, OTP confirmation, and automated provider-wallet alerts are not implemented.

## Production checklist

1. Obtain Shipbubble production approval, KYC, API key, and funded wallet.
2. Verify current API key permissions, rate and booking behavior, cancellation capability, webhook event setup, and any webhook authentication options directly with Shipbubble.
3. Deploy migrations and start queue workers plus the Laravel scheduler.
4. Validate all active seller pickup addresses and product package details.
5. Enable the integration in a controlled rollout, initially for selected sellers and states.
6. Reconcile test orders and ledger figures against Paystack and Shipbubble statements before enabling broad marketplace checkout.

The integration is not considered production-ready until these checks pass in the target Giftmi environment.
