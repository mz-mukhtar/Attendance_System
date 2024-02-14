<?php

declare(strict_types=1);

namespace App\Domain\Dispute;

enum DisputeStatus: string
{
    case OPEN = 'OPEN';
    case RESOLVED = 'RESOLVED';
}

