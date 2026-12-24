<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Exceptions\Gumroad\GumroadLicenseNotFoundException;
use App\Exceptions\Gumroad\GumroadUnavailableException;
use App\Services\GumroadApi;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

#[CoversClass(GumroadApi::class)]
final class GumroadApiTest extends TestCase
{
    private function aGumroadApiAnswering(int $status, array $body = []): GumroadApi
    {
        $reply = new GuzzleResponse($status, [], json_encode($body));

        return new GumroadApi(new Client(['handler' => HandlerStack::create(new MockHandler([$reply]))]));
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
}
