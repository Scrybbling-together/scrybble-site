<?php

declare(strict_types=1);

namespace App\Services\Gumroad;

/**
 * What Gumroad says about a license. `purchase` is null when Gumroad did not accept the license.
 */
final readonly class GumroadLicenseVerification
{
    public function __construct(
        public bool $accepted,
        public int $uses = 0,
        public ?GumroadPurchase $purchase = null,
    ) {}
}
