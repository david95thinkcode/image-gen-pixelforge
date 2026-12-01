<?php

namespace App\Listeners;

use App\Events\GenerationHookIsReceived;
use App\Events\UserHasCreatedAJob;
use App\Models\ImageGenerationJob;
use App\Models\User;
use App\Services\GenerationStatusEnum;
use App\Services\PixelForgeRequest;
use App\Services\PixelForgeServiceContract;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class onGenerationJobCreated implements ShouldQueue
{
    /**
     * Create the event listener.
     */
    public function __construct(private PixelForgeServiceContract $service)
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(UserHasCreatedAJob $event): void
    {
        $job = $event->getJob();
        $referenceImages = $job->reference_images === null || $job->reference_images === ''
            ? []
            : explode(',', $job->reference_images);

        // Adding job_id to metadata
        $metadata = json_decode($job->metadata, true);
        if ($metadata == null) {
            $metadata = ['job_id' => $job->id];
        }

        $request = new PixelForgeRequest($job->prompt,
            $job->size,
            $job->quality,
            $referenceImages,
            $metadata
        );

        $this->service->submit($request, $job);

        Log::debug('service submitted');
    }

    public function failed(UserHasCreatedAJob $event, Throwable $exception): void
    {
        $job = DB::transaction(function () use ($event): ?ImageGenerationJob {
            $job = ImageGenerationJob::query()
                ->lockForUpdate()
                ->find($event->getJob()->id);

            if ($job === null || in_array(strtoupper($job->status), [
                GenerationStatusEnum::SUCCESS->value,
                GenerationStatusEnum::FAILURE->value,
            ], true)) {
                return null;
            }

            $user = User::query()->lockForUpdate()->findOrFail($job->user_id);
            $user->credits_balance = round(
                $user->credits_balance + $job->reserved_credits,
                8,
            );
            $user->saveOrFail();

            $job->reserved_credits = 0;
            $job->status = GenerationStatusEnum::FAILURE->value;
            $job->saveOrFail();

            return $job;
        });

        if ($job !== null) {
            GenerationHookIsReceived::dispatch($job, 0.0);
        }
    }
}
