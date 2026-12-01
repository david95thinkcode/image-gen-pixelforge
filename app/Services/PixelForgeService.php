<?php

namespace App\Services;

use App\Models\ImageGenerationJob;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Override;
use UnexpectedValueException;

class PixelForgeService implements PixelForgeServiceContract
{
    private Client $client;

    public function __construct(Client $guzzleClient)
    {
        $this->client = $guzzleClient;
    }

    #[Override]
    public function submit(PixelForgeRequest $request, ImageGenerationJob $job): void
    {
        Log::debug('Submitting request', [
            'data' => $request->toArray(),
            'job_id' => $job->getKey(),
        ]);

        try {
            $response = $this->client->post('generations', [
                'json' => $request->toArray(),
                'headers' => [
                    'Idempotency-Key' => $job->id,
                ],
            ]);
        } catch (ResponseException $exception) {
            $errorResponse = $exception->getResponse();

            Log::warning('PixelForge request failed', [
                'job_id' => $job->getKey(),
                'status_code' => $errorResponse->getStatusCode(),
                'body' => (string) $errorResponse->getBody(),
            ]);

            throw $exception;
        }

        $responseBody = (string) $response->getBody();

        Log::info('PixelForge response', [
            'job_id' => $job->getKey(),
            'status_code' => $response->getStatusCode(),
            'body' => $responseBody,
        ]);

        $responseData = json_decode($responseBody, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($responseData)) {
            throw new UnexpectedValueException('PixelForge returned an invalid response payload.');
        }

        $this->assertValidResponseData($responseData);

        $generationResponse = PixelForGenerationResponse::fromArray($responseData);

        DB::transaction(function () use ($job, $generationResponse, $responseData): void {
            if (! $job->update(['gen_id' => $generationResponse->id])) {
                throw new \RuntimeException('Unable to save the PixelForge generation ID.');
            }

            $job->generationDetails()->create([
                'raw_data' => $responseData,
            ]);
        });

    }

    #[Override]
    public function getGeneration(string $id): PixelForGenerationResponse
    {
        try {
            $response = $this->client->get('generations/'.rawurlencode($id));
        } catch (ResponseException $exception) {
            $this->throwApiException($exception, [
                'generation_id' => $id,
            ]);
        }

        $responseBody = (string) $response->getBody();

        Log::info('PixelForge generation response', [
            'generation_id' => $id,
            'status_code' => $response->getStatusCode(),
            'body' => $responseBody,
        ]);

        $responseData = json_decode($responseBody, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($responseData)) {
            throw new UnexpectedValueException('PixelForge returned an invalid response payload.');
        }

        $this->assertValidResponseData($responseData);

        return PixelForGenerationResponse::fromArray($responseData);
    }

    /**
     * @return list<PixelForGenerationResponse>
     */
    #[Override]
    public function listGenerations(): array
    {
        try {
            $response = $this->client->get('generations');
        } catch (ResponseException $exception) {
            $this->throwApiException($exception, [
                'endpoint' => 'generations',
            ]);
        }

        $responseBody = (string) $response->getBody();

        Log::info('PixelForge generations response', [
            'status_code' => $response->getStatusCode(),
            'body' => $responseBody,
        ]);

        $responseData = json_decode($responseBody, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($responseData)
            || ! isset($responseData['data'])
            || ! is_array($responseData['data'])
            || ! array_is_list($responseData['data'])) {
            throw new UnexpectedValueException('PixelForge returned an invalid response payload.');
        }

        $generations = [];

        foreach ($responseData['data'] as $generationData) {
            if (! is_array($generationData)) {
                throw new UnexpectedValueException('PixelForge returned an invalid response payload.');
            }

            $this->assertValidResponseData($generationData);
            $generations[] = PixelForGenerationResponse::fromArray($generationData);
        }

        return $generations;
    }

    #[Override]
    public function getUsage(?string $startDate = null, ?string $endDate = null): PixelForgeUsageResponse
    {
        $query = array_filter([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ], static fn (?string $date): bool => $date !== null);

        try {
            $response = $this->client->get('usage', [
                'query' => $query,
            ]);
        } catch (ResponseException $exception) {
            $this->throwApiException($exception, [
                'endpoint' => 'usage',
            ]);
        }

        $responseBody = (string) $response->getBody();

        Log::info('PixelForge usage response', [
            'status_code' => $response->getStatusCode(),
            'body' => $responseBody,
        ]);

        $responseData = json_decode($responseBody, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($responseData)) {
            throw new UnexpectedValueException('PixelForge returned an invalid usage response payload.');
        }

        $this->assertValidUsageResponseData($responseData);

        return PixelForgeUsageResponse::fromArray($responseData);
    }

    #[Override]
    public function getPricing(): PixelForgePricingResponse
    {
        try {
            $response = $this->client->get('pricing');
        } catch (ResponseException $exception) {
            $this->throwApiException($exception, [
                'endpoint' => 'pricing',
            ]);
        }

        $responseBody = (string) $response->getBody();

        Log::info('PixelForge pricing response', [
            'status_code' => $response->getStatusCode(),
            'body' => $responseBody,
        ]);

        $responseData = json_decode($responseBody, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($responseData)) {
            throw new UnexpectedValueException('PixelForge returned an invalid pricing response payload.');
        }

        $this->assertValidPricingResponseData($responseData);

        return PixelForgePricingResponse::fromArray($responseData);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function throwApiException(ResponseException $exception, array $context): never
    {
        $response = $exception->getResponse();
        $responseBody = (string) $response->getBody();

        Log::warning('PixelForge request failed', $context + [
            'status_code' => $response->getStatusCode(),
            'body' => $responseBody,
        ]);

        throw new PixelForgeApiException(
            statusCode: $response->getStatusCode(),
            responseBody: $responseBody,
            previous: $exception,
        );
    }

    /**
     * @param  array<array-key, mixed>  $responseData
     *
     * @phpstan-assert array{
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
     * } $responseData
     */
    private function assertValidResponseData(array $responseData): void
    {
        $default_message = 'PixelForge returned an invalid response payload.';
        foreach (['id', 'object', 'status', 'prompt', 'size', 'quality', 'created_at'] as $field) {
            if (! isset($responseData[$field]) || ! is_string($responseData[$field])) {
                throw new UnexpectedValueException($default_message);
            }
        }

        foreach (['image_url', 'image_url_expires_at', 'started_at', 'completed_at'] as $field) {
            if (! array_key_exists($field, $responseData)
                || ($responseData[$field] !== null && ! is_string($responseData[$field]))) {
                throw new UnexpectedValueException($default_message);
            }
        }

        $referenceImages = $responseData['reference_images'] ?? null;

        if (! is_array($referenceImages) || ! array_is_list($referenceImages)) {
            throw new UnexpectedValueException($default_message);
        }

        foreach ($referenceImages as $referenceImage) {
            if (! is_string($referenceImage)) {
                throw new UnexpectedValueException($default_message);
            }
        }

        $metadata = $responseData['metadata'] ?? null;

        if (! is_array($metadata)) {
            throw new UnexpectedValueException($default_message);
        }

        foreach ($metadata as $key => $value) {
            if (! is_string($key) || (! is_scalar($value) && $value !== null)) {
                throw new UnexpectedValueException($default_message);
            }
        }

        if (! array_key_exists('usage', $responseData)
            || ($responseData['usage'] !== null && ! is_array($responseData['usage']))) {
            throw new UnexpectedValueException($default_message);
        }

        $rates = $responseData['rates'] ?? null;

        if (! is_array($rates)
            || ! isset(
                $rates['input_text_tokens'],
                $rates['input_image_tokens'],
                $rates['output_tokens'],
                $rates['reasoning_tokens'],
            )
            || ! is_string($rates['input_text_tokens'])
            || ! is_string($rates['input_image_tokens'])
            || ! is_string($rates['output_tokens'])
            || ! is_string($rates['reasoning_tokens'])) {
            throw new UnexpectedValueException($default_message);
        }

        if (! array_key_exists('error', $responseData)
            || ($responseData['error'] !== null && ! is_array($responseData['error']))) {
            throw new UnexpectedValueException($default_message);
        }
    }

    /**
     * @param  array<array-key, mixed>  $responseData
     *
     * @phpstan-assert array{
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
     * } $responseData
     */
    private function assertValidUsageResponseData(array $responseData): void
    {
        if (($responseData['object'] ?? null) !== 'usage'
            || ! is_string($responseData['start_date'] ?? null)
            || ! is_string($responseData['end_date'] ?? null)
            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $responseData['start_date'])
            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $responseData['end_date'])
            || ! isset($responseData['data'])
            || ! is_array($responseData['data'])
            || ! array_is_list($responseData['data'])
            || ! isset($responseData['total'])
            || ! is_array($responseData['total'])) {
            throw new UnexpectedValueException('PixelForge returned an invalid usage response payload.');
        }

        foreach ($responseData['data'] as $usageData) {
            if (! is_array($usageData)
                || ! is_string($usageData['date'] ?? null)
                || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $usageData['date'])
                || ! $this->hasValidUsageTotals($usageData)) {
                throw new UnexpectedValueException('PixelForge returned an invalid usage response payload.');
            }
        }

        if (! $this->hasValidUsageTotals($responseData['total'])) {
            throw new UnexpectedValueException('PixelForge returned an invalid usage response payload.');
        }
    }

    /**
     * @param  array<array-key, mixed>  $usageData
     */
    private function hasValidUsageTotals(array $usageData): bool
    {
        foreach ([
            'generations',
            'input_text_tokens',
            'input_image_tokens',
            'output_tokens',
            'reasoning_tokens',
        ] as $field) {
            if (! is_int($usageData[$field] ?? null) || $usageData[$field] < 0) {
                return false;
            }
        }

        return is_string($usageData['cost_usd'] ?? null)
            && preg_match('/^\d+\.\d{9}$/D', $usageData['cost_usd']) === 1;
    }

    /**
     * @param  array<array-key, mixed>  $responseData
     *
     * @phpstan-assert array{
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
     * } $responseData
     */
    private function assertValidPricingResponseData(array $responseData): void
    {
        if (($responseData['object'] ?? null) !== PixelForgePricingResponse::OBJECT
            || ! is_string($responseData['currency'] ?? null)
            || ! is_string($responseData['unit'] ?? null)
            || ! isset($responseData['rates'])
            || ! is_array($responseData['rates'])
            || ! isset($responseData['tokens'])
            || ! is_array($responseData['tokens'])) {
            throw new UnexpectedValueException('PixelForge returned an invalid pricing response payload.');
        }

        $rates = $responseData['rates'];

        foreach ([
            'input_text_tokens',
            'input_image_tokens',
            'output_tokens',
            'reasoning_tokens',
        ] as $rateName) {
            if (! is_string($rates[$rateName] ?? null)) {
                throw new UnexpectedValueException('PixelForge returned an invalid pricing response payload.');
            }
        }

        $tokens = $responseData['tokens'];

        if (! is_int($tokens['characters_per_text_token'] ?? null)
            || $tokens['characters_per_text_token'] <= 0
            || (! is_int($tokens['text_token_variance'] ?? null)
                && ! is_float($tokens['text_token_variance'] ?? null))
            || $tokens['text_token_variance'] < 0
            || ! is_int($tokens['per_reference_image'] ?? null)
            || $tokens['per_reference_image'] < 0
            || ! isset($tokens['output'])
            || ! is_array($tokens['output'])
            || $tokens['output'] === []
            || ! isset($tokens['reasoning'])
            || ! is_array($tokens['reasoning'])
            || $tokens['reasoning'] === []) {
            throw new UnexpectedValueException('PixelForge returned an invalid pricing response payload.');
        }

        foreach ($tokens['output'] as $quality => $sizes) {
            if (! is_string($quality) || $quality === '' || ! is_array($sizes) || $sizes === []) {
                throw new UnexpectedValueException('PixelForge returned an invalid pricing response payload.');
            }

            foreach ($sizes as $size => $tokenCount) {
                if (! is_string($size) || $size === '' || ! is_int($tokenCount) || $tokenCount < 0) {
                    throw new UnexpectedValueException('PixelForge returned an invalid pricing response payload.');
                }
            }
        }

        foreach ($tokens['reasoning'] as $quality => $range) {
            if (! is_string($quality)
                || $quality === ''
                || ! is_array($range)
                || ! is_int($range['min'] ?? null)
                || ! is_int($range['max'] ?? null)
                || $range['min'] < 0
                || $range['max'] < $range['min']) {
                throw new UnexpectedValueException('PixelForge returned an invalid pricing response payload.');
            }
        }
    }
}
