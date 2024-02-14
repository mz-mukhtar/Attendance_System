<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Auth\Role;
use InvalidArgumentException;

/**
 * Immutable authentication context derived from JWT claims.
 */
final readonly class AuthContext
{
    public function __construct(
        public int $userId,
        public Role $role,
        public ?int $campusId = null,
        public ?int $collegeId = null,
        public ?int $schoolId = null,
    ) {
    }

    /**
     * Build an AuthContext from a JWT payload decoded by JwtService.
     *
     * Expected claims:
     * - sub (int|string int)
     * - role_id (int|string int) OR role (string enum value)
     * - campus_id, college_id, school_id (optional ints)
     *
     * @param array<string,mixed> $payload
     */
    public static function fromJwtPayload(array $payload): self
    {
        $sub = $payload['sub'] ?? null;
        $userId = is_int($sub) ? $sub : (is_string($sub) && ctype_digit($sub) ? (int)$sub : null);
        if ($userId === null) {
            throw new InvalidArgumentException('JWT payload missing valid subject (sub).');
        }

        // Prefer `role` if present; otherwise allow `role_id` (legacy from earlier token design).
        $role = null;
        if (isset($payload['role']) && is_string($payload['role'])) {
            $role = Role::tryFrom($payload['role']);
        } elseif (isset($payload['role_id'])) {
            // If role_id is numeric, map it later; for now we only support string enum values.
            // To keep this feature usable now, accept role_id when it matches enum string values too.
            $r = $payload['role_id'];
            if (is_string($r)) {
                $role = Role::tryFrom($r);
            }
        }

        if (!$role instanceof Role) {
            throw new InvalidArgumentException('JWT payload missing valid role.');
        }

        return new self(
            userId: $userId,
            role: $role,
            campusId: self::toNullableInt($payload['campus_id'] ?? null),
            collegeId: self::toNullableInt($payload['college_id'] ?? null),
            schoolId: self::toNullableInt($payload['school_id'] ?? null),
        );
    }

    private static function toNullableInt(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '' && ctype_digit($value)) {
            return (int)$value;
        }

        return null;
    }
}


