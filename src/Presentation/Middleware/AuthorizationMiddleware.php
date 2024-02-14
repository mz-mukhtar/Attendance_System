<?php

declare(strict_types=1);

namespace App\Presentation\Middleware;

use App\Application\Auth\AuthContext;
use App\Application\Exception\TokenExpiredException;
use App\Application\Exception\TokenInvalidException;
use App\Application\Exception\UserDeactivatedException;
use App\Domain\Permission\Permission;
use App\Domain\Permission\PermissionResolver;
use App\Domain\User\User;
use App\Domain\User\UserRepositoryInterface;
use App\Infrastructure\Auth\JwtService;
use App\Presentation\Exceptions\ForbiddenException;
use InvalidArgumentException;
use Throwable;

/**
 * Authorization middleware enforcing RBAC + scope checks after JWT validation.
 *
 * Implements security hardening per JWT_SECURITY_POLICY.md:
 * - Validates JWT signature and expiration
 * - Performs user status check (soft revocation)
 * - Enforces RBAC and scope-based permissions
 *
 * Since this project is framework-less at the moment, this middleware is exposed
 * as a simple utility you can call from your router/entrypoint.
 */
final class AuthorizationMiddleware
{
    public function __construct(
        private readonly JwtService $jwtService,
        private readonly PermissionResolver $permissionResolver,
        private readonly UserRepositoryInterface $userRepository,
    ) {
    }

    /**
     * Enforce that the current request has the specified permission.
     *
     * Security checks performed:
     * 1. Extract Bearer token from Authorization header
     * 2. Validate JWT signature and expiration (via JwtService)
     * 3. Check user status in database (soft revocation)
     * 4. Verify RBAC and scope permissions
     *
     * @param array{campus_id?:int,college_id?:int,school_id?:int} $targetScope
     *
     * @return AuthContext Authenticated user context
     *
     * @throws TokenExpiredException if token has expired
     * @throws TokenInvalidException if token is invalid
     * @throws UserDeactivatedException if user account is not active
     * @throws ForbiddenException if user lacks required permission
     */
    public function enforce(Permission $permission, array $targetScope = []): AuthContext
    {
        // Step 1: Extract token
        $token = $this->extractBearerToken();
        if ($token === null) {
            throw new TokenInvalidException('Authentication required.');
        }

        // Step 2: Validate JWT (signature, expiration, algorithm)
        try {
            $payload = $this->jwtService->decodeToken($token);
            $auth = AuthContext::fromJwtPayload($payload);
        } catch (TokenExpiredException $e) {
            throw $e; // Re-throw with specific error
        } catch (TokenInvalidException $e) {
            throw $e; // Re-throw with specific error
        } catch (Throwable $e) {
            // Catch any other errors (e.g., AuthContext::fromJwtPayload failures)
            throw new TokenInvalidException('Token validation failed.');
        }

        // Step 3: Soft revocation - Check user status in database
        $user = $this->userRepository->findById($auth->userId);
        if (!$user instanceof User) {
            throw new TokenInvalidException('User not found.');
        }

        // Enforce user status check per security policy
        if (!$user->isActive()) {
            throw new UserDeactivatedException();
        }

        // Step 4: Verify RBAC and scope permissions
        $allowed = $this->permissionResolver->isAllowed(
            auth: $auth,
            permission: $permission,
            targetCampusId: $targetScope['campus_id'] ?? null,
            targetCollegeId: $targetScope['college_id'] ?? null,
            targetSchoolId: $targetScope['school_id'] ?? null,
        );

        if (!$allowed) {
            throw new ForbiddenException('Forbidden');
        }

        return $auth;
    }

    /**
     * Helper for environments without an exception handler.
     * Returns a standardized 401/403 JSON response and exits on failure.
     *
     * @param array{campus_id?:int,college_id?:int,school_id?:int} $targetScope
     */
    public function enforceOrRespond(Permission $permission, array $targetScope = []): ?AuthContext
    {
        try {
            return $this->enforce($permission, $targetScope);
        } catch (TokenExpiredException $e) {
            $this->respondUnauthorized('TOKEN_EXPIRED', $e->getMessage());
            return null;
        } catch (TokenInvalidException $e) {
            $this->respondUnauthorized('TOKEN_INVALID', $e->getMessage());
            return null;
        } catch (UserDeactivatedException $e) {
            $this->respondUnauthorized('USER_DEACTIVATED', $e->getMessage());
            return null;
        } catch (ForbiddenException $e) {
            $this->respondForbidden();
            return null;
        } catch (InvalidArgumentException $e) {
            $this->respondUnauthorized('TOKEN_INVALID', 'Token validation failed.');
            return null;
        }
    }

    private function respondUnauthorized(string $errorCode, string $message): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(401);
        echo json_encode([
            'error' => [
                'code' => $errorCode,
                'message' => $message,
            ],
        ], JSON_UNESCAPED_UNICODE);
    }

    private function respondForbidden(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(403);
        echo json_encode([
            'error' => [
                'code' => 'FORBIDDEN',
                'message' => 'Access denied.',
            ],
        ], JSON_UNESCAPED_UNICODE);
    }

    private function extractBearerToken(): ?string
    {
        $header = $this->getAuthorizationHeader();
        if ($header === null) {
            return null;
        }

        if (!preg_match('/^Bearer\s+(?<token>.+)$/i', trim($header), $matches)) {
            return null;
        }

        $token = trim((string)($matches['token'] ?? ''));
        return $token !== '' ? $token : null;
    }

    private function getAuthorizationHeader(): ?string
    {
        // Most SAPIs (Apache/Nginx/FPM) will populate one of these.
        $server = $_SERVER;
        $header = $server['HTTP_AUTHORIZATION'] ?? $server['Authorization'] ?? null;
        if (is_string($header) && $header !== '') {
            return $header;
        }

        // Fallback for certain Apache setups.
        if (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            foreach ($headers as $key => $value) {
                if (is_string($key) && strcasecmp($key, 'Authorization') === 0 && is_string($value)) {
                    return $value;
                }
            }
        }

        return null;
    }
}
