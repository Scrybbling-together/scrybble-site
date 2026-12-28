<?php

namespace Tests\Feature;

use App\Models\Sync;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\UserStorageFixture;
use Tests\TestCase;

class SyncDownloadControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_download_returns_the_processed_zip_to_the_owner(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()
            ->recycle($owner)
            ->completed()
            ->withUserStorage(fn (UserStorageFixture $storage, Sync $sync) => $storage->withProcessedZip($sync->sync_id, 'processed zip'))
            ->create();

        $response = $this->actingAs($owner, 'api')
            ->get(route('sync.download', $sync->sync_id))
            ->assertOk()
            ->assertDownload("{$sync->sync_id}.zip");

        $this->assertSame('processed zip', $response->streamedContent());
    }

    #[Group('security')]
    public function test_sync_download_hides_the_zip_from_another_user(): void
    {
        $sync = Sync::factory()
            ->completed()
            ->withUserStorage(fn (UserStorageFixture $storage, Sync $sync) => $storage->withProcessedZip($sync->sync_id, 'processed zip'))
            ->create();

        $this->actingAs(User::factory()->create(), 'api')
            ->getJson(route('sync.download', $sync->sync_id))
            ->assertStatus(Response::HTTP_NOT_FOUND);
    }

    public function test_sync_download_returns_gone_when_the_zip_was_deleted(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()->recycle($owner)->completed()->create();

        $this->actingAs($owner, 'api')
            ->getJson(route('sync.download', $sync->sync_id))
            ->assertStatus(Response::HTTP_GONE);
    }

    public function test_sync_download_requires_authentication(): void
    {
        $sync = Sync::factory()->completed()->create();

        $this->getJson(route('sync.download', $sync->sync_id))
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }
}
