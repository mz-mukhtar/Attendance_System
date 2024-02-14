<?php

declare(strict_types=1);

namespace App\Presentation\Error;

/**
 * Request-scoped context for error handling.
 *
 * This class provides access to request metadata like correlation IDs.
 * In a real implementation, this would be populated by middleware.
 */
final class RequestContext
{
    private static ?string $correlationId = null;

    public static function setCorrelationId(string $correlationId): void
    {
        self::$correlationId = $correlationId;
    }

    public static function getCorrelationId(): string
    {
        if (self::$correlationId === null) {
            self::$correlationId = self::generateCorrelationId();
        }

        return self::$correlationId;
    }

    private static function generateCorrelationId(): string
    {
        return 'req_' . time() . '_' . bin2hex(random_bytes(8));
    }
}

