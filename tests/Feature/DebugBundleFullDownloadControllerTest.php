<?php

namespace Tests\Feature;

use App\Models\RemarkableDocumentShare;
use App\Models\Sync;
use App\Models\SyncLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\UserStorageFixture;
use Tests\TestCase;
use ZipArchive;

class DebugBundleFullDownloadControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Group('security')]
    public function test_debug_bundle_full_download_hides_the_bundle_from_a_guest_when_the_share_grants_open_access(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()
            ->recycle($owner)
            ->completed()
            ->has(RemarkableDocumentShare::factory()->openAccess(), 'shares')
            ->create();

        $this->getJson(route('debug-bundle.full.download', $sync->sync_id))
            ->assertStatus(Response::HTTP_NOT_FOUND);
    }

    public function test_debug_bundle_full_download_returns_the_bundle_to_an_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $sync = Sync::factory()->completed()->create();

        $this->actingAs($admin, 'api')
            ->get(route('debug-bundle.full.download', $sync->sync_id))
            ->assertOk()
            ->assertHeader('content-type', 'application/zip');
    }

    public function test_debug_bundle_full_download_contains_the_sync_as_json(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()->recycle($owner)->completed()->create(['filename' => '/Work/Plan']);

        $response = $this->actingAs($owner, 'api')
            ->get(route('debug-bundle.full.download', $sync->sync_id))
            ->assertOk();

        $this->assertSame(
            $sync->fresh()->toArray(),
            json_decode($this->bundleEntries($response)['sync.json'], true),
        );
    }

    public function test_debug_bundle_full_download_contains_the_logs_as_json(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()
            ->recycle($owner)
            ->completed()
            ->has(
                SyncLog::factory()->count(2)->sequence(
                    ['message' => 'Started processing'],
                    ['message' => 'Processing complete'],
                ),
                'logs',
            )
            ->create();

        $response = $this->actingAs($owner, 'api')
            ->get(route('debug-bundle.full.download', $sync->sync_id))
            ->assertOk();

        $this->assertSame(
            $sync->logs()->get()->toArray(),
            json_decode($this->bundleEntries($response)['logs.json'], true),
        );
    }

    public function test_debug_bundle_full_download_contains_every_file_of_the_sync(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()
            ->recycle($owner)
            ->completed()
            ->withUserStorage(fn (UserStorageFixture $storage, Sync $sync) => $storage
                ->withExtractedFiles($sync->sync_id, ['page1.rm' => 'rm 1', 'page2.rm' => 'rm 2'])
                ->withOutputFiles($sync->sync_id, ['output.md' => '# Output'])
                ->withProcessedZip($sync->sync_id, 'processed')
                ->withInputNotebook($sync->sync_id, 'notebook'))
            ->create();

        $response = $this->actingAs($owner, 'api')
            ->get(route('debug-bundle.full.download', $sync->sync_id))
            ->assertOk();

        $this->assertSame([
            'extractedFiles/page1.rm' => 'rm 1',
            'extractedFiles/page2.rm' => 'rm 2',
            'input.rmn' => 'notebook',
            'out/output.md' => '# Output',
            'processed.zip' => 'processed',
        ], Arr::except($this->bundleEntries($response), ['sync.json', 'logs.json']));
    }

    public function test_debug_bundle_full_download_leaves_out_the_files_that_are_gone(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()
            ->recycle($owner)
            ->completed()
            ->withUserStorage(fn (UserStorageFixture $storage, Sync $sync) => $storage
                ->withExtractedFiles($sync->sync_id, ['page1.rm' => 'rm 1']))
            ->create();

        $response = $this->actingAs($owner, 'api')
            ->get(route('debug-bundle.full.download', $sync->sync_id))
            ->assertOk();

        $this->assertSame(
            ['extractedFiles/page1.rm' => 'rm 1'],
            Arr::except($this->bundleEntries($response), ['sync.json', 'logs.json']),
        );
    }

    /**
     * @return array<string, string> name => contents, sorted by name
     */
    private function bundleEntries(TestResponse $response): array
    {
        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());

        $entries = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if (! str_ends_with($name, '/')) {
                $entries[$name] = $zip->getFromIndex($index);
            }
        }
        $zip->close();
        ksort($entries);

        return $entries;
    }
}
