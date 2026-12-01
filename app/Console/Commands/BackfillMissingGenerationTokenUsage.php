<?php

namespace App\Console\Commands;

use App\Models\GenerationDetails;
use App\Models\ImageGenerationJob;
use App\Services\PixelForgeApiException;
use App\Services\PixelForgeServiceContract;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Signature('pixelforge:backfill-missing-generation-token-usage')]
#[Description('Backfill missing generation token counts from stored or remote generation data')]
class BackfillMissingGenerationTokenUsage extends Command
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
    public function handle(PixelForgeServiceContract $pixelForgeService): int
    {
        $updatedCount = 0;
        $skippedCount = 0;
        $failedCount = 0;

        ImageGenerationJob::query()
            ->whereIn('status', ['SUCCESS', 'SUCCEEDED', 'COMPLETED'])
            ->whereHas('generationDetails', function (Builder $detailsQuery): void {
                $detailsQuery->where(function (Builder $query): void {
                    foreach (self::TOKEN_FIELDS as $field) {
                        $query->orWhereNull($field);
                    }
                });
            })
            ->chunkById(100, function (Collection $jobs) use (
                $pixelForgeService,
                &$updatedCount,
                &$skippedCount,
                &$failedCount,
            ): void {
                foreach ($jobs as $job) {
                    $details = $job->generationDetails()->latest('id')->first();

                    if ($details === null || $this->missingDetailFields($details) === []) {
                        continue;
                    }

                    $rawData = $details->raw_data;
                    $usage = is_array($rawData) && is_array($rawData['usage'] ?? null)
                        ? $rawData['usage']
                        : [];
                    $apiData = null;

                    if ($this->missingUsageFields($usage) !== [] && $job->gen_id !== null) {
                        try {
                            $generation = $pixelForgeService->getGeneration($job->gen_id);
                            $apiData = $generation->toArray();
                            $apiUsage = $apiData['usage'];

                            if (is_array($apiUsage)) {
                                $usage = array_replace($usage, $apiUsage);
                            }
                        } catch (PixelForgeApiException $exception) {
                            $failedCount++;
                            $this->warn(sprintf(
                                'Could not retrieve generation %s for job %s (HTTP %d).',
                                $job->gen_id,
                                $job->id,
                                $exception->statusCode,
                            ));
                        }
                    }

                    if ($this->missingUsageFields($usage) !== [] && $job->gen_id === null) {
                        $this->warn(sprintf(
                            'Job %s has missing token usage and no generation ID to retrieve it.',
                            $job->id,
                        ));
                    }

                    $result = DB::transaction(function () use ($job, $usage, $apiData): array {
                        $details = $job->generationDetails()
                            ->lockForUpdate()
                            ->latest('id')
                            ->first();

                        if ($details === null) {
                            return ['updated' => false, 'missing' => self::TOKEN_FIELDS];
                        }

                        $updated = false;

                        foreach (self::TOKEN_FIELDS as $field) {
                            if ($details->{$field} === null && self::isValidTokenCount($usage[$field] ?? null)) {
                                $details->{$field} = (float) $usage[$field];
                                $updated = true;
                            }
                        }

                        if ($details->raw_data === null && $apiData !== null) {
                            $details->raw_data = $apiData;
                            $updated = true;
                        }

                        if ($updated) {
                            $details->saveOrFail();
                        }

                        return [
                            'updated' => $updated,
                            'missing' => $this->missingDetailFields($details),
                        ];
                    });

                    if ($result['updated']) {
                        $updatedCount++;
                    } else {
                        $skippedCount++;
                    }

                    if ($result['missing'] !== []) {
                        $this->warn(sprintf(
                            'Job %s still has missing token counts: %s.',
                            $job->id,
                            implode(', ', $result['missing']),
                        ));
                    }
                }
            });

        $this->info(sprintf(
            'Updated %d generation detail record(s); skipped %d unchanged record(s); API retrieval failures: %d.',
            $updatedCount,
            $skippedCount,
            $failedCount,
        ));

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function missingDetailFields(GenerationDetails $details): array
    {
        return array_values(array_filter(
            self::TOKEN_FIELDS,
            fn (string $field): bool => $details->{$field} === null,
        ));
    }

    /**
     * @param  array<string, mixed>  $usage
     * @return list<string>
     */
    private function missingUsageFields(array $usage): array
    {
        return array_values(array_filter(
            self::TOKEN_FIELDS,
            fn (string $field): bool => ! self::isValidTokenCount($usage[$field] ?? null),
        ));
    }

    private static function isValidTokenCount(mixed $value): bool
    {
        return is_numeric($value) && is_finite((float) $value) && (float) $value >= 0;
    }
}
