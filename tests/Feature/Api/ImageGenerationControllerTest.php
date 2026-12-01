<?php

use App\Models\ImageGenerationJob;
use App\Models\User;
use App\Services\PixelForgeRequest;
use App\Services\PixelForgeServiceContract;
use App\Services\PixelForgeUsageResponse;
use RuntimeException;

test('job is not persisted when image generation submission fails', function () {
    $service = Mockery::mock(PixelForgeServiceContract::class);
    $service->shouldReceive('submit')
        ->once()
        ->andThrow(new RuntimeException('Image generation failed.'));

    $this->instance(PixelForgeServiceContract::class, $service);

    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('api.generation.submit'), [
        'prompt' => 'A landscape at sunset',
        'quality' => 'low',
    ]);

    $response->assertInternalServerError();
    $this->assertDatabaseMissing((new ImageGenerationJob)->getTable(), [
        'user_id' => $user->id,
    ]);
});

test('job is persisted when image generation submission succeeds', function () {
    $referenceImages = [
        'https://example.test/forest.png',
        'https://example.test/animal.png',
    ];

    $service = Mockery::mock(PixelForgeServiceContract::class);
    $service->shouldReceive('submit')
        ->once()
        ->withArgs(fn (PixelForgeRequest $request, ImageGenerationJob $job): bool => (
            $request->referenceImages === $referenceImages
            && $job->reference_images === implode(',', $referenceImages)
        ));

    $this->instance(PixelForgeServiceContract::class, $service);

    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('api.generation.submit'), [
        'prompt' => 'A landscape at sunset',
        'quality' => 'low',
        'reference_images' => $referenceImages,
    ]);

    $response->assertOk();
    $this->assertDatabaseHas((new ImageGenerationJob)->getTable(), [
        'user_id' => $user->id,
        'prompt' => 'A landscape at sunset',
        'reference_images' => implode(',', $referenceImages),
    ]);
});

test('reference image urls must be valid urls', function () {
    $service = Mockery::mock(PixelForgeServiceContract::class);
    $service->shouldNotReceive('submit');

    $this->instance(PixelForgeServiceContract::class, $service);

    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('api.generation.submit'), [
        'prompt' => 'A landscape at sunset',
        'quality' => 'low',
        'reference_images' => ['not-a-url'],
    ]);

    $response
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reference_images.0');
    $this->assertDatabaseMissing((new ImageGenerationJob)->getTable(), [
        'user_id' => $user->id,
    ]);
});

test('comma-separated reference image urls must fit the existing column', function () {
    $service = Mockery::mock(PixelForgeServiceContract::class);
    $service->shouldNotReceive('submit');

    $this->instance(PixelForgeServiceContract::class, $service);

    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('api.generation.submit'), [
        'prompt' => 'A landscape at sunset',
        'quality' => 'low',
        'reference_images' => [
            'https://example.test/'.str_repeat('a', 120),
            'https://example.test/'.str_repeat('b', 120),
        ],
    ]);

    $response
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reference_images');
    $this->assertDatabaseMissing((new ImageGenerationJob)->getTable(), [
        'user_id' => $user->id,
    ]);
});

test('usage endpoint returns PixelForge usage for the requested range', function () {
    $usageData = [
        'object' => 'usage',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-02',
        'data' => [],
        'total' => [
            'generations' => 0,
            'input_text_tokens' => 0,
            'input_image_tokens' => 0,
            'output_tokens' => 0,
            'reasoning_tokens' => 0,
            'cost_usd' => '0.000000000',
        ],
    ];
    $service = Mockery::mock(PixelForgeServiceContract::class);
    $service->shouldReceive('getUsage')
        ->once()
        ->with('2026-11-01', '2026-11-02')
        ->andReturn(PixelForgeUsageResponse::fromArray($usageData));

    $this->instance(PixelForgeServiceContract::class, $service);
    $user = User::factory()->create();

    $response = $this->actingAs($user)->getJson(route('api.usage.index', [
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-02',
    ]));

    $response->assertOk()->assertExactJson($usageData);
});

test('usage endpoint requires authentication', function () {
    $this->getJson(route('api.usage.index'))->assertUnauthorized();
});
