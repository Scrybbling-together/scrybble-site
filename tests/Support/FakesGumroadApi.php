<?php

namespace Tests\Support;

use App\Services\GumroadApi;
use GuzzleHttp\Psr7\Response;
use Throwable;

trait FakesGumroadApi
{
    private function gumroadApiRepliesWith(array|string|Throwable $reply): void
    {
        $api = $this->createMock(GumroadApi::class);
        $stub = $api->method('verifyLicense');
        $reply instanceof Throwable
            ? $stub->willThrowException($reply)
            : $stub->willReturn(new Response(200, [], is_array($reply) ? json_encode($reply) : $reply));
        $this->app->instance(GumroadApi::class, $api);
    }
}
