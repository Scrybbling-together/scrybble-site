<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnectedGumroadLicenseControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_gumroad_license_requires_authentication()
    {
        $this->postJson(route('gumroad.license'), ['license' => 'abc'])->assertUnauthorized();
    }
}
