<?php

use App\Models\ImageGenerationJob;
use App\Models\User;
use App\Services\PixelForGenerationResponse;
use App\Services\PixelForgeServiceContract;

it('refreshes stale pending jobs and creates their generation details', function () {
    $user = User::factory()->create();
    $staleSuccessJob = ImageGenerationJob::factory()->create([
        'gen_id' => 'generation_success',
        'status' => 'PENDING',
        'image_url' => null,
        'user_id' => $user->id,
    ]);
    $staleSuccessJob->forceFill(['created_at' => now()->subMinutes(6)])->save();

    $stalePendingJob = ImageGenerationJob::factory()->create([
        'gen_id' => 'generation_pending',
        'status' => 'PENDING',
        'user_id' => $user->id,
    ]);
    $stalePendingJob->forceFill(['created_at' => now()->subMinutes(7)])->save();

    $recentJob = ImageGenerationJob::factory()->create([
        'gen_id' => 'generation_recent',
        'status' => 'PENDING',
        'user_id' => $user->id,
    ]);

    $makeGeneration = function (
        string $id,
        string $status,
        ?string $imageUrl,
        ?array $usage,
    ): PixelForGenerationResponse {
        return new PixelForGenerationResponse(
            id: $id,
            object: 'generation',
            status: $status,
            prompt: 'A sunrise over the ocean',
            size: '1024x1024',
            quality: 'low',
            referenceImages: [],
            metadata: [],
            imageUrl: $imageUrl,
            imageUrlExpiresAt: null,
            usage: $usage,
            rates: [
                'input_text_tokens' => '5.00',
                'input_image_tokens' => '10.00',
                'output_tokens' => '40.00',
                'reasoning_tokens' => '12.50',
            ],
            error: null,
            createdAt: '2026-11-29T10:00:00Z',
            startedAt: '2026-11-29T10:00:01Z',
            completedAt: $status === 'succeeded' ? '2026-11-29T10:00:02Z' : null,
        );
    };

    $pixelForgeService = Mockery::mock(PixelForgeServiceContract::class);
    $pixelForgeService->shouldReceive('getGeneration')
        ->once()
        ->with('generation_success')
        ->andReturn($makeGeneration(
            'generation_success',
            'succeeded',
            'https://example.test/generated.png',
            [
                'input_text_tokens' => 12,
                'input_image_tokens' => 0,
                'output_tokens' => 280,
                'reasoning_tokens' => 362,
            ],
        ));
    $pixelForgeService->shouldReceive('getGeneration')
        ->once()
        ->with('generation_pending')
        ->andReturn($makeGeneration('generation_pending', 'processing', null, null));
    $this->app->instance(PixelForgeServiceContract::class, $pixelForgeService);

    $this->artisan('pixelforge:reconcile-stale-pending-generations')
        ->assertExitCode(0);

    $staleSuccessJob->refresh();
    $successDetails = $staleSuccessJob->generationDetails()->firstOrFail();
    expect($staleSuccessJob->status)->toBe('SUCCESS')
        ->and($staleSuccessJob->image_url)->toBe('https://example.test/generated.png')
        ->and($successDetails->raw_data['status'])->toBe('succeeded')
        ->and((float) $successDetails->input_text_tokens)->toBe(12.0)
        ->and((float) $successDetails->input_image_tokens)->toBe(0.0)
        ->and((float) $successDetails->output_tokens)->toBe(280.0)
        ->and((float) $successDetails->reasoning_tokens)->toBe(362.0);

    $stalePendingJob->refresh();
    expect($stalePendingJob->status)->toBe('PENDING')
        ->and($stalePendingJob->generationDetails()->firstOrFail()->raw_data['status'])
        ->toBe('processing');

    expect($recentJob->generationDetails()->exists())->toBeFalse();
});
