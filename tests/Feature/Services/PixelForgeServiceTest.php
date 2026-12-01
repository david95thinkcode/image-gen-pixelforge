<?php

use App\Models\GenerationDetails;
use App\Models\ImageGenerationJob;
use App\Models\User;
use App\Services\PixelForgeApiException;
use App\Services\PixelForgeRequest;
use App\Services\PixelForgeService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Log;

it('submits the request and persists the generation response', function () {
    $user = User::factory()->create();
    $job = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'gen_id' => null,
    ]);

    $request = new PixelForgeRequest(
        prompt: 'A landscape at sunset',
        size: '1024x1024',
        quality: 'low',
        referenceImages: ['https://example.test/reference.png'],
        metadata: ['source' => 'test'],
    );

    $responseData = [
        'id' => 'generation_123',
        'object' => 'image.generation',
        'status' => 'queued',
        'prompt' => 'A landscape at sunset',
        'size' => '1024x1024',
        'quality' => 'low',
        'reference_images' => ['https://example.test/reference.png'],
        'metadata' => ['source' => 'test'],
        'image_url' => null,
        'image_url_expires_at' => null,
        'usage' => null,
        'rates' => [
            'input_text_tokens' => '0.1',
            'input_image_tokens' => '0.2',
            'output_tokens' => '0.3',
            'reasoning_tokens' => '0.4',
        ],
        'error' => null,
        'created_at' => '2026-11-26T10:00:00Z',
        'started_at' => null,
        'completed_at' => null,
    ];

    $history = [];
    $handler = HandlerStack::create(new MockHandler([
        new Response(200, [], json_encode($responseData, JSON_THROW_ON_ERROR)),
    ]));
    $handler->push(Middleware::history($history));
    Log::spy();

    $service = new PixelForgeService(new Client([
        'base_uri' => 'https://pixelforge.test',
        'handler' => $handler,
    ]));

    $service->submit($request, $job);

    expect($history[0]['request']->getMethod())->toBe('POST')
        ->and((string) $history[0]['request']->getUri())->toBe('https://pixelforge.test/create/image')
        ->and(json_decode((string) $history[0]['request']->getBody(), true, flags: JSON_THROW_ON_ERROR))
        ->toBe($request->toArray());

    $this->assertDatabaseHas((new ImageGenerationJob)->getTable(), [
        'id' => $job->id,
        'gen_id' => 'generation_123',
    ]);

    $details = $job->generationDetails()->firstOrFail();

    $this->assertModelExists($details);
    expect($details->raw_data)->toBe($responseData);

    Log::shouldHaveReceived('info')
        ->once()
        ->with('PixelForge response', Mockery::on(
            fn (array $context): bool => $context['body'] === json_encode($responseData, JSON_THROW_ON_ERROR)
        ));
});

it('logs failed responses and leaves the job unchanged', function () {
    $user = User::factory()->create();
    $job = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'gen_id' => null,
    ]);
    Log::spy();

    $service = new PixelForgeService(new Client([
        'handler' => HandlerStack::create(new MockHandler([
            new Response(503, [], '{"error":"temporarily unavailable"}'),
        ])),
    ]));

    expect(fn () => $service->submit(
        new PixelForgeRequest('A landscape at sunset', '1024x1024', 'low'),
        $job,
    ))->toThrow(RequestException::class);

    $this->assertDatabaseHas((new ImageGenerationJob)->getTable(), [
        'id' => $job->id,
        'gen_id' => null,
    ]);
    $this->assertDatabaseMissing((new GenerationDetails)->getTable(), [
        'job_id' => $job->id,
    ]);

    Log::shouldHaveReceived('warning')
        ->once()
        ->with('PixelForge request failed', Mockery::on(
            fn (array $context): bool => $context['status_code'] === 503
                && $context['body'] === '{"error":"temporarily unavailable"}'
        ));
});

it('returns generation details and a list as generation objects', function () {
    $generationData = [
        'id' => 'gen_123',
        'object' => 'generation',
        'status' => 'queued',
        'prompt' => 'A lighthouse at dawn',
        'size' => '1536x1024',
        'quality' => 'high',
        'reference_images' => ['https://example.test/style.png'],
        'metadata' => ['order_id' => '1042'],
        'image_url' => null,
        'image_url_expires_at' => null,
        'usage' => null,
        'rates' => [
            'input_text_tokens' => '5.00',
            'input_image_tokens' => '10.00',
            'output_tokens' => '40.00',
            'reasoning_tokens' => '12.50',
        ],
        'error' => null,
        'created_at' => '2026-11-04T14:03:11Z',
        'started_at' => null,
        'completed_at' => null,
    ];

    $history = [];
    $handler = HandlerStack::create(new MockHandler([
        new Response(200, [], json_encode($generationData, JSON_THROW_ON_ERROR)),
        new Response(200, [], json_encode([
            'object' => 'list',
            'data' => [$generationData],
        ], JSON_THROW_ON_ERROR)),
    ]));
    $handler->push(Middleware::history($history));

    $service = new PixelForgeService(new Client([
        'base_uri' => 'https://pixelforge.test/v1/',
        'handler' => $handler,
    ]));

    $generation = $service->getGeneration('gen_123');
    $generations = $service->listGenerations();

    expect($generation->id)->toBe('gen_123')
        ->and($generation->metadata)->toBe(['order_id' => '1042'])
        ->and($generations)->toHaveCount(1)
        ->and($generations[0]->id)->toBe('gen_123')
        ->and($history[0]['request']->getMethod())->toBe('GET')
        ->and((string) $history[0]['request']->getUri())->toBe('https://pixelforge.test/v1/generations/gen_123')
        ->and($history[1]['request']->getMethod())->toBe('GET')
        ->and((string) $history[1]['request']->getUri())->toBe('https://pixelforge.test/v1/generations');
});

it('exposes the PixelForge API error message and status code', function () {
    $service = new PixelForgeService(new Client([
        'handler' => HandlerStack::create(new MockHandler([
            new Response(404, [], json_encode([
                'error' => [
                    'message' => 'Generation not found',
                ],
            ], JSON_THROW_ON_ERROR)),
        ])),
    ]));

    try {
        $service->getGeneration('missing-generation');
    } catch (PixelForgeApiException $exception) {
        expect($exception->getMessage())->toBe('Generation not found')
            ->and($exception->statusCode)->toBe(404)
            ->and($exception->responseBody)->toBe('{"error":{"message":"Generation not found"}}');

        return;
    }

    $this->fail('Expected a PixelForgeApiException to be thrown.');
});

it('returns usage data and forwards the requested date range', function () {
    $usageData = [
        'object' => 'usage',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-02',
        'data' => [
            [
                'date' => '2026-11-01',
                'generations' => 3,
                'input_text_tokens' => 41,
                'input_image_tokens' => 0,
                'output_tokens' => 3300,
                'reasoning_tokens' => 2950,
                'cost_usd' => '0.169080000',
            ],
            [
                'date' => '2026-11-02',
                'generations' => 0,
                'input_text_tokens' => 0,
                'input_image_tokens' => 0,
                'output_tokens' => 0,
                'reasoning_tokens' => 0,
                'cost_usd' => '0.000000000',
            ],
        ],
        'total' => [
            'generations' => 3,
            'input_text_tokens' => 41,
            'input_image_tokens' => 0,
            'output_tokens' => 3300,
            'reasoning_tokens' => 2950,
            'cost_usd' => '0.169080000',
        ],
    ];

    $history = [];
    $handler = HandlerStack::create(new MockHandler([
        new Response(200, [], json_encode($usageData, JSON_THROW_ON_ERROR)),
    ]));
    $handler->push(Middleware::history($history));

    $service = new PixelForgeService(new Client([
        'base_uri' => 'https://pixelforge.test/v1/',
        'handler' => $handler,
    ]));

    $usage = $service->getUsage('2026-11-01', '2026-11-02');

    expect($usage->toArray())->toBe($usageData)
        ->and($usage->total['cost_usd'])->toBe('0.169080000')
        ->and((string) $history[0]['request']->getUri())
        ->toBe('https://pixelforge.test/v1/usage?start_date=2026-11-01&end_date=2026-11-02');
});

it('returns pricing details as a pricing response object', function () {
    $pricingData = [
        'object' => 'pricing',
        'currency' => 'usd',
        'unit' => 'per_1m_tokens',
        'rates' => [
            'input_text_tokens' => '5.00',
            'input_image_tokens' => '10.00',
            'output_tokens' => '40.00',
            'reasoning_tokens' => '12.50',
        ],
        'tokens' => [
            'characters_per_text_token' => 4,
            'text_token_variance' => 0.15,
            'per_reference_image' => 765,
            'output' => [
                'low' => [
                    '1024x1024' => 280,
                    '1536x1024' => 420,
                    '1024x1536' => 420,
                ],
                'medium' => [
                    '1024x1024' => 1100,
                    '1536x1024' => 1650,
                    '1024x1536' => 1650,
                ],
                'high' => [
                    '1024x1024' => 4300,
                    '1536x1024' => 6450,
                    '1024x1536' => 6450,
                ],
            ],
            'reasoning' => [
                'low' => ['min' => 0, 'max' => 500],
                'medium' => ['min' => 200, 'max' => 2000],
                'high' => ['min' => 1000, 'max' => 8000],
            ],
        ],
    ];

    $history = [];
    $handler = HandlerStack::create(new MockHandler([
        new Response(200, [], json_encode($pricingData, JSON_THROW_ON_ERROR)),
    ]));
    $handler->push(Middleware::history($history));

    $service = new PixelForgeService(new Client([
        'base_uri' => 'https://pixelforge.test/v1/',
        'handler' => $handler,
    ]));

    $pricing = $service->getPricing();

    expect($pricing->toArray())->toBe($pricingData)
        ->and($pricing->tokens['output']['high']['1536x1024'])->toBe(6450)
        ->and((string) $history[0]['request']->getUri())
        ->toBe('https://pixelforge.test/v1/pricing');
});
