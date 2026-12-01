<?php

namespace App\Models;

use Database\Factories\GenerationDetailsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $job_id
 * @property array<string, mixed>|null $raw_data
 * @property string|null $actual_cost
 * @property float|null $input_text_tokens
 * @property float|null $input_image_tokens
 * @property float|null $output_tokens
 * @property float|null $reasoning_tokens
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable('job_id', 'raw_data', 'actual_cost', 'input_text_tokens', 'input_image_tokens', 'output_tokens', 'reasoning_tokens')]
class GenerationDetails extends Model
{
    /** @use HasFactory<GenerationDetailsFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'raw_data' => 'array',
            'actual_cost' => 'decimal:9',
        ];
    }

    /**
     * @return BelongsTo<ImageGenerationJob, $this>
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(ImageGenerationJob::class, 'job_id');
    }
}
