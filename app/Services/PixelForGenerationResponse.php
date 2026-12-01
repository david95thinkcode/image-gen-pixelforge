<?php

declare(strict_types=1);

namespace App\Services;

use JsonSerializable;

final readonly class PixelForGenerationResponse implements JsonSerializable
{
    /**
     * @param  list<string>  $referenceImages
     * @param  array<string, scalar|null>  $metadata
     * @param  array<string, mixed>|null  $usage
     * @param  array{
     *     input_text_tokens: string,
     *     input_image_tokens: string,
     *     output_tokens: string,
     *     reasoning_tokens: string
     * }  $rates
     * @param  array<string, mixed>|null  $error
     */
    public function __construct(
        public string $id,
        public string $object,
        public string $status,
        public string $prompt,
        public string $size,
        public string $quality,
        public array $referenceImages,
        public array $metadata,
        public ?string $imageUrl,
        public ?string $imageUrlExpiresAt,
        public ?array $usage,
        public array $rates,
        public ?array $error,
        public string $createdAt,
        public ?string $startedAt,
        public ?string $completedAt,
    ) {}

    /**
     * @param  array{
     *     id: string,
     *     object: string,
     *     status: string,
     *     prompt: string,
     *     size: string,
     *     quality: string,
     *     reference_images: list<string>,
     *     metadata: array<string, scalar|null>,
     *     image_url: string|null,
     *     image_url_expires_at: string|null,
     *     usage: array<string, mixed>|null,
     *     rates: array{
     *         input_text_tokens: string,
     *         input_image_tokens: string,
     *         output_tokens: string,
     *         reasoning_tokens: string
     *     },
     *     error: array<string, mixed>|null,
     *     created_at: string,
     *     started_at: string|null,
     *     completed_at: string|null
     * }  $response
     */
    public static function fromArray(array $response): self
    {
        return new self(
            id: $response['id'],
            object: $response['object'],
            status: $response['status'],
            prompt: $response['prompt'],
            size: $response['size'],
            quality: $response['quality'],
            referenceImages: $response['reference_images'],
            metadata: $response['metadata'],
            imageUrl: $response['image_url'],
            imageUrlExpiresAt: $response['image_url_expires_at'],
            usage: $response['usage'],
            rates: $response['rates'],
            error: $response['error'],
            createdAt: $response['created_at'],
            startedAt: $response['started_at'],
            completedAt: $response['completed_at'],
        );
    }

    /**
     * @return array{
     *     id: string,
     *     object: string,
     *     status: string,
     *     prompt: string,
     *     size: string,
     *     quality: string,
     *     reference_images: list<string>,
     *     metadata: array<string, scalar|null>,
     *     image_url: string|null,
     *     image_url_expires_at: string|null,
     *     usage: array<string, mixed>|null,
     *     rates: array{
     *         input_text_tokens: string,
     *         input_image_tokens: string,
     *         output_tokens: string,
     *         reasoning_tokens: string
     *     },
     *     error: array<string, mixed>|null,
     *     created_at: string,
     *     started_at: string|null,
     *     completed_at: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'object' => $this->object,
            'status' => $this->status,
            'prompt' => $this->prompt,
            'size' => $this->size,
            'quality' => $this->quality,
            'reference_images' => $this->referenceImages,
            'metadata' => $this->metadata,
            'image_url' => $this->imageUrl,
            'image_url_expires_at' => $this->imageUrlExpiresAt,
            'usage' => $this->usage,
            'rates' => $this->rates,
            'error' => $this->error,
            'created_at' => $this->createdAt,
            'started_at' => $this->startedAt,
            'completed_at' => $this->completedAt,
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     object: string,
     *     status: string,
     *     prompt: string,
     *     size: string,
     *     quality: string,
     *     reference_images: list<string>,
     *     metadata: array<string, scalar|null>,
     *     image_url: string|null,
     *     image_url_expires_at: string|null,
     *     usage: array<string, mixed>|null,
     *     rates: array{
     *         input_text_tokens: string,
     *         input_image_tokens: string,
     *         output_tokens: string,
     *         reasoning_tokens: string
     *     },
     *     error: array<string, mixed>|null,
     *     created_at: string,
     *     started_at: string|null,
     *     completed_at: string|null
     * }
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
