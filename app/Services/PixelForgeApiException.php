<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Throwable;

final class PixelForgeApiException extends RuntimeException
{
    public function __construct(
        public readonly int $statusCode,
        public readonly string $responseBody,
        Throwable $previous,
    ) {
        parent::__construct(
            self::messageFromResponse($responseBody, $previous->getMessage()),
            $statusCode,
            $previous,
        );
    }

    private static function messageFromResponse(string $responseBody, string $fallback): string
    {
        $responseData = json_decode($responseBody, true);

        if (is_array($responseData)) {
            $error = $responseData['error'] ?? null;

            if (is_array($error) && is_string($error['message'] ?? null) && trim($error['message']) !== '') {
                return $error['message'];
            }

            if (is_string($error) && trim($error) !== '') {
                return $error;
            }

            if (is_string($responseData['message'] ?? null) && trim($responseData['message']) !== '') {
                return $responseData['message'];
            }
        }

        return trim($responseBody) !== '' ? trim($responseBody) : $fallback;
    }
}
