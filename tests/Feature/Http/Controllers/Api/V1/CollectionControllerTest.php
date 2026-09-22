<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\App;
use App\Models\Collection;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CollectionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_payload_creates_collection_with_default_attributes(): void
    {
        $owner = User::factory()->admin()->create();
        $app = App::factory()->forOwner($owner)->create();

        $response = $this->actingAs($owner)->postJson(
            '/api/v1/apps/'.$app->id.'/collections',
            ['slug' => 'tasks', 'type' => 'task-list'],
        );

        $response->assertCreated()
            ->assertJsonPath('app_id', $app->id)
            ->assertJsonPath('slug', 'tasks')
            ->assertJsonPath('type', 'task-list')
            ->assertJsonPath('attributes', []);
        $this->assertDatabaseHas('collections', [
            'app_id' => $app->id,
            'slug' => 'tasks',
            'type' => 'task-list',
        ]);
    }

    public function test_lists_filtered_collections_in_slug_order(): void
    {
        $owner = User::factory()->admin()->create();
        $app = App::factory()->forOwner($owner)->create();
        Collection::factory()->forApp($app)->create(['slug' => 'zeta', 'type' => 'board']);
        Collection::factory()->forApp($app)->create(['slug' => 'alpha', 'type' => 'board']);
        Collection::factory()->forApp($app)->create(['slug' => 'settings', 'type' => 'config']);

        $response = $this->actingAs($owner)
            ->getJson('/api/v1/apps/'.$app->id.'/collections?type=board');

        $response->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.slug', 'alpha')
            ->assertJsonPath('1.slug', 'zeta');
    }

    public function test_returns_404_for_another_owners_app_and_collection(): void
    {
        $owner = User::factory()->admin()->create();
        $otherOwner = User::factory()->create();
        $foreignApp = App::factory()->forOwner($otherOwner)->create();
        $foreignCollection = Collection::factory()->forApp($foreignApp)->create();

        $this->actingAs($owner)
            ->getJson('/api/v1/apps/'.$foreignApp->id.'/collections')
            ->assertNotFound();
        $this->actingAs($owner)
            ->getJson('/api/v1/apps/'.$foreignApp->id.'/collections/'.$foreignCollection->slug)
            ->assertNotFound();
    }

    public function test_patch_replaces_attributes_and_delete_removes_collection(): void
    {
        $owner = User::factory()->admin()->create();
        $app = App::factory()->forOwner($owner)->create();
        $collection = Collection::factory()->forApp($app)->create([
            'slug' => 'tasks',
            'attributes' => ['title' => 'Tasks', 'color' => 'blue'],
        ]);

        $this->actingAs($owner)->patchJson(
            '/api/v1/apps/'.$app->id.'/collections/'.$collection->slug,
            ['slug' => 'roadmap', 'attributes' => ['title' => 'Roadmap']],
        )->assertOk()
            ->assertJsonPath('slug', 'roadmap')
            ->assertJsonPath('attributes', ['title' => 'Roadmap']);
        $this->assertDatabaseHas('collections', ['id' => $collection->id, 'slug' => 'roadmap']);

        $this->actingAs($owner)
            ->deleteJson('/api/v1/apps/'.$app->id.'/collections/roadmap')
            ->assertNoContent();
        $this->assertDatabaseMissing('collections', ['id' => $collection->id]);
    }

    public function test_returns_409_for_duplicate_slug_in_one_app(): void
    {
        $owner = User::factory()->admin()->create();
        $app = App::factory()->forOwner($owner)->create();
        Collection::factory()->forApp($app)->create(['slug' => 'tasks']);

        $this->actingAs($owner)->postJson('/api/v1/apps/'.$app->id.'/collections', [
            'slug' => 'tasks',
            'type' => 'task-list',
        ])->assertConflict();
        $this->assertDatabaseCount('collections', 1);
    }
}
