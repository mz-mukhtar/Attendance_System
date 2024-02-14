<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Application\Audit\AuditContext;
use App\Domain\User\User;
use App\Domain\User\UserRepositoryInterface;
use App\Presentation\Error\RequestContext;
use DateTimeImmutable;

/**
 * Base controller providing shared functionality for all controllers.
 *
 * This class enforces the "thin controller" pattern by providing:
 * - Standardized JSON response methods
 * - Authentication context retrieval
 * - Audit context creation
 *
 * All controllers should extend this class to maintain consistency.
 */
abstract class BaseController
{
    /**
     * Store authenticated user (set by middleware).
     */
    private static ?User $authenticatedUser = null;

    public function __construct(
        protected readonly UserRepositoryInterface $userRepository,
    ) {
    }

    /**
     * Set the authenticated user (called by middleware after JWT validation).
     */
    public static function setAuthenticatedUser(User $user): void
    {
        self::$authenticatedUser = $user;
    }

    /**
     * Get the authenticated user from request context.
     *
     * @throws \RuntimeException if no authenticated user is available
     */
    protected function getAuthenticatedUser(): User
    {
        if (self::$authenticatedUser === null) {
            throw new \RuntimeException('No authenticated user available. Ensure authentication middleware has run.');
        }

        return self::$authenticatedUser;
    }

    /**
     * Create audit context from request headers and authenticated user.
     */
    protected function getAuditContext(): AuditContext
    {
        $user = $this->getAuthenticatedUser();

        return new AuditContext(
            actorUserId: $user->getId(),
            roleId: $user->getRoleId(),
            correlationId: RequestContext::getCorrelationId(),
            ipAddress: $_SERVER['REMOTE_ADDR'] ?? null,
            userAgent: $_SERVER['HTTP_USER_AGENT'] ?? null,
            timestamp: new DateTimeImmutable(),
        );
    }

    /**
     * Send a standardized successful JSON response.
     *
     * @param array<string, mixed> $data       Response data
     * @param int                  $statusCode HTTP status code (default: 200)
     */
    protected function jsonResponse(array $data, int $statusCode = 200): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code($statusCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Send a standardized error JSON response.
     *
     * @param string      $message    Error message
     * @param int         $statusCode HTTP status code
     * @param string|null $errorCode  Optional error code for client-side handling
     */
    protected function errorResponse(string $message, int $statusCode, ?string $errorCode = null): void
    {
        $response = [
            'error' => [
                'message' => $message,
            ],
        ];

        if ($errorCode !== null) {
            $response['error']['code'] = $errorCode;
        }

        $this->jsonResponse($response, $statusCode);
    }
}

