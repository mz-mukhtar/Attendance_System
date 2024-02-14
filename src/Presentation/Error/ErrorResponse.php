<?php

declare(strict_types=1);

namespace App\Presentation\Error;

use DateTimeImmutable;

/**
 * Standardized error response structure.
 */
final readonly class ErrorResponse
{
    /**
     * @param array<string, array<string>>|null $details Field-level validation errors (for 422 responses)
     */
    public function __construct(
        public ErrorCode $code,
        public string $message,
        public string $correlationId,
        public DateTimeImmutable $timestamp,
        public ?array $details = null,
    ) {
    }

    /**
     * Convert to JSON-serializable array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $response = [
            'error' => [
                'code' => $this->code->value,
                'message' => $this->message,
                'correlation_id' => $this->correlationId,
                'timestamp' => $this->timestamp->format('c'),
            ],
        ];

        if ($this->details !== null) {
            $response['error']['details'] = $this->details;
        }

        return $response;
    }
}

