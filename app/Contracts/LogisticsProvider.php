<?php

namespace App\Contracts;

interface LogisticsProvider
{
    /** @param array<string, mixed> $address @return array<string, mixed> */
    public function validateAddress(array $address): array;

    /** @param array<string, mixed> $shipment @return array<string, mixed> */
    public function rates(array $shipment): array;

    /** @param array<string, mixed> $quote @return array<string, mixed> */
    public function createShipment(array $quote): array;

    /** @return array<string, mixed>|null */
    public function track(string $providerShipmentId): ?array;

    public function cancel(string $providerShipmentId): bool;

    /** @param array<string, mixed> $event @return array<string, mixed>|null */
    public function processWebhook(array $event): ?array;

    /** @return array<string, mixed>|null */
    public function reconcile(string $providerShipmentId): ?array;
}
