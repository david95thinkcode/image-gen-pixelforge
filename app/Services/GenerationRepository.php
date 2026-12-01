<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class GenerationRepository
{
    public static int $INPUT_REFERENCE_TOKEN = 765;

    public static float $RATE_INPUT_TEXT_TOKEN = 5.00;

    public static float $RATE_INPUT_IMAGE_TOKEN = 10.00;

    public static float $RATE_OUTPUT_TOKEN = 40.00;

    public static float $RATE_REASONING_IMAGE_TOKEN = 12.50;

    public static string $OUTPUT_QUALITY_LOW_ID = 'low';

    public static string $OUTPUT_QUALITY_MEDIUM_ID = 'medium';

    public static string $OUTPUT_QUALITY_HIGH_ID = 'high';

    public static string $OUTPUT_SIZE_SQUARE_ID = '1024x1024';

    public static string $OUTPUT_SIZE_LANDSCAPE_ID = '1536x1024';

    public static string $OUTPUT_SIZE_PORTRAIT_ID = '1024x1536';

    public function getEstimateCost(PixelForgeRequest $job): array
    {
        $referencesImages = $job->referenceImages;
        $total_cost = 0.00;

        $res = [
            'input_text_tokens' => $this->getEstimateTextCost($job->prompt),
            'input_image_tokens' => $this->getEstimateReferencesCost($referencesImages),
            'output_tokens' => $this->getEstimateOutputCost($job->quality, $job->size),
            'reasoning_tokens' => $this->getEstimeteREasoningCost($job->quality),
            'total_cost_before_markup' => 0.00,
            'total_cost' => 0.00,
        ];

        foreach ($res as $key => $value) {
            if (isset($value['cost'])) {
                $total_cost += $value['cost'];
            }
        }

        $res['total_cost_before_markup'] = $total_cost;
        $res['total_cost'] = $total_cost + ($total_cost * (25 / 100));

        return $res;
    }

    public function getCreditsRequired(float $cost): float
    {
        return round($cost, 8);
    }

    /**
     * @param  array<string, mixed>|null  $generationData
     */
    public function getActualCost(?array $generationData): ?float
    {
        $usage = $generationData['usage'] ?? null;
        $rates = $generationData['rates'] ?? null;

        if (! is_array($usage) || ! is_array($rates)) {
            return null;
        }

        $totalCost = 0.0;

        foreach ([
            'input_text_tokens',
            'input_image_tokens',
            'output_tokens',
            'reasoning_tokens',
        ] as $tokenType) {
            $tokenCount = $usage[$tokenType] ?? null;
            $rate = $rates[$tokenType] ?? null;

            if (! is_numeric($tokenCount)
                || ! is_numeric($rate)
                || (float) $tokenCount < 0
                || (float) $rate < 0
                || ! is_finite((float) $tokenCount)
                || ! is_finite((float) $rate)) {
                return null;
            }

            $totalCost += (float) $tokenCount * (float) $rate / 1_000_000;
        }

        return $totalCost;
    }

    public function getEstimeteREasoningCost(string $quality): array
    {
        $res = [
            'tokens_count' => 0, 'cost' => 0,
        ];
        $pricePerToken = self::$RATE_REASONING_IMAGE_TOKEN / 1_000_000; // Return how much one token costs
        $res['tokens_count'] = $this->predictReasonningTokenCount($quality);
        $res['cost'] = $pricePerToken * $res['tokens_count'];

        return $res;
    }

    private function predictReasonningTokenCount(string $outputQuality): int
    {

        $tokens = 0;
        switch ($outputQuality) {
            case self::$OUTPUT_QUALITY_LOW_ID:
                $tokens = random_int(0, 500);
                break;
            case self::$OUTPUT_QUALITY_MEDIUM_ID:
                $tokens = random_int(200, 2_000);
                break;
            case self::$OUTPUT_QUALITY_HIGH_ID:
                $tokens = random_int(1_000, 8_000);
                break;
            default:
                // code...
                break;
        }

        return $tokens;
    }

    public function getEstimateTextCost(string $input = ''): array
    {
        $res = ['tokens_count' => 0, 'cost' => 0];

        if (empty($input)) {
            return $res;
        }

        /**
         * Input text tokens: about one token per 4 characters of prompt (Unicode characters, not bytes), so estimate ceil(characters / 4).
         * The real count is within 15% of that.
         */
        $charCountsUnicode = mb_strlen($input, 'UTF-8');
        $tokens_count = ceil($charCountsUnicode / 4);
        $res['tokens_count'] = (int) ($tokens_count);

        $pricePerToken = self::$RATE_INPUT_TEXT_TOKEN / 1_000_000; // Return how much one token costs
        Log::debug('Price per token for text: '.$pricePerToken);
        $res['cost'] = $pricePerToken * $res['tokens_count'];

        return $res;
    }

    public function getEstimateReferencesCost(array $referencesImages = []): array
    {
        $res = ['tokens_count' => 0, 'cost' => 0, 'input_images' => count($referencesImages)];

        if (empty($referencesImages)) {
            return $res;
        }

        $pricePerToken = self::$RATE_INPUT_IMAGE_TOKEN / 1_000_000; // Returns how much one token costs
        $res['tokens_count'] = count($referencesImages) * self::$INPUT_REFERENCE_TOKEN;
        $res['cost'] = $pricePerToken * $res['tokens_count'];

        return $res;
    }

    public function getEstimateOutputCost(string $quality, string $size): array
    {
        $res = [
            'tokens_count' => 0,
            'cost' => 0,
        ];

        if (empty($quality) || empty($size)) {
            return $res;
        }

        $tokens = 0;
        switch ($quality) {
            case self::$OUTPUT_QUALITY_LOW_ID:
                $tokens = $this->getEstimateTokenByLowQuality($size);
                break;
            case self::$OUTPUT_QUALITY_MEDIUM_ID:
                $tokens = $this->getEstimateTokenByMediumQuality($size);
                break;
            case self::$OUTPUT_QUALITY_HIGH_ID:
                $tokens = $this->getEstimateTokenByHighQuality($size);
                break;

            default:
                // code...
                break;
        }
        $res['tokens_count'] = $tokens;

        $pricePerToken = self::$RATE_OUTPUT_TOKEN / 1000000; // Return how much one token costs
        $res['cost'] = $pricePerToken * $res['tokens_count'];

        return $res;
    }

    private function getEstimateTokenByLowQuality(string $size)
    {
        $res = 0;
        switch ($size) {
            case self::$OUTPUT_SIZE_SQUARE_ID:
                $res = 280;
                break;
            case self::$OUTPUT_SIZE_LANDSCAPE_ID:
                $res = 420;
                break;
            case self::$OUTPUT_SIZE_PORTRAIT_ID:
                $res = 480;
                break;

            default:
                // code...
                break;
        }

        return $res;
    }

    private function getEstimateTokenByMediumQuality(string $size)
    {
        $res = 0;
        switch ($size) {
            case self::$OUTPUT_SIZE_SQUARE_ID:
                $res = 1100;
                break;
            case self::$OUTPUT_SIZE_LANDSCAPE_ID:
                $res = 1650;
                break;
            case self::$OUTPUT_SIZE_PORTRAIT_ID:
                $res = 1650;
                break;

            default:
                // code...
                break;
        }

        return $res;
    }

    private function getEstimateTokenByHighQuality(string $size)
    {
        $res = 0;
        switch ($size) {
            case self::$OUTPUT_SIZE_SQUARE_ID:
                $res = 4300;
                break;
            case self::$OUTPUT_SIZE_LANDSCAPE_ID:
                $res = 6450;
                break;
            case self::$OUTPUT_SIZE_PORTRAIT_ID:
                $res = 6450;
                break;

            default:
                // code...
                break;
        }

        return $res;
    }
}
