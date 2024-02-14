<?php

declare(strict_types=1);

namespace App\Presentation\Error;

use App\Application\Exception\AttendanceWindowClosedException;
use App\Application\Exception\DisputeAlreadyResolvedException;
use App\Application\Exception\DisputeCannotBeCreatedException;
use App\Application\Exception\DuplicateEntityException;
use App\Application\Exception\ScheduleConflictException;
use App\Application\Exception\SessionLockedException;
use App\Application\Exception\TokenExpiredException;
use App\Application\Exception\TokenInvalidException;
use App\Application\Exception\UnauthorizedScopeException;
use App\Application\Exception\UserDeactivatedException;
use App\Presentation\Exception\ValidationException as PresentationValidationException;
use App\Presentation\Exceptions\ForbiddenException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Maps exceptions to HTTP status codes and error codes.
 */
final class ExceptionMapper
{
    /**
     * Map an exception to HTTP status code and error code.
     *
     * @return array{0: int, 1: ErrorCode, 2: string}
     */
    public function map(Throwable $exception): array
    {
        return match (true) {
            // Authentication errors (401)
            $exception instanceof TokenExpiredException => [
                401,
                ErrorCode::TOKEN_EXPIRED,
                $exception->getMessage() ?: 'Token has expired. Please log in again.',
            ],
            $exception instanceof TokenInvalidException => [
                401,
                ErrorCode::TOKEN_INVALID,
                $exception->getMessage() ?: 'Invalid token. Please log in again.',
            ],
            $exception instanceof UserDeactivatedException => [
                401,
                ErrorCode::USER_DEACTIVATED,
                $exception->getMessage() ?: 'User account is not active. Please contact support.',
            ],

            // Authorization errors (403)
            $exception instanceof ForbiddenException => [
                403,
                ErrorCode::FORBIDDEN,
                'Access denied.',
            ],
            $exception instanceof UnauthorizedScopeException => [
                403,
                ErrorCode::INSUFFICIENT_PERMISSIONS,
                $exception->getMessage() ?: 'Operation outside assigned scope.',
            ],

            // Validation/Business rule violations (422)
            $exception instanceof PresentationValidationException => [
                422,
                ErrorCode::VALIDATION_ERROR,
                $exception->getCombinedMessage() ?: 'Validation failed.',
            ],
            $exception instanceof SessionLockedException => [
                422,
                ErrorCode::SESSION_LOCKED,
                $exception->getMessage() ?: 'Attendance session is locked.',
            ],
            $exception instanceof AttendanceWindowClosedException => [
                422,
                ErrorCode::ATTENDANCE_WINDOW_CLOSED,
                $exception->getMessage() ?: 'Attendance window is closed.',
            ],
            $exception instanceof InvalidArgumentException => [
                422,
                ErrorCode::VALIDATION_ERROR,
                $exception->getMessage() ?: 'Validation failed.',
            ],

            // Business logic conflicts (409)
            $exception instanceof DuplicateEntityException => [
                409,
                ErrorCode::DUPLICATE_ENTITY,
                $exception->getMessage() ?: 'Entity already exists.',
            ],
            $exception instanceof DisputeAlreadyResolvedException => [
                409,
                ErrorCode::DISPUTE_ALREADY_RESOLVED,
                $exception->getMessage() ?: 'Dispute has already been resolved.',
            ],
            $exception instanceof ScheduleConflictException => [
                409,
                ErrorCode::CONFLICT,
                $exception->getMessage() ?: 'Schedule conflict: Teacher is already booked during this time slot.',
            ],

            // Business logic errors (400)
            $exception instanceof DisputeCannotBeCreatedException => [
                400,
                ErrorCode::DISPUTE_CANNOT_BE_CREATED,
                $exception->getMessage() ?: 'Dispute cannot be created.',
            ],

            // Generic runtime exceptions (500) - mask internal details
            $exception instanceof RuntimeException => [
                500,
                ErrorCode::INTERNAL_ERROR,
                'An error occurred. Please try again later.',
            ],

            // Unknown exceptions (500) - always mask
            default => [
                500,
                ErrorCode::INTERNAL_ERROR,
                'An error occurred. Please try again later.',
            ],
        };
    }

    /**
     * Check if exception should trigger audit logging.
     */
    public function shouldAudit(Throwable $exception): bool
    {
        return match (true) {
            // Audit authentication failures for security monitoring
            $exception instanceof TokenExpiredException => true,
            $exception instanceof TokenInvalidException => true,
            $exception instanceof UserDeactivatedException => true,
            // Audit authorization failures
            $exception instanceof ForbiddenException => true,
            $exception instanceof UnauthorizedScopeException => true,
            // Audit business rule violations
            $exception instanceof SessionLockedException => true,
            $exception instanceof AttendanceWindowClosedException => true,
            default => false,
        };
    }
}

