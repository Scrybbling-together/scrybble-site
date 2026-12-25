<?php

namespace Tests\Support;

use App\Exceptions\Gumroad\GumroadLicenseNotFoundException;
use App\Exceptions\Gumroad\GumroadUnavailableException;
use App\Services\Gumroad\GumroadLicenseVerification;
use App\Services\Gumroad\GumroadPurchase;
use App\Services\GumroadApi;

trait FakesGumroadApi
{
    private function gumroadApiAccepts(
        GumroadPurchase $purchase = new GumroadPurchase(orderNumber: 1001, saleId: 'sale-abc', subscriptionId: 'sub-xyz', subscriptionActive: true),
        int $uses = 1,
    ): void {
        $this->gumroadApiReturns(new GumroadLicenseVerification(accepted: true, uses: $uses, purchase: $purchase));
    }

    private function gumroadApiRejects(): void
    {
        $this->gumroadApiReturns(new GumroadLicenseVerification(accepted: false));
    }

    private function gumroadApiDoesNotKnowTheLicense(): void
    {
        $this->gumroadApiReplies(fn ($stub) => $stub->willThrowException(new GumroadLicenseNotFoundException));
    }

    private function gumroadApiIsUnavailable(): void
    {
        $this->gumroadApiReplies(fn ($stub) => $stub->willThrowException(new GumroadUnavailableException));
    }

    private function gumroadApiReturns(GumroadLicenseVerification $verification): void
    {
        $this->gumroadApiReplies(fn ($stub) => $stub->willReturn($verification));
    }

    private function gumroadApiReplies(callable $configure): void
    {
        $api = $this->createStub(GumroadApi::class);
        $configure($api->method('verifyLicense'));
        $this->app->instance(GumroadApi::class, $api);
    }
}
