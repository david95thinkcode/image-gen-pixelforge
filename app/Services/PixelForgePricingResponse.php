<?php

declare(strict_types=1);

namespace App\Services;

use JsonSerializable;

final readonly class PixelForgePricingResponse implements JsonSerializable
{
    public const OBJECT = 'pricing';

    /**
     * @param  array{
     *     input_text_tokens: string,
     *     input_image_tokens: string,
     *     output_tokens: string,
     *     reasoning_tokens: string
     * }  $rates
     * @param  array{
     *     characters_per_text_token: int,
     *     text_token_variance: int|float,
     *     per_reference_image: int,
     *     output: array<string, array<string, int>>,
     *     reasoning: array<string, array{min: int, max: int}>
     * }  $tokens
     */
    public function __construct(
        public string $currency,
        public string $unit,
        public array $rates,
        public array $tokens,
    ) {}

    /**
     * @param  array{
     *     object: 'pricing',
     *     currency: string,
     *     unit: string,
     *     rates: array{
     *         input_text_tokens: string,
     *         input_image_tokens: string,
     *         output_tokens: string,
     *         reasoning_tokens: string
     *     },
     *     tokens: array{
     *         characters_per_text_token: int,
     *         text_token_variance: int|float,
     *         per_reference_image: int,
     *         output: array<string, array<string, int>>,
     *         reasoning: array<string, array{min: int, max: int}>
     *     }
     * }  $response
     */
    public static function fromArray(array $response): self
    {
        return new self(
            currency: $response['currency'],
            unit: $response['unit'],
            rates: $response['rates'],
            tokens: $response['tokens'],
        );
    }

    /**
     * @return array{
     *     object: 'pricing',
     *     currency: string,
     *     unit: string,
     *     rates: array{
     *         input_text_tokens: string,
     *         input_image_tokens: string,
     *         output_tokens: string,
     *         reasoning_tokens: string
     *     },
     *     tokens: array{
     *         characters_per_text_token: int,
     *         text_token_variance: int|float,
     *         per_reference_image: int,
     *         output: array<string, array<string, int>>,
     *         reasoning: array<string, array{min: int, max: int}>
     *     }
     * }
     */
    public function toArray(): array
    {
        return [
            'object' => self::OBJECT,
            'currency' => $this->currency,
            'unit' => $this->unit,
            'rates' => $this->rates,
            'tokens' => $this->tokens,
        ];
    }

    /**
     * @return array{
     *     object: 'pricing',
     *     currency: string,
     *     unit: string,
     *     rates: array{
     *         input_text_tokens: string,
     *         input_image_tokens: string,
     *         output_tokens: string,
     *         reasoning_tokens: string
     *     },
     *     tokens: array{
     *         characters_per_text_token: int,
     *         text_token_variance: int|float,
     *         per_reference_image: int,
     *         output: array<string, array<string, int>>,
     *         reasoning: array<string, array{min: int, max: int}>
     *     }
     * }
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
