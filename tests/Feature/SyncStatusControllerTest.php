<?php

namespace Tests\Feature;

use App\Models\Sync;
use App\Models\SyncLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\UserStorageFixture;
use Tests\TestCase;

class SyncStatusControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_status_requires_authentication()
    {
        $this->postJson(route('sync.status'))->assertUnauthorized();
    }

    public function test_sync_status_of_a_running_sync()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('sync.status'), ['sync_id' => $sync->id])
            ->assertOk()
            ->assertJsonPath('id', $sync->id)
            ->assertJsonPath('filename', $sync->filename)
            ->assertJsonPath('completed', false)
            ->assertJsonPath('error', false);
    }

    public function test_sync_status_of_a_completed_sync_has_a_download_url()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->downloadable()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('sync.status'), ['sync_id' => $sync->id])
            ->assertOk()
            ->assertJsonPath('id', $sync->id)
            ->assertJsonPath('completed', true)
            ->assertJsonPath('error', false)
            ->assertJsonStructure(['download_url']);
    }

    public function test_sync_status_download_url_serves_the_processed_zip()
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()
            ->recycle($owner)
            ->completed()
            ->withUserStorage(fn (UserStorageFixture $storage, Sync $sync) => $storage->withProcessedZip($sync->sync_id, 'processed zip'))
            ->create();

        $downloadUrl = $this->actingAs($owner, 'api')
            ->postJson(route('sync.status'), ['sync_id' => $sync->id])
            ->json('download_url');

        $this->actingAs($owner, 'api')
            ->get($downloadUrl)
            ->assertDownload("{$sync->sync_id}.zip");
    }

    public function test_sync_status_of_a_sync_with_an_error_log_reports_an_error()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->for($user)->create();
        SyncLog::factory()->error()->create(['sync_id' => $sync->id]);

        $this->actingAs($user, 'api')
            ->postJson(route('sync.status'), ['sync_id' => $sync->id])
            ->assertOk()
            ->assertJsonPath(path: 'error', expect: true);
    }

    public function test_sync_status_of_a_stuck_sync_reports_an_error()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->for($user)->create([
            'created_at' => now()->subMinutes(Sync::STUCK_AFTER_MINUTES + 1),
        ]);

        $this->actingAs($user, 'api')
            ->postJson(route('sync.status'), ['sync_id' => $sync->id])
            ->assertOk()
            ->assertJsonPath(path: 'error', expect: true);
    }

    public function test_sync_status_of_a_completed_sync_whose_file_is_gone_returns_gone()
    {
        $user = User::factory()->create();
        // completed() but not downloadable()
        $sync = Sync::factory()->completed()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('sync.status'), ['sync_id' => $sync->id])
            ->assertStatus(Response::HTTP_GONE);
    }
}
