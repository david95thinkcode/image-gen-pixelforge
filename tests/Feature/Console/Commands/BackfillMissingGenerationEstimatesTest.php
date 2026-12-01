<?php

use App\Models\ImageGenerationJob;
use App\Models\User;
use App\Services\GenerationRepository;
use App\Services\PixelForgeRequest;

it('backfills missing estimates without replacing saved values', function () {
    $user = User::factory()->create();
    $estimate = [
        'input_text_tokens' => ['tokens_count' => 3, 'cost' => 0.000015],
        'input_image_tokens' => ['tokens_count' => 0, 'cost' => 0],
        'output_tokens' => ['tokens_count' => 280, 'cost' => 0.0112],
        'reasoning_tokens' => ['tokens_count' => 42, 'cost' => 0.000525],
        'total_cost_before_markup' => 0.01174,
        'total_cost' => 0.014675,
    ];
    $missingBoth = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'prompt' => 'A snowy mountain',
        'estimated_cost' => null,
        'estimated_usage' => null,
    ]);
    $missingUsage = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'estimated_cost' => 0.025,
        'estimated_usage' => null,
    ]);
    $missingCost = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'estimated_cost' => null,
        'estimated_usage' => ['total_cost' => 0.035],
    ]);
    $complete = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'estimated_cost' => 0.045,
        'estimated_usage' => ['total_cost' => 0.045],
    ]);

    $repository = Mockery::mock(GenerationRepository::class);
    $repository->shouldReceive('getEstimateCost')
        ->twice()
        ->withArgs(fn (PixelForgeRequest $request): bool => $request->prompt !== '')
        ->andReturn($estimate);
    $this->instance(GenerationRepository::class, $repository);

    $this->artisan('pixelforge:backfill-missing-generation-estimates')
        ->expectsOutput('Backfilled estimates for 3 job(s); skipped 0 job(s) already completed.')
        ->assertExitCode(0);

    $missingBoth->refresh();
    $missingUsage->refresh();
    $missingCost->refresh();
    $complete->refresh();

    expect($missingBoth->estimated_cost)->toBe(0.014675)
        ->and($missingBoth->estimated_usage)->toBe($estimate)
        ->and($missingUsage->estimated_cost)->toBe(0.025)
        ->and($missingUsage->estimated_usage['total_cost'])->toBe(0.025)
        ->and($missingCost->estimated_cost)->toBe(0.035)
        ->and($missingCost->estimated_usage)->toBe(['total_cost' => 0.035])
        ->and($complete->estimated_cost)->toBe(0.045)
        ->and($complete->estimated_usage)->toBe(['total_cost' => 0.045]);

    $this->artisan('pixelforge:backfill-missing-generation-estimates')
        ->expectsOutput('Backfilled estimates for 0 job(s); skipped 0 job(s) already completed.')
        ->assertExitCode(0);
});
