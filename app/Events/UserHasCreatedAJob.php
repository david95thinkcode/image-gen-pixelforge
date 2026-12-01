<?php

namespace App\Events;

use App\Models\ImageGenerationJob;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserHasCreatedAJob
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    private ImageGenerationJob $job;

    /**
     * Create a new event instance.
     */
    public function __construct(ImageGenerationJob $job)
    {
        $this->job = $job;
    }

    public function getJob(): ImageGenerationJob {
        return $this->job;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('channel-name'),
        ];
    }
}
