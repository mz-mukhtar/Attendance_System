<?php

declare(strict_types=1);

namespace App\Domain\Permission;

use App\Application\Auth\AuthContext;
use App\Domain\Auth\Role;

/**
 * Central RBAC + scope resolver.
 *
 * Default deny. Keep this free of HTTP concerns.
 */
final class PermissionResolver
{
    /**
     * Determine whether the given auth context may perform a permission
     * against a given target scope.
     *
     * Target scope values should be extracted from the route (path params) or
     * validated request body before calling this.
     */
    public function isAllowed(
        AuthContext $auth,
        Permission $permission,
        ?int $targetCampusId = null,
        ?int $targetCollegeId = null,
        ?int $targetSchoolId = null,
    ): bool {
        // Super admin bypasses scope constraints for now.
        if ($auth->role === Role::SuperAdmin) {
            return true;
        }

        // Explicit, minimal ruleset (extend as features are implemented).
        return match ($auth->role) {
            Role::SchoolAdmin => $this->isAllowedForSchoolAdmin(
                auth: $auth,
                permission: $permission,
                targetSchoolId: $targetSchoolId,
            ),
            Role::CollegeAdmin => $this->isAllowedForCollegeAdmin($auth, $permission, $targetCollegeId, $targetSchoolId),
            Role::Teacher => $this->isAllowedForTeacher($auth, $permission, $targetSchoolId),
            Role::ClassRepresentative => $this->isAllowedForClassRep($auth, $permission, $targetSchoolId),
            Role::Student => $this->isAllowedForStudent($auth, $permission),
            default => false,
        };
    }

    private function isAllowedForSchoolAdmin(AuthContext $auth, Permission $permission, ?int $targetSchoolId): bool
    {
        // Requirement: School Admin can only act if target_school_id matches their school_id.
        if ($targetSchoolId === null || $auth->schoolId === null) {
            return false; // fail closed
        }
        if ($targetSchoolId !== $auth->schoolId) {
            return false;
        }

        return match ($permission) {
            Permission::ManageSchool,
            Permission::MarkTeacherAttendance,
            Permission::ViewReports => true,
            default => false,
        };
    }

    private function isAllowedForCollegeAdmin(
        AuthContext $auth,
        Permission $permission,
        ?int $targetCollegeId,
        ?int $targetSchoolId,
    ): bool {
        if ($auth->collegeId === null) {
            return false;
        }

        // If acting on a college-scoped resource, enforce match.
        if ($targetCollegeId !== null && $targetCollegeId !== $auth->collegeId) {
            return false;
        }

        // If acting on a school-scoped resource, you should resolve the school->college chain
        // at the application layer and pass targetCollegeId; otherwise fail closed here.
        if ($targetSchoolId !== null && $targetCollegeId === null) {
            return false;
        }

        return match ($permission) {
            Permission::ManageCollege,
            Permission::ViewReports,
            Permission::ViewAuditLogs => true,
            default => false,
        };
    }

    private function isAllowedForTeacher(AuthContext $auth, Permission $permission, ?int $targetSchoolId): bool
    {
        // Teachers should usually be checked by ownership (schedule/session) later.
        // For now, enforce same-school if provided.
        if ($targetSchoolId !== null && $auth->schoolId !== null && $targetSchoolId !== $auth->schoolId) {
            return false;
        }

        return match ($permission) {
            Permission::MarkStudentAttendance,
            Permission::ViewReports => true,
            default => false,
        };
    }

    private function isAllowedForClassRep(AuthContext $auth, Permission $permission, ?int $targetSchoolId): bool
    {
        if ($targetSchoolId !== null && $auth->schoolId !== null && $targetSchoolId !== $auth->schoolId) {
            return false;
        }

        return match ($permission) {
            Permission::MarkTeacherAttendance => true,
            default => false,
        };
    }

    private function isAllowedForStudent(AuthContext $auth, Permission $permission): bool
    {
        return match ($permission) {
            Permission::ViewReports => true,
            default => false,
        };
    }
}


