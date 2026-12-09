<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Drop;
use App\Models\Toy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Toy>
 */
class ToyFactory extends Factory
{
    protected $model = Toy::class;

    public function definition(): array
    {
        return [
            'drop_id' => Drop::factory(),
            'user_id' => null,
            'code' => strtoupper(fake()->unique()->regexify('[A-Z]{2}-[0-9]{3}')),
            'secret_hash' => Hash::make('test-secret-key'),
            'number' => fake()->numberBetween(1, 999),
            'status' => 'produced',
            'claimed_at' => null,
        ];
    }

    /**
     * Устанавливает секретный ключ, известный тесту.
     */
    public function withSecretKey(string $secretKey): static
    {
        return $this->state(fn (): array => [
            'secret_hash' => Hash::make($secretKey),
        ]);
    }
}
