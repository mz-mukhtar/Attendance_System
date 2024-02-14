<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Application\Exception\TokenExpiredException;
use App\Application\Exception\TokenInvalidException;
use App\Domain\User\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use InvalidArgumentException;
use RuntimeException;

/**
 * JWT service for token generation and validation.
 *
 * Implements security hardening per JWT_SECURITY_POLICY.md:
 * - 60-minute token expiration
 * - Strict HS256 algorithm enforcement
 * - Minimal payload (no PII)
 * - 60-second clock skew tolerance
 * - Secret minimum length validation
 */
final class JwtService
{
    private const TOKEN_LIFETIME_SECONDS = 3600; // 60 minutes
    private const CLOCK_SKEW_SECONDS = 60; // 60 seconds tolerance
    private const MIN_SECRET_LENGTH = 32;
    private const REQUIRED_ALGORITHM = 'HS256';

    private string $secret;
    private string $algorithm;
    private string $issuer;

    public function __construct()
    {
        $secret = $_ENV['JWT_SECRET'] ?? '';
        $this->algorithm = $_ENV['JWT_ALGORITHM'] ?? self::REQUIRED_ALGORITHM;
        $this->issuer = $_ENV['APP_URL'] ?? 'http://localhost';

        // Validate secret is present and meets minimum length requirement
        if ($secret === '') {
            throw new RuntimeException('JWT_SECRET is not configured.');
        }

        if (strlen($secret) < self::MIN_SECRET_LENGTH) {
            throw new RuntimeException(
                sprintf(
                    'JWT_SECRET must be at least %d characters long. Current length: %d.',
                    self::MIN_SECRET_LENGTH,
                    strlen($secret)
                )
            );
        }

        $this->secret = $secret;

        // Enforce HS256 algorithm
        if ($this->algorithm !== self::REQUIRED_ALGORITHM) {
            throw new RuntimeException(
                sprintf(
                    'JWT_ALGORITHM must be "%s". Got: "%s".',
                    self::REQUIRED_ALGORITHM,
                    $this->algorithm
                )
            );
        }
    }

    /**
     * Generate an access token for the given user.
     *
     * Payload is minimized per security policy:
     * - Only includes user_id, role_id, and scope_ids
     * - Explicitly excludes email, name, password_hash, or any PII
     * - Sets exp to 60 minutes from iat
     *
     * @throws RuntimeException if token generation fails
     */
    public function generateAccessToken(User $user): string
    {
        $issuedAt = time();
        $expiresAt = $issuedAt + self::TOKEN_LIFETIME_SECONDS;

        // Minimal payload per security policy (no PII)
        $payload = [
            'sub' => $user->getId(), // User ID only
            'iat' => $issuedAt, // Issued at (required)
            'exp' => $expiresAt, // Expiration (required, 60 minutes)
            'iss' => $this->issuer,
            'role_id' => $user->getRoleId(),
        ];

        // Scope identifiers (if applicable)
        if ($user->getCampusId() !== null) {
            $payload['campus_id'] = $user->getCampusId();
        }
        if ($user->getCollegeId() !== null) {
            $payload['college_id'] = $user->getCollegeId();
        }
        if ($user->getSchoolId() !== null) {
            $payload['school_id'] = $user->getSchoolId();
        }

        // Enforce HS256 algorithm
        return JWT::encode($payload, $this->secret, self::REQUIRED_ALGORITHM);
    }

    /**
     * Decode and validate a token, returning the payload as an array.
     *
     * Security validations:
     * - Algorithm MUST be HS256 (strict enforcement)
     * - Token MUST have valid signature
     * - Token MUST not be expired (with 60-second clock skew tolerance)
     * - Token MUST have required claims (sub, iat, exp)
     *
     * @return array<string,mixed> Decoded token payload
     *
     * @throws TokenExpiredException if token has expired
     * @throws TokenInvalidException if token is invalid (wrong algorithm, bad signature, malformed)
     */
    public function decodeToken(string $token): array
    {
        try {
            // Strictly enforce HS256 algorithm - this prevents "alg: none" attacks
            $decoded = JWT::decode(
                $token,
                new Key($this->secret, self::REQUIRED_ALGORITHM)
            );

            /** @var array<string, mixed> $asArray */
            $asArray = json_decode(
                json_encode($decoded, JSON_THROW_ON_ERROR),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            // Validate required claims are present
            if (!isset($asArray['sub'], $asArray['iat'], $asArray['exp'])) {
                throw new TokenInvalidException('Token missing required claims.');
            }

            // Validate expiration with clock skew tolerance
            $now = time();
            $expiration = (int)$asArray['exp'];
            $expirationWithSkew = $expiration + self::CLOCK_SKEW_SECONDS;

            if ($now > $expirationWithSkew) {
                throw new TokenExpiredException();
            }

            return $asArray;
        } catch (ExpiredException $e) {
            throw new TokenExpiredException();
        } catch (InvalidArgumentException $e) {
            throw new TokenInvalidException('Token is malformed or invalid.');
        } catch (\Throwable $e) {
            // Catch-all for any other JWT library errors (wrong algorithm, bad signature, etc.)
            throw new TokenInvalidException('Token validation failed.');
        }
    }
}
