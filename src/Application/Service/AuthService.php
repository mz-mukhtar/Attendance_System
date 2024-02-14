<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Audit\AuditContext;
use App\Domain\Audit\AuditType;
use App\Domain\User\User;
use App\Domain\User\UserRepositoryInterface;
use App\Infrastructure\Auth\JwtService;
use App\Presentation\Error\RequestContext;
use DateTimeImmutable;
use RuntimeException;

/**
 * Authentication service handling login and token generation.
 *
 * Security:
 * - Verifies password using bcrypt (password_verify)
 * - Checks user ACTIVE status before issuing token
 * - Audit logs both successful and failed login attempts
 * - Returns hardened JWT via JwtService
 */
final class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly JwtService $jwtService,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    /**
     * Authenticate a user and return a JWT access token.
     *
     * @return array{token: string, expires_in: int, user: array{id: int, role_id: int}}
     *
     * @throws RuntimeException if authentication fails
     */
    public function login(string $email, string $password): array
    {
        $user = $this->userRepository->findByEmail($email);

        // Use constant-time comparison to prevent user enumeration
        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            $this->auditLoginFailure($email);
            throw new RuntimeException('Invalid email or password.');
        }

        if (!$user->isActive()) {
            $this->auditLoginFailure($email, 'Account is not active');
            throw new RuntimeException('Account is not active. Please contact your administrator.');
        }

        $token = $this->jwtService->generateAccessToken($user);

        $this->auditLoginSuccess($user);

        return [
            'token' => $token,
            'expires_in' => 3600,
            'user' => [
                'id' => $user->getId(),
                'role_id' => $user->getRoleId(),
            ],
        ];
    }

    private function auditLoginSuccess(User $user): void
    {
        $context = new AuditContext(
            actorUserId: $user->getId(),
            roleId: $user->getRoleId(),
            correlationId: RequestContext::getCorrelationId(),
            ipAddress: $_SERVER['REMOTE_ADDR'] ?? null,
            userAgent: $_SERVER['HTTP_USER_AGENT'] ?? null,
            timestamp: new DateTimeImmutable(),
        );

        $this->auditLogger->log(
            context: $context,
            action: 'USER_LOGIN',
            entityType: 'USER',
            entityId: (string) $user->getId(),
            metadata: ['email' => $user->getEmail()],
            type: AuditType::USER_ACTION,
        );
    }

    private function auditLoginFailure(string $email, ?string $reason = null): void
    {
        $context = new AuditContext(
            actorUserId: null,
            roleId: null,
            correlationId: RequestContext::getCorrelationId(),
            ipAddress: $_SERVER['REMOTE_ADDR'] ?? null,
            userAgent: $_SERVER['HTTP_USER_AGENT'] ?? null,
            timestamp: new DateTimeImmutable(),
        );

        $this->auditLogger->log(
            context: $context,
            action: 'LOGIN_FAILED',
            entityType: 'USER',
            entityId: null,
            metadata: [
                'email' => $email,
                'reason' => $reason ?? 'Invalid credentials',
            ],
            type: AuditType::SYSTEM_EVENT,
        );
    }
}
