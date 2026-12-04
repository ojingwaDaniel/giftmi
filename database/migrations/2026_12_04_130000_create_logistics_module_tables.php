<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('marketplace_listings', 'weight_kg')) Schema::table('marketplace_listings', function (Blueprint $table): void {
            $table->decimal('weight_kg', 8, 3)->nullable();
            $table->decimal('package_length_cm', 8, 2)->nullable();
            $table->decimal('package_width_cm', 8, 2)->nullable();
            $table->decimal('package_height_cm', 8, 2)->nullable();
            $table->boolean('is_fragile')->default(false);
            $table->boolean('is_perishable')->default(false);
            $table->unsignedBigInteger('shipping_category_id')->nullable();
            $table->unsignedSmallInteger('preparation_minutes')->nullable();
            $table->json('eligible_delivery_methods')->nullable();
        });

        if (! Schema::hasColumn('orders', 'recipient_name')) Schema::table('orders', function (Blueprint $table): void {
            $table->text('recipient_name')->nullable();
            $table->text('recipient_phone')->nullable();
            $table->text('recipient_email')->nullable();
            $table->text('delivery_instructions')->nullable();
            $table->text('gift_message')->nullable();
            $table->boolean('is_anonymous_gift')->default(false);
            $table->decimal('logistics_total', 12, 2)->default(0);
            $table->decimal('logistics_markup_total', 12, 2)->default(0);
        });

        if (! Schema::hasColumn('seller_orders', 'delivery_method')) Schema::table('seller_orders', function (Blueprint $table): void {
            $table->string('delivery_method', 24)->default('seller')->index();
            $table->timestamp('seller_ready_at')->nullable();
        });

        $this->createTableIfMissing('seller_pickup_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_profile_id')->constrained()->cascadeOnDelete();
            $table->string('label', 80)->default('Default pickup');
            $table->string('contact_name', 150);
            $table->string('business_name', 150);
            $table->text('phone');
            $table->text('email');
            $table->text('street_address');
            $table->string('city', 100);
            $table->string('state', 100);
            $table->string('country', 80)->default('Nigeria');
            $table->text('postal_code')->nullable();
            $table->text('landmark')->nullable();
            $table->json('operating_hours')->nullable();
            $table->text('pickup_instructions')->nullable();
            $table->string('provider_address_code', 64)->nullable()->index();
            $table->timestamp('provider_validated_at')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->index(['seller_profile_id', 'is_default']);
        });

        $this->createTableIfMissing('logistics_quotes', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pickup_address_id')->constrained('seller_pickup_addresses')->restrictOnDelete();
            $table->string('provider', 40);
            $table->string('request_token', 128);
            $table->string('courier_id', 100);
            $table->string('service_code', 100);
            $table->string('courier_name', 150);
            $table->string('service_type', 24);
            $table->decimal('amount', 12, 2);
            $table->decimal('provider_wallet_amount', 12, 2)->default(0);
            $table->decimal('markup_amount', 12, 2)->default(0);
            $table->char('currency', 3)->default('NGN');
            $table->string('pickup_eta', 180)->nullable();
            $table->string('delivery_eta', 180)->nullable();
            $table->timestamp('pickup_eta_at')->nullable();
            $table->timestamp('delivery_eta_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamp('checkout_expires_at')->index();
            $table->text('address_snapshot')->nullable();
            $table->json('provider_data')->nullable();
            $table->timestamps();
            $table->index(['customer_id', 'seller_profile_id', 'expires_at']);
        });

        $this->createTableIfMissing('logistics_validated_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->char('address_hash', 64);
            $table->string('provider', 40);
            $table->string('provider_address_code', 64);
            $table->text('address_snapshot');
            $table->timestamp('validated_at');
            $table->timestamp('expires_at')->index();
            $table->timestamps();
            $table->unique(['customer_id', 'address_hash']);
        });

        $this->createTableIfMissing('logistics_shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('seller_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('logistics_quote_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('provider', 40);
            $table->string('provider_shipment_id', 120)->nullable()->unique();
            $table->string('status', 40)->default('awaiting_seller_preparation')->index();
            $table->string('courier_id', 100)->nullable();
            $table->string('courier_name', 150)->nullable();
            $table->string('tracking_number', 120)->nullable()->index();
            $table->text('tracking_url')->nullable();
            $table->text('shipping_label_url')->nullable();
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->char('currency', 3)->default('NGN');
            $table->text('pickup_snapshot')->nullable();
            $table->text('recipient_snapshot')->nullable();
            $table->json('provider_data')->nullable();
            $table->timestamp('booking_started_at')->nullable();
            $table->timestamp('booked_at')->nullable();
            $table->timestamp('courier_delivered_at')->nullable();
            $table->timestamp('last_provider_event_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();
            $table->index(['provider', 'status', 'updated_at']);
        });

        $this->createTableIfMissing('logistics_shipment_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('logistics_shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->json('item_snapshot');
            $table->timestamps();
        });

        $this->createTableIfMissing('logistics_shipment_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('logistics_shipment_id');
            $table->foreign('logistics_shipment_id', 'lssh_shipment_fk')->references('id')->on('logistics_shipments')->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->string('source', 40);
            $table->string('provider_event_id', 128)->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
            $table->index(['logistics_shipment_id', 'occurred_at'], 'lssh_shipment_occurred_idx');
        });

        $this->createTableIfMissing('logistics_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 40);
            $table->string('event_hash', 64)->unique();
            $table->string('provider_shipment_id', 120)->index();
            $table->string('status', 40)->nullable();
            $table->string('processing_status', 24)->default('queued')->index();
            $table->json('safe_payload')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();
        });

        $this->createTableIfMissing('logistics_financial_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('seller_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('logistics_shipment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('transaction_type', 40)->index();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('NGN');
            $table->string('reference', 128)->nullable()->unique();
            $table->string('status', 24)->default('recorded')->index();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'transaction_type']);
        });
    }

    private function createTableIfMissing(string $tableName, \Closure $definition): void
    {
        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, $definition);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('logistics_financial_transactions');
        Schema::dropIfExists('logistics_webhook_events');
        Schema::dropIfExists('logistics_shipment_status_histories');
        Schema::dropIfExists('logistics_shipment_items');
        Schema::dropIfExists('logistics_shipments');
        Schema::dropIfExists('logistics_quotes');
        Schema::dropIfExists('logistics_validated_addresses');
        Schema::dropIfExists('seller_pickup_addresses');
        Schema::table('seller_orders', fn (Blueprint $table) => $table->dropColumn(['delivery_method', 'seller_ready_at']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['recipient_name', 'recipient_phone', 'recipient_email', 'delivery_instructions', 'gift_message', 'is_anonymous_gift', 'logistics_total', 'logistics_markup_total']));
        Schema::table('marketplace_listings', fn (Blueprint $table) => $table->dropColumn(['weight_kg', 'package_length_cm', 'package_width_cm', 'package_height_cm', 'is_fragile', 'is_perishable', 'shipping_category_id', 'preparation_minutes', 'eligible_delivery_methods']));
    }
};
