<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaystackGateway
{
    private function request(): PendingRequest
    {
        $secret = config('services.paystack.secret_key');

        if (! is_string($secret) || $secret === '') {
            throw new RuntimeException('Paystack is not configured. Add PAYSTACK_SECRET_KEY to the application environment.');
        }

        return Http::baseUrl('https://api.paystack.co')
            ->withToken($secret)
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15);
    }

    /** @return array{authorization_url: string, reference: string} */
    public function initialize(string $email, int $amountKobo, string $callbackUrl, string $reference): array
    {
        $response = $this->request()->post('/transaction/initialize', [
            'email' => $email,
            'amount' => $amountKobo,
            'currency' => 'NGN',
            'callback_url' => $callbackUrl,
            'reference' => $reference,
            'metadata' => ['order_reference' => $reference],
        ])->throw()->json('data');

        if (! is_array($response) || ! filter_var($response['authorization_url'] ?? null, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Paystack did not return a valid checkout link.');
        }

        return ['authorization_url' => $response['authorization_url'], 'reference' => (string) $response['reference']];
    }

    /** @return array<string, mixed> */
    public function verify(string $reference): array
    {
        return $this->request()->get('/transaction/verify/'.rawurlencode($reference))
            ->throw()->json('data') ?? [];
    }

    /** @return array{account_name: string, account_number: string} */
    public function resolveBankAccount(string $accountNumber, string $bankCode): array
    {
        $data = $this->request()->get('/bank/resolve', ['account_number' => $accountNumber, 'bank_code' => $bankCode])->throw()->json('data');
        if (! is_array($data) || empty($data['account_name'])) {
            throw new RuntimeException('Paystack could not verify this bank account.');
        }
        return ['account_name' => (string) $data['account_name'], 'account_number' => (string) ($data['account_number'] ?? $accountNumber)];
    }

    /** @return array<int, array{name: string, code: string}> */
    public function banks(): array
    {
        $data = $this->request()->get('/bank', ['country' => 'nigeria', 'currency' => 'NGN', 'perPage' => 100])->throw()->json('data');
        return collect(is_array($data) ? $data : [])->map(fn (array $bank): array => ['name' => (string) ($bank['name'] ?? ''), 'code' => (string) ($bank['code'] ?? '')])->filter(fn (array $bank): bool => $bank['name'] !== '' && $bank['code'] !== '')->values()->all();
    }

    public function createTransferRecipient(string $name, string $accountNumber, string $bankCode): string
    {
        $data = $this->request()->post('/transferrecipient', ['type' => 'nuban', 'name' => $name, 'account_number' => $accountNumber, 'bank_code' => $bankCode, 'currency' => 'NGN'])->throw()->json('data');
        if (! is_array($data) || empty($data['recipient_code'])) {
            throw new RuntimeException('Paystack could not create a payout recipient.');
        }
        return (string) $data['recipient_code'];
    }

    /** @return array{status: string, transfer_code: string|null, reference: string|null} */
    public function initiateTransfer(int $amountKobo, string $recipientCode, string $reference, string $reason): array
    {
        $data = $this->request()->post('/transfer', ['source' => 'balance', 'amount' => $amountKobo, 'recipient' => $recipientCode, 'reference' => $reference, 'reason' => $reason])->throw()->json('data');
        return ['status' => (string) ($data['status'] ?? 'pending'), 'transfer_code' => isset($data['transfer_code']) ? (string) $data['transfer_code'] : null, 'reference' => isset($data['reference']) ? (string) $data['reference'] : null];
    }

    /** @return array<string, mixed> */
    public function finalizeTransfer(string $transferCode, string $otp): array
    {
        return $this->request()->post('/transfer/finalize_transfer', ['transfer_code' => $transferCode, 'otp' => $otp])->throw()->json('data') ?? [];
    }

    public function validWebhookSignature(string $payload, string $signature): bool
    {
        $header = request()->header('paystack-signature');
        if (is_string($header) && preg_match('/(?:^|[,; ])t=(\d+)[,; ]+v1=([a-f0-9]+)/i', $header, $matches) === 1) {
            $timestamp = (int) $matches[1];
            $secret = config('services.paystack.webhook_secret');
            if (abs(time() - $timestamp) > 300 || ! is_string($secret) || $secret === '') {
                return false;
            }
            return hash_equals(hash_hmac('sha512', $timestamp.'.'.$payload, $secret), $matches[2]);
        }

        $secret = config('services.paystack.secret_key');
        return is_string($secret) && $secret !== '' && $signature !== ''
            && hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }
}
