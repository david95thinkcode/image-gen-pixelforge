<?php

namespace App\Models;

use Database\Factories\ImageGenerationJobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string|null $gen_id
 * @property int $user_id
 * @property float $reserved_credits
 * @property float|null $estimated_cost
 * @property array<string, mixed>|null $estimated_usage
 * @property string|null $image_url
 * @property string $status
 * @property string $prompt
 * @property string $quality
 * @property bool $is_active
 * @property string $size
 * @property string|null $reference_images
 * @property string|null $metadata
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable('gen_id', 'user_id', 'image_url', 'status', 'prompt', 'quality', 'is_active', 'size', 'reference_images', 'metadata', 'reserved_credits', 'estimated_cost', 'estimated_usage')]
class ImageGenerationJob extends Model
{
    /** @use HasFactory<ImageGenerationJobFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reserved_credits' => 'float',
            'estimated_cost' => 'float',
            'estimated_usage' => 'array',
        ];
    }

    /**
     * @return HasMany<GenerationDetails, $this>
     */
    public function generationDetails(): HasMany
    {
        return $this->hasMany(GenerationDetails::class, 'job_id');
    }
}
