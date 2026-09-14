<?php

namespace Database\Factories;

use App\Models\CustomerNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerNote>
 */
class CustomerNoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item' => fake()->words(3, true),
            'brand' => fake()->randomElement(['Hoka', 'Crispi', 'Li-Ning', 'Columbia', 'Merrell']),
            'quantity' => fake()->optional()->randomElement(['1 par', '2 pares', 'talle 38', 'talle 41']),
            'contact' => fake()->optional()->name(),
            'note' => fake()->optional()->sentence(),
            'status' => CustomerNote::STATUS_PENDIENTE,
        ];
    }
}
