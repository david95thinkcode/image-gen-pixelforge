<?php

namespace App\Http\Controllers\Api;

use App\Events\UserHasCreatedAJob;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImageGeneration\CreateImageRequest;
use App\Http\Resources\ImageGenerationDetailsResource;
use App\Http\Resources\ImageGenerationItemResourceCollection;
use App\Models\GenerationDetails;
use App\Models\ImageGenerationJob;
use App\Models\User;
use App\Services\GenerationRepository;
use App\Services\GenerationStatusEnum;
use App\Services\PixelForgeApiException;
use App\Services\PixelForgeRequest;
use App\Services\PixelForgeServiceContract;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

#[Middleware('auth')]
class ImageGenerationController extends Controller
{
    private static string $DEFAULT_SIZE = '1024x1024';

    private static string $DEFAULT_QUALITY = 'low';

    public function __construct(private GenerationRepository $repository)
    {
        //
    }

    public function index()
    {
        $jobs = ImageGenerationJob::where('user_id', Auth::user()->id)
            ->where('is_active', true)
            ->orderByDesc('updated_at')
            ->get();

        return new ImageGenerationItemResourceCollection($jobs);
    }

    public function store(CreateImageRequest $request)
    {
        $user = Auth::user();

        return DB::transaction(function () use ($request, $user) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $referenceImages = $request->validated('reference_images', []);
            $size = $request->input('size', self::$DEFAULT_SIZE);
            $quality = $request->input('quality', self::$DEFAULT_QUALITY);
            $estimate = $this->repository->getEstimateCost(new PixelForgeRequest(
                $request->prompt,
                $size,
                $quality,
                $referenceImages,
                [],
            ));
            $estimatedCost = round((float) $estimate['total_cost'], 9);
            $estimate['total_cost'] = $estimatedCost;
            $creditsRequired = $this->repository->getCreditsRequired(
                $estimatedCost,
            );

            if ($user->credits_balance < $creditsRequired) {
                return response()->json([
                    'message' => 'You do not have enough credits to generate this image.',
                    'credits_required' => $creditsRequired,
                    'credits_balance' => $user->credits_balance,
                ], 402);
            }

            $user->credits_balance = round($user->credits_balance - $creditsRequired, 8);
            $user->saveOrFail();

            $job = ImageGenerationJob::create([
                'user_id' => $user->id,
                'prompt' => $request->prompt,
                'size' => $size,
                'quality' => $quality,
                'status' => GenerationStatusEnum::PENDING->value,
                'is_active' => true,
                'image_url' => null,
                'gen_id' => null,
                'reserved_credits' => $creditsRequired,
                'estimated_cost' => $estimatedCost,
                'estimated_usage' => $estimate,
                'reference_images' => $referenceImages === []
                    ? null
                    : implode(',', $referenceImages),
                'metadata' => null,
            ]);

            UserHasCreatedAJob::dispatch($job);

            return new JsonResource([
                'id' => $job->id,
                'title' => substr($job->prompt, 0, 70),
                'is_active' => $job->is_active,
                'time' => Carbon::parse($job->created_at),
                'image_url' => $job->image_url,
                'channel' => $job->id,
                'status' => $job->status,
                'prompt' => $request->prompt,
                'cost' => number_format((float) $job->estimated_cost, 9, '.', ''),
            ]);
        });

    }

    public function show(string $id, PixelForgeServiceContract $pixelForgeService)
    {
        $job = ImageGenerationJob::where('user_id', Auth::id())
            ->with('generationDetails')
            ->findOrFail($id);
        $details = $job->generationDetails->sortByDesc('id')->first();

        if ($details?->actual_cost === null
            && $job->gen_id !== null
            && in_array(strtoupper($job->status), ['SUCCESS', 'SUCCEEDED', 'COMPLETED'], true)) {
            try {
                $generation = $pixelForgeService->getGeneration($job->gen_id);
            } catch (PixelForgeApiException $exception) {
                return response($exception->responseBody, $exception->statusCode)
                    ->header('Content-Type', 'application/json');
            }

            $actualCost = $this->repository->getActualCost($generation->toArray());

            if ($actualCost !== null) {
                $details = DB::transaction(function () use ($job, $actualCost): GenerationDetails {
                    $details = $job->generationDetails()
                        ->latest('id')
                        ->lockForUpdate()
                        ->first() ?? $job->generationDetails()->make();

                    if ($details->actual_cost === null) {
                        $details->actual_cost = $actualCost;
                        $details->saveOrFail();
                    }

                    return $details;
                });
            }
        }

        $estimatedCost = $job->estimated_cost;
        if ($estimatedCost === null) {
            $estimate = $this->repository->getEstimateCost(
                PixelForgeRequest::fromImageGenerationJob($job),
            );
            $estimatedCost = (float) $estimate['total_cost'];
        }

        $job->setAttribute('estimated_cost', $estimatedCost);
        $job->setAttribute(
            'actual_cost',
            $details?->actual_cost === null ? null : (float) $details->actual_cost,
        );

        return new ImageGenerationDetailsResource($job);
    }

    public function getGenerationEstimate(CreateImageRequest $request)
    {
        $res = [];

        $data = new PixelForgeRequest(
            $request->prompt,
            $request->input('size', self::$DEFAULT_SIZE),
            $request->input('quality', self::$DEFAULT_QUALITY),
            $request->validated('reference_images', []),
            [],
        );

        $res = $this->repository->getEstimateCost($data);
        $creditsRequired = $this->repository->getCreditsRequired(
            (float) $res['total_cost'],
        );
        $creditsBalance = User::query()
            ->findOrFail(Auth::id())
            ->credits_balance;
        $res['credits_required'] = $creditsRequired;
        $res['credits_balance'] = $creditsBalance;
        $res['can_afford'] = $creditsBalance >= $creditsRequired;

        return response()->json([
            'data' => $res,
            'message' => 'This is an estimation. The real cost will be provided after successful generation.
            Failed generation is not billed',
        ]);
    }
}
