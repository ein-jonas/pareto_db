<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\App;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AppControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_401_when_no_session_is_present(): void
    {
        $this->getJson('/api/v1/apps')->assertUnauthorized();
    }

    public function test_valid_payload_creates_app_and_returns_201(): void
    {
        $owner = User::factory()->admin()->create();

        $response = $this->actingAs($owner)->postJson('/api/v1/apps', [
            'slug' => 'todo',
            'name' => 'My Todo App',
        ]);

        $response->assertCreated()
            ->assertJsonPath('owner_id', $owner->id)
            ->assertJsonPath('slug', 'todo')
            ->assertJsonPath('name', 'My Todo App')
            ->assertJsonStructure(['id', 'owner_id', 'slug', 'name', 'created_at', 'updated_at']);
        $this->assertDatabaseHas('apps', [
            'owner_id' => $owner->id,
            'slug' => 'todo',
            'name' => 'My Todo App',
        ]);
    }

    public function test_lists_only_owner_apps_in_slug_order_and_hides_other_tenants(): void
    {
        $owner = User::factory()->admin()->create();
        $otherOwner = User::factory()->create();
        $lastApp = App::factory()->forOwner($owner)->create(['slug' => 'zebra']);
        $firstApp = App::factory()->forOwner($owner)->create(['slug' => 'alpha']);
        $foreignApp = App::factory()->forOwner($otherOwner)->create(['slug' => 'foreign']);

        $response = $this->actingAs($owner)->getJson('/api/v1/apps');

        $response->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $firstApp->id)
            ->assertJsonPath('1.id', $lastApp->id);
        $this->actingAs($owner)
            ->getJson('/api/v1/apps/'.$foreignApp->id)
            ->assertNotFound();
    }

    public function test_patch_updates_name_and_delete_removes_owned_app(): void
    {
        $owner = User::factory()->admin()->create();
        $app = App::factory()->forOwner($owner)->create([
            'slug' => 'notes',
            'name' => 'Notes',
        ]);

        $this->actingAs($owner)
            ->patchJson('/api/v1/apps/'.$app->id, ['name' => 'Private Notes'])
            ->assertOk()
            ->assertJsonPath('name', 'Private Notes');
        $this->assertDatabaseHas('apps', ['id' => $app->id, 'name' => 'Private Notes']);

        $this->actingAs($owner)
            ->deleteJson('/api/v1/apps/'.$app->id)
            ->assertNoContent();
        $this->assertDatabaseMissing('apps', ['id' => $app->id]);
    }

    public function test_returns_409_for_duplicate_owner_slug(): void
    {
        $owner = User::factory()->admin()->create();
        App::factory()->forOwner($owner)->create(['slug' => 'todo']);

        $this->actingAs($owner)->postJson('/api/v1/apps', [
            'slug' => 'todo',
            'name' => 'Another Todo',
        ])->assertConflict();
        $this->assertDatabaseCount('apps', 1);
    }

    public function test_returns_422_for_invalid_slug(): void
    {
        $owner = User::factory()->admin()->create();

        $this->actingAs($owner)->postJson('/api/v1/apps', [
            'slug' => 'Not Valid',
            'name' => 'Invalid',
        ])->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->assertDatabaseCount('apps', 0);
    }
}
