<?php

namespace Database\Factories;

use App\Models\Collection;
use App\Models\Record;
use App\Models\User;
use App\Visibility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Record>
 */
class RecordFactory extends Factory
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
            'collection_id' => Collection::factory(),
            'type' => 'item',
            'slug' => fake()->unique()->slug(2),
            'attributes' => [],
            'visibility' => Visibility::Private,
        ];
    }

    public function forCollection(Collection $collection): static
    {
        return $this->state(fn (array $attributes): array => [
            'owner_id' => $collection->app()->valueOrFail('owner_id'),
            'collection_id' => $collection->id,
        ]);
    }
}
