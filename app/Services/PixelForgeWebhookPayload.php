<?php

declare(strict_types=1);

namespace App\Services;

use JsonSerializable;

final readonly class PixelForgeWebhookPayload implements JsonSerializable
{
    public function __construct(
        public string $id,
        public string $object,
        public string $type,
        public string $createdAt,
        public PixelForGenerationResponse $generation,
    ) {}

    /**
     * @param  array{
     *     id: string,
     *     object: string,
     *     type: string,
     *     created_at: string,
     *     data: array{object: array<string, mixed>}
     * }  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            id: $payload['id'],
            object: $payload['object'],
            type: $payload['type'],
            createdAt: $payload['created_at'],
            generation: PixelForGenerationResponse::fromArray($payload['data']['object']),
        );
    }

    /**
     * @return array{
     *     id: string,
     *     object: string,
     *     type: string,
     *     created_at: string,
     *     data: array{object: array<string, mixed>}
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'object' => $this->object,
            'type' => $this->type,
            'created_at' => $this->createdAt,
            'data' => [
                'object' => $this->generation->toArray(),
            ],
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     object: string,
     *     type: string,
     *     created_at: string,
     *     data: array{object: array<string, mixed>}
     * }
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
