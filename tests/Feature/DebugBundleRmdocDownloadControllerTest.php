<?php

namespace Tests\Feature;

use App\Models\RemarkableDocumentShare;
use App\Models\Sync;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\UserStorageFixture;
use Tests\TestCase;

class DebugBundleRmdocDownloadControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Group('security')]
    public function test_debug_bundle_rmdoc_download_hides_a_sync_from_a_guest_without_a_share(): void
    {
        $sync = Sync::factory()->completed()->create();

        $this->getJson(route('debug-bundle.rmdoc.download', $sync->sync_id))
            ->assertStatus(Response::HTTP_NOT_FOUND);
    }

    #[Group('security')]
    public function test_debug_bundle_rmdoc_download_hides_a_sync_from_another_user_without_a_share(): void
    {
        $sync = Sync::factory()->completed()->create();

        $this->actingAs(User::factory()->create(), 'api')
            ->getJson(route('debug-bundle.rmdoc.download', $sync->sync_id))
            ->assertStatus(Response::HTTP_NOT_FOUND);
    }

    public function test_debug_bundle_rmdoc_download_redirects_the_owner_to_the_input_notebook(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()
            ->completed()
            ->withUserStorage(fn (UserStorageFixture $storage, Sync $sync) => $storage->withExtractedFiles($sync->sync_id))
            ->create(['user_id' => $owner->id]);

        $this->actingAs($owner, 'api')
            ->get(route('debug-bundle.rmdoc.download', $sync->sync_id))
            ->assertRedirectContains("input_documents/{$sync->sync_id}.rmn");

        Storage::disk('efs')->assertExists("user-{$owner->id}/input_documents/{$sync->sync_id}.rmn");
    }

    public function test_debug_bundle_rmdoc_download_redirects_an_admin_to_any_users_input_notebook(): void
    {
        $admin = User::factory()->admin()->create();
        $sync = Sync::factory()
            ->completed()
            ->withUserStorage(fn (UserStorageFixture $storage, Sync $sync) => $storage->withExtractedFiles($sync->sync_id))
            ->create();

        $this->actingAs($admin, 'api')
            ->get(route('debug-bundle.rmdoc.download', $sync->sync_id))
            ->assertRedirectContains("input_documents/{$sync->sync_id}.rmn");
    }

    public function test_debug_bundle_rmdoc_download_redirects_a_guest_when_the_share_grants_open_access(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()
            ->recycle($owner)
            ->completed()
            ->withUserStorage(fn (UserStorageFixture $storage, Sync $sync) => $storage->withExtractedFiles($sync->sync_id))
            ->has(RemarkableDocumentShare::factory()->openAccess(), 'shares')
            ->create();

        $this->get(route('debug-bundle.rmdoc.download', $sync->sync_id))
            ->assertRedirectContains("input_documents/{$sync->sync_id}.rmn");
    }

    public function test_debug_bundle_rmdoc_download_redirects_another_user_when_the_share_grants_open_access(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()
            ->recycle($owner)
            ->completed()
            ->withUserStorage(fn (UserStorageFixture $storage, Sync $sync) => $storage->withExtractedFiles($sync->sync_id))
            ->has(RemarkableDocumentShare::factory()->openAccess(), 'shares')
            ->create();

        $this->actingAs(User::factory()->create(), 'api')
            ->get(route('debug-bundle.rmdoc.download', $sync->sync_id))
            ->assertRedirectContains("input_documents/{$sync->sync_id}.rmn");
    }

    public function test_debug_bundle_rmdoc_download_returns_gone_when_the_input_files_are_gone(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()->completed()->create(['user_id' => $owner->id]);

        $this->actingAs($owner, 'api')
            ->getJson(route('debug-bundle.rmdoc.download', $sync->sync_id))
            ->assertStatus(Response::HTTP_GONE);
    }

    #[Group('security')]
    public function test_debug_bundle_rmdoc_download_hides_a_sync_from_another_user_when_the_share_grants_developer_access_only(): void
    {
        $owner = User::factory()->create();
        $sync = Sync::factory()
            ->recycle($owner)
            ->completed()
            ->has(RemarkableDocumentShare::factory()->developerAccess(), 'shares')
            ->create();

        $this->actingAs(User::factory()->create(), 'api')
            ->getJson(route('debug-bundle.rmdoc.download', $sync->sync_id))
            ->assertStatus(Response::HTTP_NOT_FOUND);
    }
}
