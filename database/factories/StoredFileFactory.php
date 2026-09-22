<?php

namespace Database\Factories;

use App\Models\App;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoredFile>
 */
class StoredFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'app_id' => App::factory(),
            'record_id' => null,
            'original_name' => 'document.txt',
            'logical_path' => fake()->unique()->slug(2).'.txt',
            'storage_name' => fake()->uuid(),
            'mime_type' => 'text/plain',
            'size_bytes' => 7,
            'checksum' => hash('sha256', 'content'),
        ];
    }

    public function forApp(App $app): static
    {
        return $this->state(fn (array $attributes): array => [
            'owner_id' => $app->owner_id,
            'app_id' => $app->id,
        ]);
    }
}
