<?php

declare(strict_types=1);

namespace App\Services;

use JsonSerializable;

final readonly class PixelForgeUsageResponse implements JsonSerializable
{
    public const OBJECT = 'usage';

    /**
     * @param  list<array{
     *     date: string,
     *     generations: int,
     *     input_text_tokens: int,
     *     input_image_tokens: int,
     *     output_tokens: int,
     *     reasoning_tokens: int,
     *     cost_usd: string
     * }>  $data
     * @param  array{
     *     generations: int,
     *     input_text_tokens: int,
     *     input_image_tokens: int,
     *     output_tokens: int,
     *     reasoning_tokens: int,
     *     cost_usd: string
     * }  $total
     */
    public function __construct(
        public string $startDate,
        public string $endDate,
        public array $data,
        public array $total,
    ) {}

    /**
     * @param  array{
     *     object: 'usage',
     *     start_date: string,
     *     end_date: string,
     *     data: list<array{
     *         date: string,
     *         generations: int,
     *         input_text_tokens: int,
     *         input_image_tokens: int,
     *         output_tokens: int,
     *         reasoning_tokens: int,
     *         cost_usd: string
     *     }>,
     *     total: array{
     *         generations: int,
     *         input_text_tokens: int,
     *         input_image_tokens: int,
     *         output_tokens: int,
     *         reasoning_tokens: int,
     *         cost_usd: string
     *     }
     * }  $response
     */
    public static function fromArray(array $response): self
    {
        return new self(
            startDate: $response['start_date'],
            endDate: $response['end_date'],
            data: $response['data'],
            total: $response['total'],
        );
    }

    /**
     * @return array{
     *     object: 'usage',
     *     start_date: string,
     *     end_date: string,
     *     data: list<array{
     *         date: string,
     *         generations: int,
     *         input_text_tokens: int,
     *         input_image_tokens: int,
     *         output_tokens: int,
     *         reasoning_tokens: int,
     *         cost_usd: string
     *     }>,
     *     total: array{
     *         generations: int,
     *         input_text_tokens: int,
     *         input_image_tokens: int,
     *         output_tokens: int,
     *         reasoning_tokens: int,
     *         cost_usd: string
     *     }
     * }
     */
    public function toArray(): array
    {
        return [
            'object' => self::OBJECT,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'data' => $this->data,
            'total' => $this->total,
        ];
    }

    /**
     * @return array{
     *     object: 'usage',
     *     start_date: string,
     *     end_date: string,
     *     data: list<array{
     *         date: string,
     *         generations: int,
     *         input_text_tokens: int,
     *         input_image_tokens: int,
     *         output_tokens: int,
     *         reasoning_tokens: int,
     *         cost_usd: string
     *     }>,
     *     total: array{
     *         generations: int,
     *         input_text_tokens: int,
     *         input_image_tokens: int,
     *         output_tokens: int,
     *         reasoning_tokens: int,
     *         cost_usd: string
     *     }
     * }
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
