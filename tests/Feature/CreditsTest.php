<?php

use App\Events\UserHasCreatedAJob;
use App\Listeners\onGenerationJobCreated;
use App\Models\ImageGenerationJob;
use App\Models\User;
use App\Services\GenerationRepository;
use App\Services\PixelForgeServiceContract;
use RuntimeException;

test('users can view their balance and add demo credits', function () {
    $user = User::factory()->create(['credits_balance' => 100]);

    $pageResponse = $this->actingAs($user)
        ->get(route('credits.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('credits/CreditsHome'));

    expect($user->fresh()->credits_balance)->toBeFloat()
        ->and($pageResponse->inertiaProps('balance'))->toBe(100)
        ->and($pageResponse->inertiaProps('purchaseAmounts'))->toBe([1, 5, 10, 50, 100]);

    $this->postJson(route('credits.purchase'), ['amount' => 5])
        ->assertOk()
        ->assertJson([
            'balance' => 105.0,
            'added_credits' => 5.0,
        ]);

    expect($user->fresh()->credits_balance)->toBe(105.0);
});

test('users can buy any offered credit amount but not arbitrary amounts', function () {
    $user = User::factory()->create(['credits_balance' => 100]);
    $this->actingAs($user);

    $balance = 100.0;
    foreach ([1, 5, 10, 50, 100] as $amount) {
        $balance += $amount;

        $this->postJson(route('credits.purchase'), ['amount' => $amount])
            ->assertOk()
            ->assertJson([
                'balance' => $balance,
                'added_credits' => (float) $amount,
            ]);
    }

    $this->postJson(route('credits.purchase'), ['amount' => 2])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('amount');

    expect($user->fresh()->credits_balance)->toBe($balance);
});

test('one credit equals one dollar of generation cost', function () {
    $repository = app(GenerationRepository::class);

    expect($repository->getCreditsRequired(1.0))
        ->toBe(1.0)
        ->and($repository->getCreditsRequired(0.01125))
        ->toBe(0.01125);
});

test('stored balances and pending reservations retain their dollar value', function () {
    $user = User::factory()->create(['credits_balance' => 150]);
    $job = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'reserved_credits' => 25,
    ]);
    $migration = require database_path(
        'migrations/2026_12_01_112147_normalize_credit_balances_to_usd.php',
    );

    $migration->up();

    expect($user->fresh()->credits_balance)->toBe(1.5)
        ->and($job->fresh()->reserved_credits)->toBe(0.25);

    $migration->down();

    expect($user->fresh()->credits_balance)->toBe(150.0)
        ->and($job->fresh()->reserved_credits)->toBe(25.0);
});

test('image generation is blocked when the user cannot afford the estimate', function () {
    $user = User::factory()->create();
    $user->credits_balance = 0;
    $user->saveOrFail();

    $service = Mockery::mock(PixelForgeServiceContract::class);
    $service->shouldNotReceive('submit');
    $this->instance(PixelForgeServiceContract::class, $service);

    $request = [
        'prompt' => 'A landscape at sunset',
        'quality' => 'low',
        'size' => '1024x1024',
    ];

    $this->actingAs($user)
        ->postJson('/api/v1/estimate', $request)
        ->assertOk()
        ->assertJsonPath('data.can_afford', false);

    $this->postJson(route('api.generation.submit'), $request)
        ->assertStatus(402)
        ->assertJsonPath('credits_balance', 0);

    $this->assertDatabaseMissing((new ImageGenerationJob)->getTable(), [
        'user_id' => $user->id,
    ]);
});

test('accepted image generations reserve credits from the balance', function () {
    $service = Mockery::mock(PixelForgeServiceContract::class);
    $service->shouldReceive('submit')->once();
    $this->instance(PixelForgeServiceContract::class, $service);

    $user = User::factory()->create(['credits_balance' => 100]);

    $response = $this->actingAs($user)
        ->postJson(route('api.generation.submit'), [
            'prompt' => 'A landscape at sunset',
            'quality' => 'low',
            'size' => '1024x1024',
        ])
        ->assertOk();

    $job = ImageGenerationJob::query()->where('user_id', $user->id)->firstOrFail();

    expect($job->reserved_credits)->toBeGreaterThan(0)
        ->and($job->reserved_credits)->toBeFloat()
        ->and($job->estimated_cost)->toBeGreaterThan(0)
        ->and($job->estimated_cost)->toBeFloat()
        ->and($job->reserved_credits)
        ->toBe(app(GenerationRepository::class)->getCreditsRequired($job->estimated_cost))
        ->and($job->estimated_usage['total_cost'])->toBe($job->estimated_cost)
        ->and($user->fresh()->credits_balance)->toBe(100.0 - $job->reserved_credits);

    $response->assertJsonPath(
        'data.cost',
        number_format($job->estimated_cost, 9, '.', ''),
    );
});

test('failed generation submissions return their reserved credits once', function () {
    $user = User::factory()->create();
    $user->credits_balance = 95;
    $user->saveOrFail();
    $job = ImageGenerationJob::factory()->create([
        'user_id' => $user->id,
        'reserved_credits' => 5,
    ]);

    $listener = new onGenerationJobCreated(
        Mockery::mock(PixelForgeServiceContract::class),
    );
    $event = new UserHasCreatedAJob($job);
    $exception = new RuntimeException('Image generation failed.');

    $listener->failed($event, $exception);
    $listener->failed($event, $exception);

    expect($user->fresh()->credits_balance)->toBe(100.0)
        ->and($job->fresh()->reserved_credits)->toBe(0.0)
        ->and($job->fresh()->status)->toBe('FAILURE');
});
