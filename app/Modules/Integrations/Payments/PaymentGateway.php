<?php

namespace App\Modules\Integrations\Payments;

/**
 * Payment gateway abstraction (spec §16). Razorpay etc. implement this
 * in a later phase; the ManualGateway covers cash/UPI-at-counter flows.
 * Payments are NEVER marked successful before webhook verification
 * for gateway-initiated charges.
 */
interface PaymentGateway
{
    public function name(): string;

    /** @return array{success: bool, reference: ?string, message: ?string} */
    public function charge(float $amount, string $reference, array $metadata = []): array;

    /** Verify a provider webhook payload/signature. */
    public function verifyWebhook(array $payload, ?string $signature = null): bool;

    /** @return array{success: bool, reference: ?string, message: ?string} */
    public function refund(float $amount, string $reference, array $metadata = []): array;
}
