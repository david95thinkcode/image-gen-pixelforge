<?php

use App\Models\ImageGenerationJob;
use App\Models\User;
use App\Services\GenerationRepository;
use App\Services\PixelForGenerationResponse;
use App\Services\PixelForgeServiceContract;

test('authenticated users can refresh only their own chat history', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $chat = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'prompt' => 'A forest at sunrise',
        'is_active' => true,
    ]);
    ImageGenerationJob::factory()->create([
        'user_id' => $otherUser->id,
        'prompt' => 'A city at night',
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->getJson('/api/v1/chats');

    $response
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $chat->id)
        ->assertJsonPath('data.0.title', 'A forest at sunrise');
});

test('authenticated users can view their chat details', function () {
    $user = User::factory()->create();
    $chat = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'prompt' => 'A forest at sunrise',
        'image_url' => 'https://images.example.test/forest.png',
        'status' => 'COMPLETED',
    ]);

    $response = $this->actingAs($user)->getJson("/api/v1/chats/{$chat->id}");

    $response
        ->assertOk()
        ->assertJsonPath('data.id', $chat->id)
        ->assertJsonPath('data.title', 'A forest at sunrise')
        ->assertJsonPath('data.status', 'COMPLETED')
        ->assertJsonPath('data.image_url', 'https://images.example.test/forest.png')
        ->assertJsonPath('data.actual_cost', null)
        ->assertJsonPath('data.estimated_cost', 0.0112);
});

test('chat details include a zero estimated cost', function () {
    $user = User::factory()->create();
    $chat = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'prompt' => '',
        'quality' => 'unknown',
        'size' => 'unknown',
    ]);

    $this->actingAs($user)
        ->getJson("/api/v1/chats/{$chat->id}")
        ->assertOk()
        ->assertJsonPath('data.estimated_cost', 0);
});

test('chat details fetch and persist actual cost when it is not cached', function () {
    $user = User::factory()->create();
    $job = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'gen_id' => 'gen_123',
        'status' => 'SUCCESS',
    ]);
    $job->generationDetails()->create();

    $service = Mockery::mock(PixelForgeServiceContract::class);
    $service->shouldReceive('getGeneration')
        ->once()
        ->with('gen_123')
        ->andReturn(PixelForGenerationResponse::fromArray([
            'id' => 'gen_123',
            'object' => 'generation',
            'status' => 'succeeded',
            'prompt' => 'A forest at sunrise',
            'size' => '1024x1024',
            'quality' => 'low',
            'reference_images' => [],
            'metadata' => [],
            'image_url' => 'https://images.example.test/forest.png',
            'image_url_expires_at' => null,
            'usage' => [
                'input_text_tokens' => 12,
                'input_image_tokens' => 0,
                'output_tokens' => 0,
                'reasoning_tokens' => 0,
            ],
            'rates' => [
                'input_text_tokens' => '5.00',
                'input_image_tokens' => '10.00',
                'output_tokens' => '40.00',
                'reasoning_tokens' => '12.50',
            ],
            'error' => null,
            'created_at' => '2026-11-29T12:00:00Z',
            'started_at' => '2026-11-29T12:00:01Z',
            'completed_at' => '2026-11-29T12:00:02Z',
        ]));
    $this->instance(PixelForgeServiceContract::class, $service);

    $this->actingAs($user)
        ->getJson("/api/v1/chats/{$job->id}")
        ->assertOk()
        ->assertJsonPath('data.actual_cost', 0.00006);

    expect((float) $job->generationDetails()->firstOrFail()->actual_cost)
        ->toBe(0.00006);
});

test('chat details return the cached actual cost without calling PixelForge', function () {
    $user = User::factory()->create();
    $job = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'gen_id' => 'gen_123',
        'status' => 'SUCCESS',
    ]);
    $job->generationDetails()->create(['actual_cost' => 0.012345678]);

    $service = Mockery::mock(PixelForgeServiceContract::class);
    $service->shouldNotReceive('getGeneration');
    $this->instance(PixelForgeServiceContract::class, $service);

    $this->actingAs($user)
        ->getJson("/api/v1/chats/{$job->id}")
        ->assertOk()
        ->assertJsonPath('data.actual_cost', 0.012345678);
});

test('chat details are not found for another users chat', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $chat = ImageGenerationJob::factory()->create([
        'user_id' => $otherUser->id,
    ]);

    $response = $this->actingAs($user)->getJson("/api/v1/chats/{$chat->id}");

    $response->assertNotFound();
});

test('guests receive 401 when requesting chat history', function () {
    $response = $this->getJson('/api/v1/chats');

    $response->assertUnauthorized();
});

test('users can view their generation history with estimated and actual costs', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $job = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'status' => 'SUCCESS',
        'prompt' => 'A forest at sunrise',
        'quality' => 'low',
        'size' => '1024x1024',
    ]);
    $job->generationDetails()->create([
        'actual_cost' => 0.012345678,
        'raw_data' => [
            'usage' => [
                'input_text_tokens' => 10,
                'input_image_tokens' => 0,
                'output_tokens' => 280,
                'reasoning_tokens' => 0,
            ],
            'rates' => [
                'input_text_tokens' => '5.00',
                'input_image_tokens' => '10.00',
                'output_tokens' => '40.00',
                'reasoning_tokens' => '12.50',
            ],
        ],
    ]);
    ImageGenerationJob::factory()->create(['user_id' => $otherUser->id]);

    $response = $this->actingAs($user)
        ->getJson('/api/v1/usage/history')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $job->id)
        ->assertJsonPath('data.0.status', 'SUCCESS')
        ->assertJsonPath('data.0.actual_cost', 0.012345678);

    expect((float) $response->json('data.0.estimated_cost'))->toBeGreaterThan(0);
});

test('chat and usage history return the saved estimate without recalculating it', function () {
    $user = User::factory()->create();
    $estimatedCost = 0.123456789;
    $estimatedUsage = [
        'reasoning_tokens' => [
            'tokens_count' => 42,
            'cost' => 0.000525,
        ],
        'total_cost' => $estimatedCost,
    ];
    $job = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'status' => 'FAILURE',
        'estimated_cost' => $estimatedCost,
        'estimated_usage' => $estimatedUsage,
    ]);

    $repository = Mockery::mock(GenerationRepository::class);
    $repository->shouldNotReceive('getEstimateCost');
    $repository->shouldNotReceive('getActualCost');
    $this->instance(GenerationRepository::class, $repository);

    $this->actingAs($user)
        ->getJson("/api/v1/generations/{$job->id}")
        ->assertOk()
        ->assertJsonPath('data.estimated_cost', $estimatedCost)
        ->assertJsonPath('data.cost', $estimatedCost);

    $this->getJson("/api/v1/usage/history/{$job->id}")
        ->assertOk()
        ->assertJsonPath('data.estimated_cost', $estimatedCost)
        ->assertJsonPath('data.estimated_usage', $estimatedUsage);
});

test('usage details are scoped to the authenticated user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $job = ImageGenerationJob::factory()->create(['user_id' => $user->id]);
    $otherJob = ImageGenerationJob::factory()->create(['user_id' => $otherUser->id]);
    $job->generationDetails()->create([
        'raw_data' => [
            'usage' => ['input_text_tokens' => 12],
        ],
    ]);

    $this->actingAs($user)
        ->getJson("/api/v1/usage/history/{$job->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $job->id)
        ->assertJsonPath('data.usage.input_text_tokens', 12);

    $this->actingAs($user)
        ->getJson("/api/v1/usage/history/{$otherJob->id}")
        ->assertNotFound();
});

test('guests cannot view usage history', function () {
    $this->getJson('/api/v1/usage/history')->assertUnauthorized();
});

test('usage history is paginated in pages of ten records', function () {
    $user = User::factory()->create();
    ImageGenerationJob::factory()->count(12)->create(['user_id' => $user->id]);

    $firstPage = $this->actingAs($user)
        ->getJson('/api/v1/usage/history?per_page=2')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 12);

    $secondPage = $this->getJson('/api/v1/usage/history?page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.last_page', 2);

    expect(array_intersect(
        array_column($firstPage->json('data'), 'id'),
        array_column($secondPage->json('data'), 'id'),
    ))->toBe([]);
});
