<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Skin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Skin>
 */
class SkinFactory extends Factory
{
    protected $model = Skin::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'slug' => fake()->unique()->slug(),
            'description' => fake()->sentence(),
            'model_path' => '/models/test.glb',
            'primary_color' => '#AA141E',
            'secondary_color' => '#050505',
            'accent_color' => '#FFFFFF',
            'preview_image' => null,
            'is_active' => true,
        ];
    }
}
