<?php

namespace Database\Factories;

use App\Models\ImageGenerationJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImageGenerationJob>
 */
class ImageGenerationJobFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gen_id' => null,
            'image_url' => fake()->imageUrl(),
            'status' => 'PENDING',
            'prompt' => fake()->sentence(),
            'quality' => fake()->randomElement(['low', 'medium', 'high']),
            'size' => fake()->randomElement(['1024x1024', '1536x1024', '1024x1536']),
            'is_active' => fake()->boolean(),
            'reference_images' => null,
            'metadata' => null,
        ];
    }
}
