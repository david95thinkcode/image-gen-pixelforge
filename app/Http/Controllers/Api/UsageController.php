<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GetUsageRequest;
use App\Models\ImageGenerationJob;
use App\Services\GenerationRepository;
use App\Services\PixelForgeApiException;
use App\Services\PixelForgeRequest;
use App\Services\PixelForgeServiceContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Attributes\Controllers\Middleware;

#[Middleware('auth')]
class UsageController extends Controller
{
    public function __construct(
        private PixelForgeServiceContract $pixelForgeService,
        private GenerationRepository $generationRepository) {}

    public function getUsage(GetUsageRequest $request): JsonResponse|Response
    {
        $validated = $request->validated();

        try {
            $usage = $this->pixelForgeService->getUsage(
                startDate: $validated['start_date'] ?? null,
                endDate: $validated['end_date'] ?? null,
            );

            return response()->json($usage);
        } catch (PixelForgeApiException $exception) {
            return response($exception->responseBody, $exception->statusCode)
                ->header('Content-Type', 'application/json');
        }
    }

    public function history(Request $request): JsonResponse
    {
        $jobs = ImageGenerationJob::query()
            ->where('user_id', $request->user()->id)
            ->with('generationDetails')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        $jobs->through(
            fn (ImageGenerationJob $job): array => $this->historyItem($job)
        );

        return response()->json([
            'data' => $jobs->items(),
            'meta' => [
                'current_page' => $jobs->currentPage(),
                'last_page' => $jobs->lastPage(),
                'per_page' => $jobs->perPage(),
                'total' => $jobs->total(),
                'from' => $jobs->firstItem(),
                'to' => $jobs->lastItem(),
            ],
        ]);
    }

    public function historyDetails(string $id): JsonResponse
    {
        $job = ImageGenerationJob::query()
            // ->where('user_id', $request->user()->getAuthIdentifier())
            ->with('generationDetails')
            ->findOrFail($id);

        $item = $this->historyItem($job);
        $details = $job->generationDetails->sortByDesc('id')->first();
        $rawData = $details?->raw_data;
        $item['usage'] = null;

        if (is_array($rawData) && isset($rawData['usage']) && is_array($rawData['usage'])) {
            $item['usage'] = $rawData['usage'];
        }

        return response()->json(['data' => $item]);
    }

    /**
     * @return array<string, mixed>
     */
    private function historyItem(ImageGenerationJob $job): array
    {
        $details = $job->generationDetails->sortByDesc('id')->first();
        $rawData = $details?->raw_data;
        $status = strtolower($job->status);
        $actual_cost = 0.0;

        if (! in_array($status, ['failure', 'failed', 'error'], true)) {
            if (! is_null($details?->actual_cost)) {
                $actual_cost = (float) $details->actual_cost;
            } else {
                $actual_cost = $this->generationRepository->getActualCost(is_array($rawData) ? $rawData : null);
            }
        }
        $estimateCostDetails = $job->estimated_usage;
        if ($estimateCostDetails === null) {
            $estimateCostDetails = $this
                ->generationRepository
                ->getEstimateCost(PixelForgeRequest::fromImageGenerationJob($job));
        }
        $estimatedCost = $job->estimated_cost ?? (float) $estimateCostDetails['total_cost'];
        $estimateCostDetails['total_cost'] = $estimatedCost;

        return [
            'id' => $job->id,
            'title' => $job->prompt,
            'status' => $job->status,
            'image_url' => $job->image_url,
            'time' => $job->created_at,
            'updated_at' => $job->updated_at,
            'size' => $job->size,
            'quality' => $job->quality,
            'actual_cost' => $actual_cost,
            'estimated_cost' => $estimatedCost,
            'estimated_usage' => $estimateCostDetails,
        ];
    }
}
