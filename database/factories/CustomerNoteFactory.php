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
            'brand' => fake()->randomElement(['Tigre', 'Pavco', '3M', 'Trans Electric', 'Corven']),
            'quantity' => fake()->optional()->randomElement(['1 un', '2 un', '3 rollos', 'pack x 10']),
            'contact' => fake()->optional()->name(),
            'note' => fake()->optional()->sentence(),
            'status' => CustomerNote::STATUS_PENDIENTE,
        ];
    }
}
