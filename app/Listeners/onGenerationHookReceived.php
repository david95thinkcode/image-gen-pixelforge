<?php

namespace App\Listeners;

use App\Events\GenerationHookIsReceived;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class onGenerationHookReceived
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(GenerationHookIsReceived $event): void
    {
        //
    }
}
