<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\App;
use App\Models\Collection;
use App\Models\Record;
use App\Models\User;
use App\Visibility;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RecordControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_payload_creates_record_with_defaults(): void
    {
        [$owner, $app, $collection] = $this->createCollection();

        $response = $this->actingAs($owner)->postJson(
            '/api/v1/apps/'.$app->id.'/collections/'.$collection->slug.'/records',
            ['type' => 'task', 'slug' => 'buy-milk'],
        );

        $response->assertCreated()
            ->assertJsonPath('owner_id', $owner->id)
            ->assertJsonPath('collection_id', $collection->id)
            ->assertJsonPath('type', 'task')
            ->assertJsonPath('slug', 'buy-milk')
            ->assertJsonPath('attributes', [])
            ->assertJsonPath('visibility', 'private');
        $this->assertDatabaseHas('records', [
            'owner_id' => $owner->id,
            'collection_id' => $collection->id,
            'slug' => 'buy-milk',
            'deleted_at' => null,
        ]);
    }

    public function test_list_filters_records_and_returns_cursor_page(): void
    {
        [$owner, $app, $collection] = $this->createCollection();
        $newest = Record::factory()->forCollection($collection)->create([
            'type' => 'task',
            'slug' => 'newest',
            'updated_at' => '2026-09-22 12:00:00',
        ]);
        $middle = Record::factory()->forCollection($collection)->create([
            'type' => 'task',
            'slug' => 'middle',
            'updated_at' => '2026-09-22 11:00:00',
        ]);
        $oldest = Record::factory()->forCollection($collection)->create([
            'type' => 'task',
            'slug' => 'oldest',
            'updated_at' => '2026-09-22 10:00:00',
        ]);
        Record::factory()->forCollection($collection)->create([
            'type' => 'note',
            'slug' => 'filtered-out',
            'updated_at' => '2026-09-22 13:00:00',
        ]);

        $firstPage = $this->actingAs($owner)->getJson(
            '/api/v1/apps/'.$app->id.'/collections/'.$collection->slug.'/records?type=task&limit=2',
        );

        $firstPage->assertOk()
            ->assertJsonPath('items.0.id', $newest->id)
            ->assertJsonPath('items.1.id', $middle->id)
            ->assertJsonPath('next_cursor', $middle->id);

        $secondPage = $this->actingAs($owner)->getJson(
            '/api/v1/apps/'.$app->id.'/collections/'.$collection->slug
            .'/records?type=task&limit=2&cursor='.$middle->id,
        );

        $secondPage->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $oldest->id)
            ->assertJsonPath('next_cursor', null);
    }

    public function test_patch_replaces_attributes_and_can_clear_slug(): void
    {
        [$owner, , $collection] = $this->createCollection();
        $record = Record::factory()->forCollection($collection)->create([
            'slug' => 'task',
            'attributes' => ['title' => 'Task', 'completed' => false],
        ]);

        $response = $this->actingAs($owner)->patchJson('/api/v1/records/'.$record->id, [
            'slug' => null,
            'attributes' => ['completed' => true],
            'visibility' => Visibility::Shared->value,
        ]);

        $response->assertOk()
            ->assertJsonPath('slug', null)
            ->assertJsonPath('attributes', ['completed' => true])
            ->assertJsonPath('visibility', 'shared');
        $this->assertDatabaseHas('records', [
            'id' => $record->id,
            'slug' => null,
            'visibility' => 'shared',
        ]);
    }

    public function test_delete_soft_deletes_record_and_hides_it(): void
    {
        [$owner, , $collection] = $this->createCollection();
        $record = Record::factory()->forCollection($collection)->create();

        $this->actingAs($owner)
            ->deleteJson('/api/v1/records/'.$record->id)
            ->assertNoContent();

        $this->assertSoftDeleted($record);
        $this->actingAs($owner)
            ->getJson('/api/v1/records/'.$record->id)
            ->assertNotFound();
    }

    public function test_returns_404_for_another_owners_record(): void
    {
        $owner = User::factory()->admin()->create();
        [, , $foreignCollection] = $this->createCollection();
        $foreignRecord = Record::factory()->forCollection($foreignCollection)->create();

        $this->actingAs($owner)
            ->getJson('/api/v1/records/'.$foreignRecord->id)
            ->assertNotFound();
    }

    public function test_returns_409_for_duplicate_slug_in_collection(): void
    {
        [$owner, $app, $collection] = $this->createCollection();
        Record::factory()->forCollection($collection)->create(['slug' => 'same']);

        $this->actingAs($owner)->postJson(
            '/api/v1/apps/'.$app->id.'/collections/'.$collection->slug.'/records',
            ['type' => 'task', 'slug' => 'same'],
        )->assertConflict();
        $this->assertDatabaseCount('records', 1);
    }

    /**
     * @return array{User, App, Collection}
     */
    private function createCollection(): array
    {
        $owner = User::factory()->admin()->create();
        $app = App::factory()->forOwner($owner)->create();
        $collection = Collection::factory()->forApp($app)->create();

        return [$owner, $app, $collection];
    }
}
