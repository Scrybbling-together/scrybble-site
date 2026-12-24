<?php

namespace Tests\Feature;

use App\Models\Sync;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ReMarkableDocumentFeedbackShareControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_remarkable_document_feedback_share_requires_authentication()
    {
        $this->postJson(route('remarkable.document-feedback.share'), [])
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function test_remarkable_document_feedback_share_stores_the_feedback_for_the_user()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->completed()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.document-feedback.share'), [
                'sync_id' => $sync->id,
                'feedback' => 'The margins are cut off.',
                'developer_access_consent_granted' => true,
                'open_access_consent_granted' => false,
            ])
            ->assertStatus(Response::HTTP_CREATED);

        $this->assertDatabaseHas('remarkable_document_share', [
            'user_id' => $user->id,
            'sync_id' => $sync->id,
            'feedback' => 'The margins are cut off.',
            'developer_access_consent_granted' => true,
            'open_access_consent_granted' => false,
        ]);
    }

    public function test_remarkable_document_feedback_share_rejects_another_users_sync()
    {
        $other_users_sync = Sync::factory()->completed()->for(User::factory())->create();

        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('remarkable.document-feedback.share'), [
                'sync_id' => $other_users_sync->id,
                'developer_access_consent_granted' => true,
                'open_access_consent_granted' => false,
            ])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['sync_id']);

        $this->assertDatabaseCount('remarkable_document_share', 0);
    }

    public function test_remarkable_document_feedback_share_rejects_an_unknown_sync()
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->postJson(route('remarkable.document-feedback.share'), [
                'sync_id' => 999999,
                'developer_access_consent_granted' => true,
                'open_access_consent_granted' => false,
            ])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['sync_id']);
    }

    #[Group('security')]
    public function test_remarkable_document_feedback_share_ignores_a_spoofed_user_id()
    {
        $user = User::factory()->create();
        $other_user = User::factory()->create();
        $sync = Sync::factory()->completed()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.document-feedback.share'), [
                'sync_id' => $sync->id,
                'developer_access_consent_granted' => true,
                'open_access_consent_granted' => false,
                'user_id' => $other_user->id,
            ])
            ->assertStatus(Response::HTTP_CREATED);

        $this->assertDatabaseHas('remarkable_document_share', [
            'sync_id' => $sync->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_remarkable_document_feedback_share_stores_no_feedback_when_none_is_given()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->completed()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.document-feedback.share'), [
                'sync_id' => $sync->id,
                'developer_access_consent_granted' => true,
                'open_access_consent_granted' => false,
            ])
            ->assertStatus(Response::HTTP_CREATED);

        $this->assertDatabaseHas('remarkable_document_share', [
            'sync_id' => $sync->id,
            'feedback' => null,
        ]);
    }

    public function test_remarkable_document_feedback_share_accepts_a_failed_sync()
    {
        $user = User::factory()->create();
        $failed_sync = Sync::factory()->stuck()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.document-feedback.share'), [
                'sync_id' => $failed_sync->id,
                'developer_access_consent_granted' => true,
                'open_access_consent_granted' => false,
            ])
            ->assertStatus(Response::HTTP_CREATED);
    }

    public function test_remarkable_document_feedback_share_accepts_a_running_sync()
    {
        $user = User::factory()->create();
        $running_sync = Sync::factory()->running()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.document-feedback.share'), [
                'sync_id' => $running_sync->id,
                'developer_access_consent_granted' => true,
                'open_access_consent_granted' => false,
            ])
            ->assertStatus(Response::HTTP_CREATED);
    }

    public function test_remarkable_document_feedback_share_returns_the_complete_share()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->completed()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.document-feedback.share'), [
                'sync_id' => $sync->id,
                'developer_access_consent_granted' => true,
                'open_access_consent_granted' => false,
            ])
            ->assertStatus(Response::HTTP_CREATED)
            ->assertJsonPath('sync_id', $sync->id)
            ->assertJsonPath('feedback', null)
            ->assertJsonPath('developer_access_consent_granted', true)
            ->assertJsonPath('open_access_consent_granted', false)
            ->assertJsonStructure(['id', 'created_at']);
    }

    public function test_remarkable_document_feedback_share_returns_the_consent_flags_as_booleans()
    {
        $user = User::factory()->create();
        $sync = Sync::factory()->completed()->for($user)->create();

        $this->actingAs($user, 'api')
            ->postJson(route('remarkable.document-feedback.share'), [
                'sync_id' => $sync->id,
                'developer_access_consent_granted' => 1,
                'open_access_consent_granted' => 0,
            ])
            ->assertStatus(Response::HTTP_CREATED)
            ->assertJsonPath('developer_access_consent_granted', true)
            ->assertJsonPath('open_access_consent_granted', false);
    }
}
