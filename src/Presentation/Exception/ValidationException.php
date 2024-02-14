<?php

declare(strict_types=1);

namespace App\Presentation\Exception;

use RuntimeException;

/**
 * Exception thrown when request validation fails.
 *
 * Contains field-level error messages for each validation failure.
 */
final class ValidationException extends RuntimeException
{
    /**
     * @param array<string, string> $errors Field-level error messages (field => message)
     */
    public function __construct(
        private readonly array $errors,
        string $message = 'Validation failed.',
    ) {
        parent::__construct($message);
    }

    /**
     * Get field-level error messages.
     *
     * @return array<string, string> Field => Error message
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Get a single error message combining all field errors.
     */
    public function getCombinedMessage(): string
    {
        $messages = [];
        foreach ($this->errors as $field => $message) {
            $messages[] = "{$field}: {$message}";
        }

        return implode(' ', $messages);
    }
}

