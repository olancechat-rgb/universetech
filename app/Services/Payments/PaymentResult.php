<?php

namespace App\Services\Payments;

/**
 * Outcome of a gateway callback handled by a driver.
 */
final class PaymentResult
{
    public const OUTCOME_PAID = 'paid';
    public const OUTCOME_FAILED = 'failed';
    public const OUTCOME_CANCELLED = 'cancelled';
    public const OUTCOME_PENDING = 'pending';

    /**
     * @param array<string, mixed> $raw raw payload kept on payments.raw_response
     */
    public function __construct(
        public readonly string $outcome,
        public readonly ?string $note = null,
        public readonly ?float $amount = null,
        public readonly array $raw = [],
        public readonly ?string $gatewayRef = null,
    ) {
    }

    /** @param array<string, mixed> $raw */
    public static function paid(?float $amount = null, array $raw = [], ?string $note = null, ?string $gatewayRef = null): self
    {
        return new self(self::OUTCOME_PAID, $note, $amount, $raw, $gatewayRef);
    }

    /** @param array<string, mixed> $raw */
    public static function failed(?string $note = null, array $raw = []): self
    {
        return new self(self::OUTCOME_FAILED, $note, null, $raw);
    }

    /** @param array<string, mixed> $raw */
    public static function cancelled(?string $note = null, array $raw = []): self
    {
        return new self(self::OUTCOME_CANCELLED, $note, null, $raw);
    }

    /** @param array<string, mixed> $raw */
    public static function pending(?string $note = null, array $raw = []): self
    {
        return new self(self::OUTCOME_PENDING, $note, null, $raw);
    }
}
