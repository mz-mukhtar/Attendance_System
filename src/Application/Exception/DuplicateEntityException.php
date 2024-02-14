<?php

declare(strict_types=1);

namespace App\Application\Exception;

use RuntimeException;

/**
 * Exception thrown when attempting to create an entity that already exists (unique constraint violation).
 */
final class DuplicateEntityException extends RuntimeException
{
    public function __construct(
        string $entityType,
        string $field,
        string $value,
        string $message = '',
    ) {
        $defaultMessage = sprintf(
            '%s with %s "%s" already exists.',
            ucfirst($entityType),
            $field,
            $value
        );
        parent::__construct($message ?: $defaultMessage);
    }
}

