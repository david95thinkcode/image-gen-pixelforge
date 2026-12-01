<?php

namespace App\Services;

use App\Models\ImageGenerationJob;

final readonly class PixelForgeRequest
{
    /**
     * @param  list<string>  $referenceImages
     * @param  array<string, scalar|null>  $metadata
     */
    public function __construct(
        public string $prompt,
        public string $size,
        public string $quality,
        public array $referenceImages = [],
        public array $metadata = [],
    ) {
        //
    }

    public static function fromImageGenerationJob(ImageGenerationJob $imageGeneration): PixelForgeRequest
    {
        $metadata = $imageGeneration->metadata ? json_decode($imageGeneration->metadata, true) : [];
        $inputImages = ! empty($imageGeneration->reference_images) ? explode(',', $imageGeneration->reference_images) : [];

        return new self(
            prompt: $imageGeneration->prompt,
            size: $imageGeneration->size,
            quality: $imageGeneration->quality,
            metadata: $metadata,
            referenceImages: $inputImages,
        );
    }

    /**
     * @return array{
     *     prompt: string,
     *     size: string,
     *     quality: string,
     *     reference_images: list<string>,
     *     metadata: array<string, scalar|null>
     * }
     */
    public function toArray(): array
    {
        return [
            'prompt' => $this->prompt,
            'size' => $this->size,
            'quality' => $this->quality,
            'reference_images' => $this->referenceImages,
            'metadata' => $this->metadata,
        ];
    }
}
