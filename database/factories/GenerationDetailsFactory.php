<?php

namespace Database\Factories;

use App\Models\GenerationDetails;
use App\Models\ImageGenerationJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GenerationDetails>
 */
class GenerationDetailsFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_id' => ImageGenerationJob::factory(),
            'raw_data' => null,
            'input_text_tokens' => fake()->randomFloat(2, 0, 1000),
            'input_image_tokens' => fake()->randomFloat(2, 0, 1000),
            'output_tokens' => fake()->randomFloat(2, 0, 1000),
            'reasoning_tokens' => fake()->randomFloat(2, 0, 1000),
        ];
    }
}
