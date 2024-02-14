<?php

declare(strict_types=1);

namespace App\Domain\Audit;

enum AuditType: string
{
    case USER_ACTION = 'USER_ACTION';
    case SYSTEM_EVENT = 'SYSTEM_EVENT';
}

