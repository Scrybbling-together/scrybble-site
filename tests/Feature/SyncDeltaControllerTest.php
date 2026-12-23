<?php

namespace Tests\Feature;

use App\Models\Sync;
use App\Models\User;
use App\Services\DownloadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\GoneHttpException;
use Tests\TestCase;

class SyncDeltaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_delta_requires_authentication()
    {
        $this->getJson(route('sync.delta'))->assertUnauthorized();
    }

    public function test_sync_delta_excludes_files_missing_from_filesystem()
    {
        $user = User::factory()->create();

        $existingSync = Sync::factory()->completed()->create([
            'user_id' => $user->id,
            'filename' => '/test/existing_file.pdf',
            'sync_id' => 'existing-sync-123',
        ]);

        Sync::factory()->completed()->create([
            'user_id' => $user->id,
            'filename' => '/test/missing_file.pdf',
            'sync_id' => 'missing-sync-456',
        ]);

        $downloadService = $this->createMock(DownloadService::class);
        $downloadService->expects($this->exactly(2))
            ->method('prepareProcessedRemarksZipUrl')
            ->willReturnCallback(function ($user_id, $sync_id) {
                if ($sync_id === 'existing-sync-123') {
                    return 'https://example.com/existing-file-url';
                } else {
                    throw new GoneHttpException("File with sync id {$sync_id} has been deleted");
                }
            });

        $this->app->instance(DownloadService::class, $downloadService);

        $this->actingAs($user, 'api');

        $response = $this->getJson(route('sync.delta'));
        $response->assertStatus(200);
        $responseData = $response->json();

        $this->assertCount(1, $responseData);
        $this->assertEquals($existingSync->id, $responseData[0]['id']);
        $this->assertEquals('/test/existing_file.pdf', $responseData[0]['filename']);
        $this->assertArrayHasKey('download_url', $responseData[0]);

        $filenames = collect($responseData)->pluck('filename')->toArray();
        $this->assertNotContains('/test/missing_file.pdf', $filenames);
    }

    public function test_sync_delta_only_returns_the_users_own_syncs()
    {
        [$user, $otherUser] = User::factory()->createMany(2);

        $ownSync = Sync::factory()->completed()->for($user)->create(['sync_id' => 'own-sync']);
        $otherSync = Sync::factory()->completed()->for($otherUser)->create(['sync_id' => 'other-sync']);

        $downloadService = $this->createMock(DownloadService::class);
        $downloadService->expects($this->once())
            ->method('prepareProcessedRemarksZipUrl')
            ->with($user->id, 'own-sync')
            ->willReturn('https://example.com/own-file-url');
        $this->app->instance(DownloadService::class, $downloadService);

        $this->actingAs($user, 'api')
            ->getJson(route('sync.delta'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $ownSync->id)
            ->assertJsonMissing(['id' => $otherSync->id]);
    }

    public function test_sync_delta_only_returns_completed_syncs()
    {
        $user = User::factory()->create();

        $completedSync = Sync::factory()->completed()->for($user)->create(['sync_id' => 'completed-sync']);
        $runningSync = Sync::factory()->for($user)->create(['sync_id' => 'running-sync']);

        $downloadService = $this->createMock(DownloadService::class);
        $downloadService->expects($this->once())
            ->method('prepareProcessedRemarksZipUrl')
            ->with($user->id, 'completed-sync')
            ->willReturn('https://example.com/completed-file-url');
        $this->app->instance(DownloadService::class, $downloadService);

        $this->actingAs($user, 'api')
            ->getJson(route('sync.delta'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $completedSync->id)
            ->assertJsonMissing(['id' => $runningSync->id]);
    }
}
