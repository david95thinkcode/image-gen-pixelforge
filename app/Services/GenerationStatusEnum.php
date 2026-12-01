<?php

declare(strict_types=1);

namespace App\Services;

enum GenerationStatusEnum: string
{
    case PENDING = 'PENDING';
    case IN_PROGRESS = 'IN_PROGRESS';
    case SUCCESS = 'SUCCESS';
    case FAILURE = 'FAILURE';
}
