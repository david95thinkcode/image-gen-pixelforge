<?php

namespace App\Console\Commands;

use App\Events\GenerationHookIsReceived;
use App\Models\ImageGenerationJob;
use App\Services\GenerationRepository;
use App\Services\PixelForgeApiException;
use App\Services\PixelForgeServiceContract;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Signature('pixelforge:reconcile-stale-pending-generations')]
#[Description('Refresh pending image generations that are more than five minutes old')]
class ReconcileStalePendingGenerations extends Command
{
    /**
     * @var list<string>
     */
    private const TOKEN_FIELDS = [
        'input_text_tokens',
        'input_image_tokens',
        'output_tokens',
        'reasoning_tokens',
    ];

    /**
     * Execute the console command.
     */
    public function handle(
        PixelForgeServiceContract $pixelForgeService,
        GenerationRepository $generationRepository,
    ): int {
        $updatedCount = 0;
        $skippedCount = 0;
        $failedCount = 0;

        ImageGenerationJob::query()
            ->where('status', 'PENDING')
            ->where('created_at', '<=', now()->subMinutes(5))
            ->chunkById(100, function (Collection $jobs) use (
                $pixelForgeService,
                $generationRepository,
                &$updatedCount,
                &$skippedCount,
                &$failedCount,
            ): void {
                foreach ($jobs as $job) {
                    if ($job->gen_id === null) {
                        $skippedCount++;
                        $this->warn(sprintf(
                            'Job %s has no generation ID and cannot be refreshed.',
                            $job->id,
                        ));

                        continue;
                    }

                    try {
                        $generation = $pixelForgeService->getGeneration($job->gen_id);
                    } catch (PixelForgeApiException $exception) {
                        $failedCount++;
                        $this->warn(sprintf(
                            'Could not retrieve generation %s for job %s (HTTP %d).',
                            $job->gen_id,
                            $job->id,
                            $exception->statusCode,
                        ));

                        continue;
                    }

                    $generationData = $generation->toArray();
                    $status = match (strtolower($generation->status)) {
                        'succeeded', 'success', 'completed' => 'SUCCESS',
                        'failed', 'failure' => 'FAILURE',
                        default => null,
                    };
                    $actualCost = $status === 'SUCCESS'
                        ? $generationRepository->getActualCost($generationData)
                        : null;

                    $updatedJob = DB::transaction(function () use (
                        $job,
                        $generation,
                        $generationData,
                        $status,
                        $actualCost,
                    ): ?ImageGenerationJob {
                        $lockedJob = ImageGenerationJob::query()
                            ->lockForUpdate()
                            ->findOrFail($job->id);

                        if (strtoupper($lockedJob->status) !== 'PENDING') {
                            return null;
                        }

                        if ($status !== null) {
                            $lockedJob->status = $status;

                            if ($status === 'SUCCESS' && $generation->imageUrl !== null) {
                                $lockedJob->image_url = $generation->imageUrl;
                            }

                            $lockedJob->saveOrFail();
                        }

                        $details = $lockedJob->generationDetails()
                            ->lockForUpdate()
                            ->latest('id')
                            ->first() ?? $lockedJob->generationDetails()->make();
                        $details->raw_data = $generationData;
                        $details->actual_cost = $actualCost === null
                            ? null
                            : number_format($actualCost, 9, '.', '');

                        if (is_array($generation->usage)) {
                            foreach (self::TOKEN_FIELDS as $field) {
                                $tokenCount = $generation->usage[$field] ?? null;

                                if (self::isValidTokenCount($tokenCount)) {
                                    $details->{$field} = (float) $tokenCount;
                                }
                            }
                        }

                        $details->saveOrFail();

                        return $lockedJob;
                    });

                    if ($updatedJob === null) {
                        $skippedCount++;

                        continue;
                    }

                    $updatedCount++;

                    if ($status !== null) {
                        GenerationHookIsReceived::dispatch(
                            $updatedJob,
                            $status === 'FAILURE' ? 0.0 : $actualCost,
                        );
                    }
                }
            });

        $this->info(sprintf(
            'Refreshed %d pending generation(s); skipped %d; API retrieval failures: %d.',
            $updatedCount,
            $skippedCount,
            $failedCount,
        ));

        return self::SUCCESS;
    }

    private static function isValidTokenCount(mixed $value): bool
    {
        return is_numeric($value) && is_finite((float) $value) && (float) $value >= 0;
    }
}
