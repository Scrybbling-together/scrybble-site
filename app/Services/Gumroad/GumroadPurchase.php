<?php

declare(strict_types=1);

namespace App\Services\Gumroad;

final readonly class GumroadPurchase
{
    public function __construct(
        public int $orderNumber,
        public string $saleId,
        public ?string $subscriptionId,
        public bool $subscriptionActive,
    ) {}
}
