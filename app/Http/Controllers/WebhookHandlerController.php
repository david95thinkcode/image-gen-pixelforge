<?php

namespace App\Http\Controllers;

use App\Events\GenerationHookIsReceived;
use App\Models\ImageGenerationJob;
use App\Models\User;
use App\Services\GenerationRepository;
use App\Services\GenerationStatusEnum;
use App\Services\PixelForgeGenerationStatusEnum;
use App\Services\PixelForgeWebhookPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WebhookHandlerController extends Controller
{
    public function __construct(private GenerationRepository $repository) {
        //
    }
    
    public function __invoke(Request $request): JsonResponse {
        // Quick logging 😄
        Log::debug('Webhook response ', ['body' => $request->all(), 'headers' => $request->header()]);

        // Validate request
        $this->validateHeaderSignature($request);
        $payload = $this->validateWebhook($request);
        if ($payload instanceof JsonResponse) return $payload;

        $job = ImageGenerationJob::find($payload->generation->metadata['job_id']);

        if ($job == null) {
            return response()->json([
                'message' => 'The referenced image generation job was not found.',
                'code' => 'err_030',
            ], 404);
        }
        $terminalStatuses = [GenerationStatusEnum::SUCCESS->value,
            GenerationStatusEnum::FAILURE->value];
        $generationStatus = $this->resolveGenerationStatus($payload);
        $status = $generationStatus['status'];
        $actualCost = $generationStatus['actualCost'];

        $job = DB::transaction(function () use (
            $job, $payload, $status, $actualCost, $terminalStatuses): ?ImageGenerationJob {
            $job = ImageGenerationJob::query()
                ->lockForUpdate()
                ->findOrFail($job->id);

            if (in_array(strtoupper($job->status), $terminalStatuses, true)) {
                return null;
            }

            $job->status = $status;
            if ($status === GenerationStatusEnum::SUCCESS->value) {
                $job->image_url = $payload->generation->imageUrl;
            } else if ($status === GenerationStatusEnum::FAILURE->value) {
                $user = User::query()->lockForUpdate()->findOrFail($job->user_id);
                $user->credits_balance = round(
                    $user->credits_balance + $job->reserved_credits,
                    8,
                );
                $user->saveOrFail();
            }
            if (in_array($status, $terminalStatuses, true)) {
                $job->reserved_credits = 0;
            }

            // Storing generation details if needed
            $details = $job->generationDetails()->latest('id')->first()
                ?? $job->generationDetails()->make();
            $usage = $payload->generation->usage;
            $details->raw_data = $payload->generation->toArray();
            $details->actual_cost = $actualCost;
            $details->input_text_tokens = $usage['input_text_tokens'] ?? null;
            $details->input_image_tokens = $usage['input_image_tokens'] ?? null;
            $details->output_tokens = $usage['output_tokens'] ?? null;
            $details->reasoning_tokens = $usage['reasoning_tokens'] ?? null;
            $details->saveOrFail();

            $job->saveOrFail();

            return $job;
        });

        if ($job === null) {
            return response()->json(['message' => 'Received. No changes!', 'code' => 200]);
        }

        GenerationHookIsReceived::dispatch($job,
            $status === GenerationStatusEnum::FAILURE->value ? 0.0 : $actualCost,
        );

        Log::info('PixelForge image generation job updated', [
            'job_id' => $job->getKey(), 'status' => $job->status,
        ]);

        return response()->json(['message' => 'Webhook received successfully', 'code' => 200]);
    }

    private function validateHeaderSignature(Request $request): array
    {
        Log::debug("Validating header signature for the webhook", [
            'header' => $request->header('Pixelforge-Signature'),
        ]);

        // Verify against the raw body, before any JSON decoding.
        $payload = $request->getContent();
        $signature = [];

        foreach (explode(',', (string) $request->header('Pixelforge-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $signature[$key] = $value;
        }

        $timestamp = (int) ($signature['t'] ?? 0);
        $expected = hash_hmac('sha256', "{$timestamp}.{$payload}", config('services.pixelforge.secret'));

        if (! hash_equals($expected, $signature['v1'] ?? '') || abs(time() - $timestamp) > 300) {
            Log::warning('Invalid Pixelforge signature for webhook', [
                'expected' => $expected,
                'received' => $signature['v1'] ?? '',
                'timestamp' => $timestamp,
                'current_time' => time(),
            ]);
            abort(400, 'Invalid Pixelforge signature.');
        }

        Log::debug('Pixelforge signature validated successfully');
        $event = json_decode($payload, true);

        return $event;
    }

    /**
     * @return array{status: string, actualCost: ?float}
     */
    private function resolveGenerationStatus(PixelForgeWebhookPayload $payload): array {
        $generationStatus = strtolower($payload->generation->status);

        if ($generationStatus === PixelForgeGenerationStatusEnum::SUCCEEDED->value) {
            return [
                'status' => GenerationStatusEnum::SUCCESS->value,
                'actualCost' => $this->repository->getActualCost($payload->generation->toArray()),
            ];
        }

        if ($generationStatus === PixelForgeGenerationStatusEnum::FAILED->value) {
            return [
                'status' => GenerationStatusEnum::FAILURE->value,
                'actualCost' => null,
            ];
        }

        if ($generationStatus === PixelForgeGenerationStatusEnum::PROCESSING->value) {
            return [
                'status' => GenerationStatusEnum::IN_PROGRESS->value,
                'actualCost' => null,
            ];
        }

        abort(400, 'Webhook received; generation status is unknown. : '.$payload->generation->status);
    }

    private function validatePayload(Request $request): PixelForgeWebhookPayload
    {
        $validatedPayload = Validator::make($request->json()->all(), [
            'id' => ['required', 'string'],
            'object' => ['required', 'string'],
            'type' => ['required', 'string'],
            'created_at' => ['string'],
            'data' => ['required', 'array'],
            'data.object' => ['array'],
            'data.object.id' => ['string'],
            'data.object.object' => ['string'],
            'data.object.status' => ['string'],
            'data.object.prompt' => ['string'],
            'data.object.size' => ['string'],
            'data.object.quality' => ['string'],
            'data.object.reference_images' => ['present', 'array'],
            'data.object.reference_images.*' => ['string'],
            'data.object.metadata' => ['required', 'array'],
            'data.object.metadata.job_id' => ['string'],
            'data.object.image_url' => ['required_if:data.object.status,succeeded', 'present', 'nullable', 'url'],
            'data.object.image_url_expires_at' => ['present', 'nullable', 'string'],
            'data.object.usage' => ['present', 'nullable', 'array'],
            'data.object.rates' => ['array'],
            'data.object.rates.input_text_tokens' => ['string'],
            'data.object.rates.input_image_tokens' => ['string'],
            'data.object.rates.output_tokens' => ['string'],
            'data.object.rates.reasoning_tokens' => ['string'],
            'data.object.error' => ['present', 'nullable', 'array'],
            'data.object.created_at' => ['string'],
            'data.object.started_at' => ['present', 'nullable', 'string'],
            'data.object.completed_at' => ['present', 'nullable', 'string'],
        ])->validate();

        return PixelForgeWebhookPayload::fromArray($validatedPayload);
    }

    private function validateWebhook(Request $request): PixelForgeWebhookPayload|JsonResponse
    {
        try {
            $payload = $this->validatePayload($request);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => 'Invalid webhook payload.',
                'errors' => $exception->errors(),
            ], 422);
        }

        Log::info('Received PixelForge webhook', [
            'event_id' => $payload->id,
            'event_type' => $payload->type,
        ]);

        if ($payload->object !== 'event') {
            return response()->json([
                'message' => 'Received! event not supported!',
                'code' => 'suc_010',
            ]);
        }

        if ($payload->generation->object !== 'generation') {
            return response()->json([
                'message' => 'Received! object not supported!',
                'code' => 'suc_021',
            ]);
        }

        return $payload;
    }
}
