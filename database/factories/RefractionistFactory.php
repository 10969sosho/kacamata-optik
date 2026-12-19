<?php

namespace Database\Factories;

use App\Models\Refractionist;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Refractionist>
 */
class RefractionistFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->numerify('ESY-R-##-###'), 'name' => fake()->name(), 'store_id' => fn (): int => Store::query()->firstOrFail()->id, 'is_active' => true,
        ];
    }
}
