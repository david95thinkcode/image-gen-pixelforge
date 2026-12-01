<?php

namespace App\Services;

use App\Models\ImageGenerationJob;

interface PixelForgeServiceContract
{
    public function submit(PixelForgeRequest $request, ImageGenerationJob $job): void;

    public function getGeneration(string $id): PixelForGenerationResponse;

    /**
     * @return list<PixelForGenerationResponse>
     */
    public function listGenerations(): array;

    public function getUsage(?string $startDate = null, ?string $endDate = null): PixelForgeUsageResponse;

    public function getPricing(): PixelForgePricingResponse;
}
