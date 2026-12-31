<?php

namespace App\Modules\Integrations\Payments;

/**
 * Counter payments (cash / UPI reference / card terminal): the reference
 * captured at the desk is proof of payment, so charges succeed immediately.
 * Webhook verification is only used for true online gateways.
 */
class ManualGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'manual';
    }

    public function charge(float $amount, string $reference, array $metadata = []): array
    {
        return ['success' => true, 'reference' => $reference, 'message' => null];
    }

    public function verifyWebhook(array $payload, ?string $signature = null): bool
    {
        return ($payload['verified'] ?? false) === true;
    }

    public function refund(float $amount, string $reference, array $metadata = []): array
    {
        return ['success' => true, 'reference' => $reference, 'message' => null];
    }
}
