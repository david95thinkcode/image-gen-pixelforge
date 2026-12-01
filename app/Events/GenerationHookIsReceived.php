<?php

namespace App\Events;

use App\Models\ImageGenerationJob;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerationHookIsReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public ImageGenerationJob $job;

    public array $snapshot;

    public ?float $actualCost;

    /**
     * Create a new event instance.
     */
    public function __construct(ImageGenerationJob $job, ?float $actualCost = null)
    {
        $this->job = $job;
        $this->actualCost = $actualCost;

        // Creating a snapshot to prevents agains serialization errors
        $this->snapshot = $job->toArray();
        Log::debug('GenerationHookIsReceived class instantiated snapshot ', ['data' => $this->snapshot]);
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->job->user_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'image-job.updated';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->snapshot['id'] ?? null,
            'image_url' => $this->snapshot['image_url'] ?? null,
            'status' => $this->snapshot['status'] ?? null,
            'updated_at' => $this->snapshot['updated_at'] ?? null,
            'cost' => $this->actualCost,
        ];
    }
}
