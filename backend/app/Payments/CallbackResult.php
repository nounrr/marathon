<?php

namespace App\Payments;

final readonly class CallbackResult
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public bool $verified,
        public bool $success,
        public ?string $paymentUlid,
        public ?int $amountCents,
        public ?string $gatewayRef,
        public array $payload = [],
    ) {}
}
