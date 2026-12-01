<?php

namespace App\Services;

enum PixelForgeGenerationStatusEnum: string {
    
    case QUEUED = 'queued';
    case PROCESSING = 'processing';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';

}