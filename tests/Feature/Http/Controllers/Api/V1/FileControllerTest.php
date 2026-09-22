<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\App;
use App\Models\Collection;
use App\Models\Record;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_upload_stores_private_content_and_returns_201(): void
    {
        Storage::fake('local');
        [$owner, $app] = $this->createApp();

        $response = $this->actingAs($owner)->post(
            '/api/v1/apps/'.$app->id.'/files',
            [
                'upload' => UploadedFile::fake()->createWithContent('manual.txt', 'content'),
                'logical_path' => 'docs//./manual.txt',
            ],
            ['Accept' => 'application/json'],
        );

        $response->assertCreated()
            ->assertJsonPath('owner_id', $owner->id)
            ->assertJsonPath('app_id', $app->id)
            ->assertJsonPath('original_name', 'manual.txt')
            ->assertJsonPath('logical_path', 'docs/manual.txt')
            ->assertJsonPath('size_bytes', 7)
            ->assertJsonPath('checksum', hash('sha256', 'content'));
        $storedFile = StoredFile::query()->sole();
        Storage::disk('local')->assertExists('datahort-files/'.$storedFile->storage_name);
    }

    public function test_returns_422_for_parent_path_and_stores_nothing(): void
    {
        Storage::fake('local');
        [$owner, $app] = $this->createApp();

        $this->actingAs($owner)->post(
            '/api/v1/apps/'.$app->id.'/files',
            [
                'upload' => UploadedFile::fake()->createWithContent('secret.txt', 'secret'),
                'logical_path' => '../secret.txt',
            ],
            ['Accept' => 'application/json'],
        )->assertUnprocessable();

        $this->assertDatabaseCount('files', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_returns_413_when_upload_exceeds_configured_limit(): void
    {
        Storage::fake('local');
        config()->set('datahort.max_upload_bytes', 3);
        [$owner, $app] = $this->createApp();

        $this->actingAs($owner)->post(
            '/api/v1/apps/'.$app->id.'/files',
            ['upload' => UploadedFile::fake()->createWithContent('large.txt', 'four')],
            ['Accept' => 'application/json'],
        )->assertStatus(413);

        $this->assertDatabaseCount('files', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_returns_409_for_duplicate_logical_path_and_removes_failed_content(): void
    {
        Storage::fake('local');
        [$owner, $app] = $this->createApp();
        $url = '/api/v1/apps/'.$app->id.'/files';
        $headers = ['Accept' => 'application/json'];
        $this->actingAs($owner)->post($url, [
            'upload' => UploadedFile::fake()->createWithContent('first.txt', 'first'),
            'logical_path' => 'docs/file.txt',
        ], $headers)->assertCreated();

        $this->actingAs($owner)->post($url, [
            'upload' => UploadedFile::fake()->createWithContent('second.txt', 'second'),
            'logical_path' => 'docs/file.txt',
        ], $headers)->assertConflict();

        $this->assertDatabaseCount('files', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_returns_422_when_record_belongs_to_another_owned_app(): void
    {
        Storage::fake('local');
        [$owner, $app] = $this->createApp();
        $otherApp = App::factory()->forOwner($owner)->create();
        $otherCollection = Collection::factory()->forApp($otherApp)->create();
        $otherRecord = Record::factory()->forCollection($otherCollection)->create();

        $this->actingAs($owner)->post(
            '/api/v1/apps/'.$app->id.'/files',
            [
                'upload' => UploadedFile::fake()->createWithContent('manual.txt', 'content'),
                'record_id' => $otherRecord->id,
            ],
            ['Accept' => 'application/json'],
        )->assertUnprocessable();

        $this->assertDatabaseCount('files', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_download_streams_owned_file_with_safe_headers(): void
    {
        Storage::fake('local');
        [$owner, $app] = $this->createApp();
        $this->actingAs($owner)->post(
            '/api/v1/apps/'.$app->id.'/files',
            ['upload' => UploadedFile::fake()->createWithContent('manual.txt', 'content')],
            ['Accept' => 'application/json'],
        )->assertCreated();
        $storedFile = StoredFile::query()->sole();

        $response = $this->actingAs($owner)
            ->get('/api/v1/files/'.$storedFile->id.'/content');

        $response->assertOk()
            ->assertDownload('manual.txt')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame('content', $response->streamedContent());
    }

    public function test_returns_404_for_another_owners_file(): void
    {
        Storage::fake('local');
        $owner = User::factory()->admin()->create();
        [, $foreignApp] = $this->createApp();
        $foreignFile = StoredFile::factory()->forApp($foreignApp)->create();
        Storage::disk('local')->put('datahort-files/'.$foreignFile->storage_name, 'content');

        $this->actingAs($owner)
            ->getJson('/api/v1/files/'.$foreignFile->id)
            ->assertNotFound();
        $this->actingAs($owner)
            ->get('/api/v1/files/'.$foreignFile->id.'/content', ['Accept' => 'application/json'])
            ->assertNotFound();
    }

    public function test_delete_soft_deletes_metadata_but_keeps_content_for_cleanup(): void
    {
        Storage::fake('local');
        [$owner, $app] = $this->createApp();
        $storedFile = StoredFile::factory()->forApp($app)->create();
        $path = 'datahort-files/'.$storedFile->storage_name;
        Storage::disk('local')->put($path, 'content');

        $this->actingAs($owner)
            ->deleteJson('/api/v1/files/'.$storedFile->id)
            ->assertNoContent();

        $this->assertSoftDeleted($storedFile);
        Storage::disk('local')->assertExists($path);
        $this->actingAs($owner)
            ->getJson('/api/v1/files/'.$storedFile->id)
            ->assertNotFound();
    }

    /** @return array{User, App} */
    private function createApp(): array
    {
        $owner = User::factory()->admin()->create();
        $app = App::factory()->forOwner($owner)->create();

        return [$owner, $app];
    }
}
