<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SyncUserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_show_requires_authentication()
    {
        $this->getJson(route('user.show'))
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }
}
