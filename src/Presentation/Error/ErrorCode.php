<?php

declare(strict_types=1);

namespace App\Presentation\Error;

enum ErrorCode: string
{
    // Authentication errors (401)
    case AUTH_REQUIRED = 'AUTH_REQUIRED';
    case AUTH_INVALID = 'AUTH_INVALID';
    case AUTH_EXPIRED = 'AUTH_EXPIRED';
    case TOKEN_EXPIRED = 'TOKEN_EXPIRED';
    case TOKEN_INVALID = 'TOKEN_INVALID';
    case TOKEN_MISSING = 'TOKEN_MISSING';
    case USER_DEACTIVATED = 'USER_DEACTIVATED';

    // Authorization errors (403)
    case FORBIDDEN = 'FORBIDDEN';
    case INSUFFICIENT_PERMISSIONS = 'INSUFFICIENT_PERMISSIONS';

    // Validation errors (422)
    case VALIDATION_ERROR = 'VALIDATION_ERROR';
    case SESSION_LOCKED = 'SESSION_LOCKED';
    case ATTENDANCE_WINDOW_CLOSED = 'ATTENDANCE_WINDOW_CLOSED';

    // Business logic errors (400/409)
    case BAD_REQUEST = 'BAD_REQUEST';
    case DISPUTE_ALREADY_RESOLVED = 'DISPUTE_ALREADY_RESOLVED';
    case DISPUTE_CANNOT_BE_CREATED = 'DISPUTE_CANNOT_BE_CREATED';
    case CONFLICT = 'CONFLICT';
    case DUPLICATE_ENTITY = 'DUPLICATE_ENTITY';

    // Not found errors (404)
    case NOT_FOUND = 'NOT_FOUND';

    // System errors (500)
    case INTERNAL_ERROR = 'INTERNAL_ERROR';
}

