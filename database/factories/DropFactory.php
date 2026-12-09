<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Drop;
use App\Models\Skin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Drop>
 */
class DropFactory extends Factory
{
    protected $model = Drop::class;

    public function definition(): array
    {
        return [
            'skin_id' => Skin::factory(),
            'name' => fake()->unique()->words(2, true),
            'edition_size' => fake()->numberBetween(10, 500),
            'price' => fake()->randomFloat(2, 500, 10000),
            'production_started_at' => null,
            'production_completed_at' => null,
            'sale_started_at' => null,
            'sale_ended_at' => null,
        ];
    }
}
