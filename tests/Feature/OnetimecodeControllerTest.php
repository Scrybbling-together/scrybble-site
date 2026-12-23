<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnetimecodeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_remarkable_connect_requires_authentication()
    {
        $this->postJson(route('remarkable.connect'))->assertUnauthorized();
    }
}
