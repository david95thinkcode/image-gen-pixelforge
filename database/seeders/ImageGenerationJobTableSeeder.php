<?php

namespace Database\Seeders;

use App\Models\ImageGenerationJob;
use App\Models\User;
use Illuminate\Database\Seeder;

class ImageGenerationJobTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $owner = User::factory()->create();

        ImageGenerationJob::factory(['user_id' => $owner->id])
            ->count(5)
            ->create(['gen_id' => null]);
    }
}
