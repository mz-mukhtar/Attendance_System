<?php

declare(strict_types=1);

namespace App\Presentation\Validation;

use App\Presentation\Exception\ValidationException;

/**
 * Validates incoming request data before it reaches the service layer.
 *
 * This class enforces input validation rules and sanitization to ensure
 * only valid, safe data enters the application layer.
 */
final class RequestValidator
{
    /**
     * Validate request data against rules.
     *
     * Rules format: ['field' => 'required|integer', 'email' => 'required|string|email']
     * Supported rules:
     * - required: Field must be present and non-empty
     * - integer: Value must be an integer (or string that can be cast to int)
     * - string: Value must be a string
     * - email: Value must be a valid email format
     *
     * @param array<string, mixed> $data  Request data to validate
     * @param array<string, string> $rules Validation rules per field
     *
     * @return array<string, mixed> Validated and sanitized data
     *
     * @throws ValidationException if validation fails
     */
    public function validate(array $data, array $rules): array
    {
        $errors = [];
        $validated = [];

        foreach ($rules as $field => $ruleString) {
            $rulesList = explode('|', $ruleString);
            $value = $data[$field] ?? null;

            // Check required rule
            if (in_array('required', $rulesList, true)) {
                if ($value === null || $value === '') {
                    $errors[$field] = ucfirst($field) . ' is required.';
                    continue;
                }
            }

            // Skip other validations if field is not required and is empty
            if (($value === null || $value === '') && !in_array('required', $rulesList, true)) {
                continue;
            }

            // Validate type rules
            foreach ($rulesList as $rule) {
                if ($rule === 'required') {
                    continue; // Already checked
                }

                $validationError = $this->validateRule($field, $value, $rule);
                if ($validationError !== null) {
                    $errors[$field] = $validationError;
                    break; // Stop at first error per field
                }
            }

            // If no errors for this field, add to validated data (with sanitization)
            if (!isset($errors[$field])) {
                $validated[$field] = $this->sanitizeValue($value, $rulesList);
            }
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        return $validated;
    }

    /**
     * Validate a single rule against a value.
     *
     * @return string|null Error message if validation fails, null if valid
     */
    private function validateRule(string $field, mixed $value, string $rule): ?string
    {
        return match ($rule) {
            'integer' => $this->validateInteger($field, $value),
            'string' => $this->validateString($field, $value),
            'email' => $this->validateEmail($field, $value),
            default => null, // Unknown rules are ignored (extend as needed)
        };
    }

    /**
     * Validate that value is an integer.
     */
    private function validateInteger(string $field, mixed $value): ?string
    {
        if (is_int($value)) {
            return null;
        }

        if (is_string($value) && ctype_digit($value)) {
            return null;
        }

        if (is_string($value) && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) !== false) {
            return null;
        }

        return ucfirst($field) . ' must be an integer.';
    }

    /**
     * Validate that value is a string.
     */
    private function validateString(string $field, mixed $value): ?string
    {
        if (is_string($value)) {
            return null;
        }

        return ucfirst($field) . ' must be a string.';
    }

    /**
     * Validate that value is a valid email.
     */
    private function validateEmail(string $field, mixed $value): ?string
    {
        if (!is_string($value)) {
            return ucfirst($field) . ' must be a string.';
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return ucfirst($field) . ' must be a valid email address.';
        }

        return null;
    }

    /**
     * Sanitize a value based on its type rules.
     *
     * @param array<string> $rulesList
     */
    private function sanitizeValue(mixed $value, array $rulesList): mixed
    {
        // Sanitize integers
        if (in_array('integer', $rulesList, true) && !is_int($value)) {
            if (is_string($value) && ctype_digit($value)) {
                return (int)$value;
            }
            if (is_string($value) && filter_var($value, FILTER_VALIDATE_INT) !== false) {
                return (int)$value;
            }
        }

        // Sanitize strings (trim whitespace)
        if (in_array('string', $rulesList, true) && is_string($value)) {
            return trim($value);
        }

        return $value;
    }
}

