<?php

declare(strict_types=1);

namespace App\Presentation\Error;

use App\Application\Audit\AuditContext;
use App\Application\Exception\AttendanceWindowClosedException;
use App\Application\Exception\SessionLockedException;
use App\Application\Exception\UnauthorizedScopeException;
use App\Application\Service\AuditLogger;
use App\Domain\Audit\AuditType;
use App\Presentation\Exception\ValidationException as PresentationValidationException;
use App\Presentation\Exceptions\ForbiddenException;
use DateTimeImmutable;
use Error;
use Throwable;

/**
 * Centralized exception handler for the REST API.
 *
 * This handler ensures all exceptions are converted to safe, consistent
 * JSON error responses with proper HTTP status codes.
 */
final class GlobalExceptionHandler
{
    public function __construct(
        private readonly ExceptionMapper $exceptionMapper,
        private readonly ?AuditLogger $auditLogger = null,
    ) {
    }

    /**
     * Handle an exception and send JSON response.
     */
    public function handle(Throwable $exception): void
    {
        try {
            [$statusCode, $errorCode, $message] = $this->exceptionMapper->map($exception);

            $correlationId = RequestContext::getCorrelationId();
            $timestamp = new DateTimeImmutable();

            // Handle ValidationException with field-level errors
            $details = null;
            if ($exception instanceof PresentationValidationException) {
                $details = $exception->getErrors();
            }

            $errorResponse = new ErrorResponse(
                code: $errorCode,
                message: $message,
                correlationId: $correlationId,
                timestamp: $timestamp,
                details: $details,
            );

            // Log error details server-side (never expose to client)
            $this->logError($exception, $statusCode, $correlationId);

            // Audit critical errors
            if ($this->auditLogger !== null && $this->exceptionMapper->shouldAudit($exception)) {
                $this->auditError($exception, $correlationId);
            }

            // Send JSON response
            $this->sendResponse($errorResponse, $statusCode);
        } catch (Throwable $handlerException) {
            // If handler itself fails, send minimal safe response
            $this->sendMinimalErrorResponse();
        }
    }

    /**
     * Register as global exception handler.
     */
    public function register(): void
    {
        set_exception_handler([$this, 'handle']);
        set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            throw new Error($message, 0, $severity, $file, $line);
        });
    }

    /**
     * Log error details server-side.
     */
    private function logError(Throwable $exception, int $statusCode, string $correlationId): void
    {
        $logLevel = $statusCode >= 500 ? 'ERROR' : 'WARNING';
        $logMessage = sprintf(
            '[%s] %s: %s in %s:%d (Correlation ID: %s)',
            $logLevel,
            get_class($exception),
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $correlationId
        );

        // In production, use proper logging library (Monolog, etc.)
        error_log($logMessage);

        if ($statusCode >= 500) {
            // Log full stack trace for server errors (server-side only)
            error_log('Stack trace: ' . $exception->getTraceAsString());
        }
    }

    /**
     * Audit critical errors.
     */
    private function auditError(Throwable $exception, string $correlationId): void
    {
        if ($this->auditLogger === null) {
            return;
        }

        try {
            $context = new AuditContext(
                actorUserId: null, // Error context - no authenticated user
                roleId: null,
                correlationId: $correlationId,
                ipAddress: $_SERVER['REMOTE_ADDR'] ?? null,
                userAgent: $_SERVER['HTTP_USER_AGENT'] ?? null,
                timestamp: new DateTimeImmutable(),
            );

            $action = match (true) {
                $exception instanceof ForbiddenException => 'AUTHORIZATION_FAILED',
                $exception instanceof UnauthorizedScopeException => 'UNAUTHORIZED_SCOPE_VIOLATION',
                $exception instanceof SessionLockedException => 'SESSION_LOCKED_VIOLATION',
                $exception instanceof AttendanceWindowClosedException => 'ATTENDANCE_WINDOW_VIOLATION',
                default => 'ERROR_OCCURRED',
            };

            $this->auditLogger->log(
                context: $context,
                action: $action,
                entityType: 'ERROR',
                entityId: null,
                metadata: [
                    'exception_type' => get_class($exception),
                    'message' => $exception->getMessage(),
                ],
                type: AuditType::SYSTEM_EVENT,
            );
        } catch (Throwable $auditException) {
            // Fail-open: audit failures should not block error response
            error_log('Audit logging failed: ' . $auditException->getMessage());
        }
    }

    /**
     * Send JSON error response.
     */
    private function sendResponse(ErrorResponse $errorResponse, int $statusCode): void
    {
        // Clear any previous output
        if (ob_get_level() > 0) {
            ob_clean();
        }

        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');

        echo json_encode($errorResponse->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Send minimal error response when handler itself fails.
     */
    private function sendMinimalErrorResponse(): void
    {
        if (ob_get_level() > 0) {
            ob_clean();
        }

        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');

        echo json_encode([
            'error' => [
                'code' => 'INTERNAL_ERROR',
                'message' => 'An error occurred.',
            ],
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }
}

