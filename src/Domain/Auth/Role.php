<?php

declare(strict_types=1);

namespace App\Domain\Auth;

/**
 * System roles (RBAC).
 *
 * Keep values stable; they may be persisted or referenced externally.
 */
enum Role: string
{
    case SuperAdmin = 'SUPER_ADMIN';
    case CollegeAdmin = 'COLLEGE_ADMIN';
    case SchoolAdmin = 'SCHOOL_ADMIN';
    case Teacher = 'TEACHER';
    case ClassRepresentative = 'CLASS_REPRESENTATIVE';
    case Student = 'STUDENT';
}


