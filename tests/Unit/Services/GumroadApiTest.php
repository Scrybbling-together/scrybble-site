<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\GumroadSubscriptionEnd;
use App\Exceptions\Gumroad\GumroadLicenseNotFoundException;
use App\Exceptions\Gumroad\GumroadUnavailableException;
use App\Services\GumroadApi;
use Generator;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

#[CoversClass(GumroadApi::class)]
final class GumroadApiTest extends TestCase
{
    private function aGumroadApiAnswering(int $status, array|string $body = []): GumroadApi
    {
        $reply = new GuzzleResponse($status, [], is_array($body) ? json_encode($body) : $body);

        return new GumroadApi(new Client(['handler' => HandlerStack::create(new MockHandler([$reply]))]));
    }

    /**
     * @param  array<string, mixed>  $purchase  overrides for the purchase part of the reply
     */
    private function aVerifyLicenseReply(array $purchase = []): array
    {
        return [
            'success' => true,
            'uses' => 3,
            'purchase' => [
                'order_number' => 1001,
                'sale_id' => 'sale-abc',
                'subscription_id' => 'sub-xyz',
                'subscription_cancelled_at' => null,
                'subscription_ended_at' => null,
                'subscription_failed_at' => null,
                ...$purchase,
            ],
        ];
    }

    public function test_verify_license_throws_license_not_found_when_gumroad_answers_404(): void
    {
        $api = $this->aGumroadApiAnswering(Response::HTTP_NOT_FOUND, [
            'success' => false,
            'message' => 'That license does not exist for the provided product.',
        ]);

        $this->expectException(GumroadLicenseNotFoundException::class);

        $api->verifyLicense('LICENSE-KEY');
    }

    public function test_verify_license_throws_unavailable_when_gumroad_answers_with_a_server_error(): void
    {
        $api = $this->aGumroadApiAnswering(Response::HTTP_SERVICE_UNAVAILABLE);

        $this->expectException(GumroadUnavailableException::class);

        $api->verifyLicense('LICENSE-KEY');
    }

    public function test_verify_license_throws_unavailable_when_gumroad_rejects_the_request(): void
    {
        $api = $this->aGumroadApiAnswering(Response::HTTP_UNAUTHORIZED);

        $this->expectException(GumroadUnavailableException::class);

        $api->verifyLicense('LICENSE-KEY');
    }

    public function test_verify_license_returns_the_verification_of_a_valid_license(): void
    {
        $api = $this->aGumroadApiAnswering(Response::HTTP_OK, $this->aVerifyLicenseReply());

        $verification = $api->verifyLicense('LICENSE-KEY');

        $this->assertTrue($verification->accepted);
        $this->assertSame(3, $verification->uses);
        $this->assertSame(1001, $verification->purchase->orderNumber);
        $this->assertSame('sale-abc', $verification->purchase->saleId);
        $this->assertSame('sub-xyz', $verification->purchase->subscriptionId);
        $this->assertTrue($verification->purchase->subscriptionActive);
    }

    public function test_verify_license_returns_no_purchase_when_gumroad_does_not_accept_the_license(): void
    {
        $api = $this->aGumroadApiAnswering(Response::HTTP_OK, ['success' => false]);

        $verification = $api->verifyLicense('LICENSE-KEY');

        $this->assertFalse($verification->accepted);
        $this->assertNull($verification->purchase);
    }

    #[DataProvider('subscriptionEnds')]
    public function test_verify_license_reports_a_subscription_as_inactive(GumroadSubscriptionEnd $end): void
    {
        $api = $this->aGumroadApiAnswering(Response::HTTP_OK, $this->aVerifyLicenseReply([$end->value => '2026-01-01T00:00:00Z']));

        $this->assertFalse($api->verifyLicense('LICENSE-KEY')->purchase->subscriptionActive);
    }

    public static function subscriptionEnds(): Generator
    {
        foreach (GumroadSubscriptionEnd::cases() as $end) {
            yield $end->name => [$end];
        }
    }

    public function test_verify_license_throws_unavailable_when_the_reply_is_not_json(): void
    {
        $api = $this->aGumroadApiAnswering(Response::HTTP_OK, 'not json');

        $this->expectException(GumroadUnavailableException::class);

        $api->verifyLicense('LICENSE-KEY');
    }
}
