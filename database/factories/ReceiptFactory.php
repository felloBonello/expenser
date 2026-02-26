<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Receipt>
 */
class ReceiptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'image_path' => fake()->filePath(),
            'parsed_data' => [
                'vendor' => fake()->company(),
                'date' => fake()->date(),
                'total' => fake()->randomFloat(2, 10, 500),
            ],
        ];
    }
}
