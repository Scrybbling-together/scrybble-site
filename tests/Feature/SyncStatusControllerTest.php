<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncStatusControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_status_requires_authentication()
    {
        $this->postJson(route('sync.status'))->assertUnauthorized();
    }
}
