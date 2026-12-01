<?php

namespace App\Providers;

use App\Services\GenerationRepository;
use App\Services\PixelForgeService;
use App\Services\PixelForgeServiceContract;
use Carbon\CarbonImmutable;
use GuzzleHttp\Client;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind the repository as a singleton
        $this->app->singleton(GenerationRepository::class, function (Application $application) {
            return new GenerationRepository;
        });

        //
        $this->app->bind(PixelForgeServiceContract::class, function (Application $application) {
            $token = config('services.pixelforge.key');
            $base_url = config('services.pixelforge.base_url');

            $client = new Client([
                'base_uri' => $base_url,
                'headers' => [
                    'Authorization' => 'Bearer '.$token,
                    'Accept' => 'application/json',
                ],
            ]);

            return new PixelForgeService($client);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
