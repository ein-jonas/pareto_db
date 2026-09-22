<?php

namespace Tests\Feature;

use App\Models\App;
use App\Models\Collection;
use App\Models\Record;
use App\Models\User;
use App\Visibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/home')->assertRedirect(route('login'));
    }

    public function test_owner_can_see_dashboard_and_create_an_app(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->get('/home')
            ->assertOk()
            ->assertSee('Deine Apps')
            ->assertSee('Neue App');

        $response = $this->actingAs($owner)->post(route('admin.apps.store'), [
            'name' => 'Meine Notizen',
            'slug' => 'meine-notizen',
        ]);

        $app = $owner->apps()->sole();
        $response->assertRedirect(route('admin.apps.show', $app));
        $this->assertDatabaseHas('apps', [
            'owner_id' => $owner->id,
            'name' => 'Meine Notizen',
            'slug' => 'meine-notizen',
        ]);
    }

    public function test_app_names_are_escaped_in_dashboard(): void
    {
        $owner = User::factory()->create();
        App::factory()->forOwner($owner)->create(['name' => '<script>alert(1)</script>']);

        $this->actingAs($owner)
            ->get('/home')
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_owner_can_create_a_collection_with_json_attributes(): void
    {
        $owner = User::factory()->create();
        $app = App::factory()->forOwner($owner)->create();

        $response = $this->actingAs($owner)->post(route('admin.collections.store', $app), [
            'slug' => 'articles',
            'type' => 'content',
            'attributes_json' => '{"label":"Artikel"}',
        ]);

        $collection = $app->collections()->sole();
        $response->assertRedirect(route('admin.collections.show', [$app, $collection]));
        $this->assertSame(['label' => 'Artikel'], $collection->attributes);
    }

    public function test_invalid_json_is_rejected(): void
    {
        $owner = User::factory()->create();
        $app = App::factory()->forOwner($owner)->create();

        $this->actingAs($owner)
            ->from(route('admin.apps.show', $app))
            ->post(route('admin.collections.store', $app), [
                'slug' => 'articles',
                'type' => 'content',
                'attributes_json' => '{broken}',
            ])
            ->assertRedirect(route('admin.apps.show', $app))
            ->assertSessionHasErrors('attributes_json');

        $this->assertDatabaseCount('collections', 0);
    }

    public function test_owner_can_upload_and_delete_a_file(): void
    {
        Storage::fake('local');
        config()->set('datahort.file_disk', 'local');
        $owner = User::factory()->create();
        $app = App::factory()->forOwner($owner)->create();

        $this->actingAs($owner)->post(route('admin.files.store', $app), [
            'upload' => UploadedFile::fake()->createWithContent('note.txt', 'hello'),
            'logical_path' => 'notes/note.txt',
        ])->assertSessionHas('status');

        $file = $app->files()->sole();
        Storage::disk('local')->assertExists(config('datahort.file_directory').'/'.$file->storage_name);

        $this->actingAs($owner)
            ->get(route('admin.apps.show', $app))
            ->assertOk()
            ->assertDontSee('notes/note.txt')
            ->assertDontSee('Hochladen');

        $this->actingAs($owner)
            ->delete(route('admin.files.destroy', $file))
            ->assertSessionHas('status');

        $this->assertSoftDeleted($file);
    }

    public function test_owner_can_create_update_and_delete_a_record(): void
    {
        $owner = User::factory()->create();
        $app = App::factory()->forOwner($owner)->create();
        $collection = Collection::factory()->forApp($app)->create();

        $this->actingAs($owner)->post(route('admin.records.store', [$app, $collection]), [
            'type' => 'note',
            'slug' => 'first-note',
            'visibility' => Visibility::Private->value,
            'attributes_json' => '{"title":"Erster Eintrag"}',
        ])->assertRedirect(route('admin.collections.show', [$app, $collection]));

        $record = $collection->records()->sole();
        $this->assertSame(['title' => 'Erster Eintrag'], $record->attributes);

        $this->actingAs($owner)->patch(route('admin.records.update', $record), [
            'type' => 'note',
            'slug' => 'updated-note',
            'visibility' => Visibility::Shared->value,
            'attributes_json' => '{"title":"Geändert"}',
        ])->assertSessionHas('status');

        $record->refresh();
        $this->assertSame('updated-note', $record->slug);
        $this->assertSame(Visibility::Shared, $record->visibility);
        $this->assertSame(['title' => 'Geändert'], $record->attributes);

        $this->actingAs($owner)
            ->delete(route('admin.records.destroy', $record))
            ->assertSessionHas('status');

        $this->assertSoftDeleted($record);
    }

    public function test_owner_cannot_access_another_users_content(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherApp = App::factory()->forOwner($otherUser)->create();
        $otherCollection = Collection::factory()->forApp($otherApp)->create();
        $otherRecord = Record::factory()->forCollection($otherCollection)->create();

        $this->actingAs($owner)
            ->get(route('admin.apps.show', $otherApp))
            ->assertNotFound();
        $this->actingAs($owner)
            ->get(route('admin.collections.show', [$otherApp, $otherCollection]))
            ->assertNotFound();
        $this->actingAs($owner)
            ->patch(route('admin.records.update', $otherRecord), [
                'type' => 'changed',
                'visibility' => Visibility::Private->value,
                'attributes_json' => '{}',
            ])
            ->assertNotFound();
    }
}
