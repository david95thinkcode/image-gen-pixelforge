<?php

use App\Models\ImageGenerationJob;
use App\Models\User;
use App\Services\PixelForGenerationResponse;
use App\Services\PixelForgeServiceContract;

it('backfills missing token counts from raw generation data without replacing existing counts', function () {
    $user = User::factory()->create();
    $job = ImageGenerationJob::factory()->create([
        'gen_id' => 'generation_raw',
        'status' => 'SUCCESS',
        'user_id' => $user->id,
    ]);
    $details = $job->generationDetails()->create([
        'raw_data' => [
            'usage' => [
                'input_text_tokens' => 12,
                'input_image_tokens' => 0,
                'output_tokens' => 280,
                'reasoning_tokens' => 362,
            ],
        ],
        'input_text_tokens' => 15,
        'input_image_tokens' => null,
        'output_tokens' => null,
        'reasoning_tokens' => null,
    ]);

    $pixelForgeService = Mockery::mock(PixelForgeServiceContract::class);
    $pixelForgeService->shouldNotReceive('getGeneration');
    $this->app->instance(PixelForgeServiceContract::class, $pixelForgeService);

    $this->artisan('pixelforge:backfill-missing-generation-token-usage')
        ->assertExitCode(0);

    $details->refresh();
    expect((float) $details->input_text_tokens)->toBe(15.0)
        ->and((float) $details->input_image_tokens)->toBe(0.0)
        ->and((float) $details->output_tokens)->toBe(280.0)
        ->and((float) $details->reasoning_tokens)->toBe(362.0);
});

it('retrieves generation data from PixelForge when stored raw data is missing', function () {
    $user = User::factory()->create();
    $job = ImageGenerationJob::factory()->create([
        'gen_id' => 'generation_api',
        'status' => 'SUCCESS',
        'user_id' => $user->id,
    ]);
    $details = $job->generationDetails()->create([
        'raw_data' => null,
        'input_text_tokens' => null,
        'input_image_tokens' => null,
        'output_tokens' => null,
        'reasoning_tokens' => null,
    ]);

    $generation = new PixelForGenerationResponse(
        id: 'generation_api',
        object: 'generation',
        status: 'succeeded',
        prompt: 'A sunrise over the ocean',
        size: '1024x1024',
        quality: 'low',
        referenceImages: [],
        metadata: ['job_id' => $job->id],
        imageUrl: 'https://example.test/generated.png',
        imageUrlExpiresAt: null,
        usage: [
            'input_text_tokens' => 20,
            'input_image_tokens' => 1,
            'output_tokens' => 300,
            'reasoning_tokens' => 400,
        ],
        rates: [
            'input_text_tokens' => '5.00',
            'input_image_tokens' => '10.00',
            'output_tokens' => '40.00',
            'reasoning_tokens' => '12.50',
        ],
        error: null,
        createdAt: '2026-11-29T10:00:00Z',
        startedAt: '2026-11-29T10:00:01Z',
        completedAt: '2026-11-29T10:00:02Z',
    );

    $pixelForgeService = Mockery::mock(PixelForgeServiceContract::class);
    $pixelForgeService->shouldReceive('getGeneration')
        ->once()
        ->with('generation_api')
        ->andReturn($generation);
    $this->app->instance(PixelForgeServiceContract::class, $pixelForgeService);

    $this->artisan('pixelforge:backfill-missing-generation-token-usage')
        ->assertExitCode(0);

    $details->refresh();
    expect($details->raw_data)->toBe($generation->toArray())
        ->and((float) $details->input_text_tokens)->toBe(20.0)
        ->and((float) $details->input_image_tokens)->toBe(1.0)
        ->and((float) $details->output_tokens)->toBe(300.0)
        ->and((float) $details->reasoning_tokens)->toBe(400.0);
});
