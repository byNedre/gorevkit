<?php

namespace App\Offerwalls;

class PostbackResult
{
    public function __construct(
        public int|string $userId,
        public string $transactionId,
        public float $payoutUsd,
        public bool $isReversal = false,
        public ?string $offerName = null,
        public ?string $ip = null,
    ) {}
}
