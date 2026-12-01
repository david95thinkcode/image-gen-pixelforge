<?php

namespace App\Console\Commands;

use App\Models\ImageGenerationJob;
use App\Services\GenerationRepository;
use App\Services\PixelForgeRequest;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Signature('pixelforge:backfill-missing-generation-estimates')]
#[Description('Fill missing estimated costs and usage for image generation jobs')]
class BackfillMissingGenerationEstimates extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(GenerationRepository $generationRepository): int
    {
        $updatedCount = 0;
        $skippedCount = 0;

        ImageGenerationJob::query()
            ->where(function (Builder $query): void {
                $query->whereNull('estimated_cost')
                    ->orWhereNull('estimated_usage');
            })
            ->chunkById(100, function (Collection $jobs) use (
                $generationRepository,
                &$updatedCount,
                &$skippedCount,
            ): void {
                foreach ($jobs as $job) {
                    $updated = DB::transaction(function () use ($job, $generationRepository): bool {
                        $lockedJob = ImageGenerationJob::query()
                            ->lockForUpdate()
                            ->findOrFail($job->id);

                        if ($lockedJob->estimated_cost !== null
                            && $lockedJob->estimated_usage !== null) {
                            return false;
                        }

                        $estimate = null;
                        $storedEstimateCost = $lockedJob->estimated_usage['total_cost'] ?? null;

                        if ($lockedJob->estimated_cost === null) {
                            $estimatedCost = self::isValidCost($storedEstimateCost)
                                ? (float) $storedEstimateCost
                                : null;

                            if ($estimatedCost === null) {
                                $estimate = $generationRepository->getEstimateCost(
                                    PixelForgeRequest::fromImageGenerationJob($lockedJob),
                                );
                                $estimatedCost = (float) $estimate['total_cost'];
                            }

                            $lockedJob->estimated_cost = round($estimatedCost, 9);
                        }

                        if ($lockedJob->estimated_usage === null) {
                            $estimate ??= $generationRepository->getEstimateCost(
                                PixelForgeRequest::fromImageGenerationJob($lockedJob),
                            );
                            $estimate['total_cost'] = $lockedJob->estimated_cost;
                            $lockedJob->estimated_usage = $estimate;
                        }

                        $lockedJob->saveOrFail();

                        return true;
                    });

                    if ($updated) {
                        $updatedCount++;
                    } else {
                        $skippedCount++;
                    }
                }
            });

        $this->info(sprintf(
            'Backfilled estimates for %d job(s); skipped %d job(s) already completed.',
            $updatedCount,
            $skippedCount,
        ));

        return self::SUCCESS;
    }

    private static function isValidCost(mixed $value): bool
    {
        return is_numeric($value) && is_finite((float) $value) && (float) $value >= 0;
    }
}
