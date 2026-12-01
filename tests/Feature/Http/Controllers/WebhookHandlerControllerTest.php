<?php

use App\Models\ImageGenerationJob;
use App\Models\User;

it('validates, parses, and applies a PixelForge webhook payload', function () {
    config(['services.pixelforge.secret' => 'test-secret']);

    $postWebhook = function (array $payload) {
        $content = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$content}", 'test-secret');

        return $this->call(
            'POST',
            '/hooks/pixelforge',
            server: [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_PIXELFORGE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            ],
            content: $content,
        );
    };

    $user = User::factory()->create();
    $job = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'status' => 'PENDING',
    ]);

    $payload = [
        'id' => 'evt_01M8C20F1Q9YX37MBJPB6HXPE6',
        'object' => 'event',
        'type' => 'generation.succeeded',
        'created_at' => '2026-11-26T13:51:35Z',
        'data' => [
            'object' => [
                'id' => 'gen_01M8C201W6D5XC3GTAP2Q9EYGG',
                'object' => 'generation',
                'status' => 'succeeded',
                'prompt' => 'I want a forest with 5 animals of different category',
                'size' => '1024x1024',
                'quality' => 'low',
                'reference_images' => [],
                'metadata' => [
                    'job_id' => $job->id,
                ],
                'image_url' => 'https://pixelforge.promptedit.dev/images/generation.png',
                'image_url_expires_at' => '2026-11-27T13:51:35Z',
                'usage' => [
                    'input_text_tokens' => 12,
                    'input_image_tokens' => 0,
                    'output_tokens' => 280,
                    'reasoning_tokens' => 362,
                    'total_tokens' => 656,
                ],
                'rates' => [
                    'input_text_tokens' => '5.00',
                    'input_image_tokens' => '10.00',
                    'output_tokens' => '40.00',
                    'reasoning_tokens' => '12.50',
                ],
                'error' => null,
                'created_at' => '2026-11-26T13:51:21Z',
                'started_at' => '2026-11-26T13:51:25Z',
                'completed_at' => '2026-11-26T13:51:35Z',
            ],
        ],
    ];

    $response = $postWebhook($payload);

    $response->assertOk()
        ->assertJson(['message' => 'Webhook received successfully']);

    $this->assertDatabaseHas((new ImageGenerationJob)->getTable(), [
        'id' => $job->id,
        'status' => 'SUCCESS',
        'image_url' => 'https://pixelforge.promptedit.dev/images/generation.png',
    ]);
    $details = $job->generationDetails()->firstOrFail();
    expect($details->raw_data['usage'])
        ->toBe($payload['data']['object']['usage'])
        ->and((float) $details->input_text_tokens)
        ->toBe(12.0)
        ->and((float) $details->input_image_tokens)
        ->toBe(0.0)
        ->and((float) $details->output_tokens)
        ->toBe(280.0)
        ->and((float) $details->reasoning_tokens)
        ->toBe(362.0)
        ->and((float) $details->actual_cost)
        ->toBe(0.015785);

    $payload['data']['object']['image_url'] = 'https://pixelforge.promptedit.dev/images/replacement.png';

    $postWebhook($payload)->assertOk();

    $this->assertDatabaseHas((new ImageGenerationJob)->getTable(), [
        'id' => $job->id,
        'status' => 'SUCCESS',
        'image_url' => 'https://pixelforge.promptedit.dev/images/generation.png',
    ]);

    $failedJob = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'reserved_credits' => 5,
    ]);
    $user->credits_balance = 95;
    $user->saveOrFail();

    $failedPayload = $payload;
    $failedPayload['id'] = 'evt_failed_generation';
    $failedPayload['type'] = 'generation.failed';
    $failedPayload['data']['object']['status'] = 'failed';
    $failedPayload['data']['object']['metadata']['job_id'] = $failedJob->id;
    $failedPayload['data']['object']['image_url'] = null;

    $postWebhook($failedPayload)->assertOk();

    $this->assertDatabaseHas((new ImageGenerationJob)->getTable(), [
        'id' => $failedJob->id,
        'status' => 'FAILURE',
        'reserved_credits' => 0,
    ]);
    expect($user->fresh()->credits_balance)->toBe(100.0);

    $postWebhook($failedPayload)->assertOk();
    expect($user->fresh()->credits_balance)->toBe(100.0);
});

it('returns a JSON validation error for an incomplete PixelForge webhook', function () {
    config(['services.pixelforge.secret' => 'test-secret']);
    $payload = [
        'id' => 'evt_incomplete',
        'object' => 'event',
    ];
    $content = json_encode($payload, JSON_THROW_ON_ERROR);
    $timestamp = (string) time();
    $signature = hash_hmac('sha256', "{$timestamp}.{$content}", 'test-secret');

    $this->call(
        'POST',
        '/hooks/pixelforge',
        server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PIXELFORGE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ],
        content: $content,
    )->assertUnprocessable()
        ->assertJsonPath('message', 'Invalid webhook payload.')
        ->assertJsonStructure(['errors' => ['type']]);
});
