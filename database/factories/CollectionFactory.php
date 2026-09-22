<?php

namespace Database\Factories;

use App\Models\App;
use App\Models\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Collection>
 */
class CollectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'app_id' => App::factory(),
            'slug' => fake()->unique()->slug(2),
            'type' => 'default',
            'attributes' => [],
        ];
    }

    public function forApp(App $app): static
    {
        return $this->state(fn (array $attributes): array => [
            'app_id' => $app->id,
        ]);
    }
}
