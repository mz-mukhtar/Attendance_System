<?php

declare(strict_types=1);

namespace App\Domain\Permission;

/**
 * Capability-style permissions (operation-based).
 */
enum Permission: string
{
    case ManageSchool = 'MANAGE_SCHOOL';
    case ManageCollege = 'MANAGE_COLLEGE';
    case ManageCampus = 'MANAGE_CAMPUS';

    case MarkStudentAttendance = 'MARK_STUDENT_ATTENDANCE';
    case MarkTeacherAttendance = 'MARK_TEACHER_ATTENDANCE';

    case ViewReports = 'VIEW_REPORTS';
    case ViewAuditLogs = 'VIEW_AUDIT_LOGS';
}


