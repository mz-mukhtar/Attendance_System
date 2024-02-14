# Production Readiness Checklist

This document serves as the definitive technical audit before declaring the Attendance System "Production Ready." Each section must be verified and signed off before deployment.

**Last Updated:** 2024-02-14  
**Version:** 1.0  
**Status:** ⚠️ Pre-Production Review

---

## Section 1: Security Controls

### 1.1 JWT Secret Strength

**Acceptance Criteria:**
- [ ] JWT secret is at least 32 characters long
- [ ] JWT secret is cryptographically random (generated using `openssl_random_pseudo_bytes` or equivalent)
- [ ] JWT secret is stored in environment variables (`.env` file) and NOT committed to version control
- [ ] JWT secret rotation policy is documented (recommended: every 90 days)
- [ ] Secret rotation procedure includes migration plan for existing tokens

**Verification:**
```bash
# Check secret length
echo -n "$JWT_SECRET" | wc -c  # Must be >= 32

# Verify secret is not in git
git grep -i "jwt_secret" -- .env  # Should return nothing
```

**Implementation Status:** ✅ `JwtService` validates minimum 32-character length in constructor.

---

### 1.2 Password Hashing

**Acceptance Criteria:**
- [ ] All passwords are hashed using `password_hash()` with `PASSWORD_ARGON2ID` or `PASSWORD_BCRYPT`
- [ ] Password verification uses `password_verify()` (never compare plaintext)
- [ ] Password hashing cost factor is appropriate (Argon2: memory_cost >= 65536, time_cost >= 4; Bcrypt: cost >= 12)
- [ ] No password hashes are stored in JWT tokens or API responses

**Verification:**
```sql
-- Check password hash format in database
SELECT id, email, 
       CASE 
         WHEN password_hash LIKE '$argon2id$%' THEN 'ARGON2ID'
         WHEN password_hash LIKE '$2y$%' THEN 'BCRYPT'
         ELSE 'INVALID'
       END as hash_type
FROM users;
```

**Implementation Status:** ✅ `AuthService` uses `password_verify()` for authentication.

---

### 1.3 JWT Payload Security

**Acceptance Criteria:**
- [ ] JWT payload does NOT contain sensitive data:
  - [ ] No email addresses
  - [ ] No names or personal information
  - [ ] No password hashes
  - [ ] Only includes: `user_id`, `role_id`, and scope IDs (`campus_id`, `college_id`, `school_id`)
- [ ] JWT algorithm is strictly enforced to `HS256` (prevents "alg: none" attacks)
- [ ] Token expiration is set to 60 minutes (3600 seconds)

**Verification:**
```php
// Decode a sample token and verify payload
$payload = $jwtService->decodeToken($token);
// Verify: isset($payload['sub'], $payload['role_id']) && !isset($payload['email'], $payload['password'])
```

**Implementation Status:** ✅ `JwtService` enforces minimal payload and HS256 algorithm.

---

### 1.4 HTTPS-Only Traffic

**Acceptance Criteria:**
- [ ] All API endpoints are served over HTTPS only
- [ ] HTTP to HTTPS redirect is configured in Nginx
- [ ] HSTS (HTTP Strict Transport Security) headers are set
- [ ] SSL/TLS certificate is valid and not expired
- [ ] Certificate renewal process is automated

**Verification:**
```nginx
# Nginx configuration should include:
server {
    listen 80;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    ssl_certificate /path/to/cert.pem;
    ssl_certificate_key /path/to/key.pem;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
}
```

**Implementation Status:** ⚠️ Requires production Nginx configuration (not in Docker setup).

---

## Section 2: Data Integrity & Safety

### 2.1 DataIntegrityGuard Application

**Acceptance Criteria:**
- [ ] All destructive operations (delete methods) use `DataIntegrityGuard` before execution
- [ ] `canDeleteSchool()` is called before school deletion
- [ ] `canDeleteClass()` is called before class deletion
- [ ] `canDeleteSchedule()` is called before schedule deletion (if implemented)
- [ ] Guard service throws `EntityLockedException` when dependencies exist

**Verification:**
```bash
# Search for delete methods
grep -r "public function delete" src/Application/Service/
# Verify each has DataIntegrityGuard check
```

**Implementation Status:** ✅ Verified:
- `OrganizationService::deleteSchool()` - Uses `DataIntegrityGuard`
- `AcademicService::deleteClass()` - Uses `DataIntegrityGuard`

---

### 2.2 Soft-Lock Rule Enforcement

**Acceptance Criteria:**
- [ ] Schools cannot be deleted if they have classes
- [ ] Classes cannot be deleted if they have schedules or students
- [ ] Schedules cannot be deleted if they have attendance sessions
- [ ] All soft-lock checks are enforced via `DataIntegrityGuard`

**Verification:**
```php
// Test soft-lock behavior
$school = $organizationService->createSchool(...);
$class = $academicService->createClass($school->getId(), ...);
// Attempt deletion should fail
try {
    $organizationService->deleteSchool($school->getId());
    throw new Exception('Soft-lock failed!');
} catch (EntityLockedException $e) {
    // Expected behavior
}
```

**Implementation Status:** ✅ `DataIntegrityGuard` enforces all soft-lock rules.

---

### 2.3 Database Backup & Retention

**Acceptance Criteria:**
- [ ] Automated daily database backups are configured
- [ ] Backup retention policy is defined (minimum 30 days, recommended 90 days)
- [ ] Backup restoration procedure is tested and documented
- [ ] Backups are stored in a separate location (off-site or cloud storage)
- [ ] Backup encryption is enabled (at rest and in transit)

**Verification:**
```bash
# Verify backup cron job
crontab -l | grep "database backup"

# Verify backup files exist
ls -lh /backup/database/ | head -10
```

**Implementation Status:** ⚠️ Requires infrastructure setup (not in application code).

**Recommended Configuration:**
- **Frequency:** Daily at 2:00 AM UTC
- **Retention:** 90 days
- **Storage:** Encrypted S3 bucket or equivalent
- **Restoration Test:** Quarterly

---

## Section 3: Audit & Forensic Completeness

### 3.1 Write Operation Audit Coverage

**Acceptance Criteria:**
- [ ] 100% of write operations trigger an `AuditLogger` entry
- [ ] All `create*` methods log `CREATE_*` actions
- [ ] All `delete*` methods log `DELETE_*` actions
- [ ] All `update*` methods log `UPDATE_*` actions (if implemented)
- [ ] Audit logs include: actor, action, entity type, entity ID, metadata, timestamp

**Verification:**
```bash
# Search for write operations
grep -r "public function (create|save|delete|update)" src/Application/Service/
# Verify each has audit logging call
```

**Implementation Status:** ⚠️ **Open Issues:**
- `AttendanceDisputeService::createDispute()` - Missing audit logging
- `AttendanceDisputeService::resolveDispute()` - Missing audit logging
- `AttendanceSessionService::createOrGetSession()` - Missing audit logging
- `AttendanceSessionService::recordTeacherArrival()` - Missing audit logging

**Verified with Audit Logging:**
- ✅ `OrganizationService::createCampus()`
- ✅ `OrganizationService::createCollege()`
- ✅ `OrganizationService::createSchool()`
- ✅ `OrganizationService::deleteSchool()`
- ✅ `AcademicService::createClass()`
- ✅ `AcademicService::deleteClass()`
- ✅ `ScheduleService::createSchedule()`
- ✅ `PolicyService::setSchoolPolicy()`
- ✅ `StudentAttendanceService::markAttendance()`
- ✅ `ReportingService::getStudentReport()`
- ✅ `ReportingService::getClassReport()`
- ✅ `AuditAccessService::getLogs()` (self-auditing)

---

### 3.2 Append-Only Audit Storage

**Acceptance Criteria:**
- [ ] Audit log table/collection has no UPDATE or DELETE permissions
- [ ] Database user for audit writes has only INSERT permission
- [ ] Audit log entries are immutable (readonly properties in code)
- [ ] Audit repository interface has no update/delete methods

**Verification:**
```sql
-- PostgreSQL example
REVOKE UPDATE, DELETE ON audit_logs FROM application_user;
GRANT INSERT, SELECT ON audit_logs TO application_user;

-- Verify no update/delete methods exist
SELECT routine_name 
FROM information_schema.routines 
WHERE routine_schema = 'public' 
  AND routine_name LIKE '%audit%'
  AND routine_type = 'FUNCTION';
```

**Implementation Status:** ✅ `AuditRepositoryInterface` has only `save()` method (append-only).

---

### 3.3 Audit Log View Self-Auditing

**Acceptance Criteria:**
- [ ] Every audit log view generates an `AUDIT_LOG_VIEWED` audit entry
- [ ] Self-audit entry includes: viewer ID, role, filters applied, result count
- [ ] Self-auditing is implemented in `AuditAccessService::getLogs()`

**Verification:**
```php
// Test self-auditing
$logs = $auditAccessService->getLogs($admin, [], $context);
// Verify AUDIT_LOG_VIEWED entry was created
$recentLogs = $auditRepository->searchLogs(['action' => 'AUDIT_LOG_VIEWED']);
assert(count($recentLogs) > 0);
```

**Implementation Status:** ✅ `AuditAccessService::getLogs()` implements self-auditing.

---

## Section 4: Error Handling & Information Leakage

### 4.1 Production Error Masking

**Acceptance Criteria:**
- [ ] `GlobalExceptionHandler` masks all 500 errors in production
- [ ] Stack traces are NEVER exposed to clients
- [ ] Error messages do not reveal internal system details
- [ ] PHP `display_errors` is set to `Off` in production
- [ ] All exceptions are logged server-side with full details

**Verification:**
```php
// In production environment
ini_get('display_errors');  // Must return '0' or empty
error_reporting();          // Should be 0 or minimal

// Test error response
// Should return: {"error": {"code": "INTERNAL_ERROR", "message": "An error occurred. Please try again later."}}
// Should NOT return: stack traces, file paths, line numbers
```

**Implementation Status:** ✅ 
- `GlobalExceptionHandler` masks 500 errors
- `docker/php/php.ini` sets `display_errors = Off`
- Error responses use standardized `ErrorResponse` format

---

### 4.2 Standardized JSON Response Schema

**Acceptance Criteria:**
- [ ] All API responses use the standardized JSON schema
- [ ] Success responses: `{"data": {...}, "meta": {...}}`
- [ ] Error responses: `{"error": {"code": "...", "message": "...", "correlation_id": "...", "timestamp": "..."}}`
- [ ] All controllers extend `BaseController` and use `jsonResponse()` method
- [ ] No raw `echo` or `print` statements in controllers

**Verification:**
```bash
# Search for non-standard responses
grep -r "echo json_encode\|print json_encode" src/Presentation/Controller/
# Should only find BaseController::jsonResponse()
```

**Implementation Status:** ✅ Controllers use `BaseController::jsonResponse()` method.

---

## Section 5: Performance & Scalability

### 5.1 PHP OPcache Configuration

**Acceptance Criteria:**
- [ ] OPcache is enabled in production
- [ ] OPcache memory consumption is >= 128MB
- [ ] OPcache max accelerated files is >= 10000
- [ ] OPcache revalidation frequency is configured (recommended: 2 seconds)
- [ ] OPcache fast shutdown is enabled

**Verification:**
```php
// Check OPcache status
if (function_exists('opcache_get_status')) {
    $status = opcache_get_status();
    var_dump($status['opcache_enabled']);  // Must be true
    var_dump($status['memory_usage']);     // Check memory consumption
}
```

**Implementation Status:** ✅ `docker/php/php.ini` configures OPcache:
- `opcache.enable = 1`
- `opcache.memory_consumption = 128`
- `opcache.max_accelerated_files = 10000`
- `opcache.revalidate_freq = 2`
- `opcache.fast_shutdown = 1`

---

### 5.2 Database Indexing Strategy

**Acceptance Criteria:**
- [ ] `audit_logs` table has indexes on:
  - [ ] `actor_user_id` (for filtering by actor)
  - [ ] `entity_type` (for filtering by entity type)
  - [ ] `entity_id` (for filtering by entity ID)
  - [ ] `action` (for filtering by action)
  - [ ] `created_at` (for date range queries)
  - [ ] Composite index on `(entity_type, entity_id)` for common queries
- [ ] `attendance_sessions` table has indexes on:
  - [ ] `schedule_id` (foreign key)
  - [ ] `date` (for date-based queries)
  - [ ] Composite index on `(schedule_id, date)` for uniqueness
- [ ] `student_attendance` table has indexes on:
  - [ ] `session_id` (foreign key)
  - [ ] `student_id` (for student reports)
  - [ ] Composite index on `(session_id, student_id)` for uniqueness

**Verification:**
```sql
-- PostgreSQL example
SELECT 
    tablename,
    indexname,
    indexdef
FROM pg_indexes
WHERE schemaname = 'public'
  AND tablename IN ('audit_logs', 'attendance_sessions', 'student_attendance')
ORDER BY tablename, indexname;
```

**Implementation Status:** ⚠️ Requires database migration scripts (not in application code).

**Recommended Indexes:**
```sql
-- Audit logs
CREATE INDEX idx_audit_logs_actor_user_id ON audit_logs(actor_user_id);
CREATE INDEX idx_audit_logs_entity_type ON audit_logs(entity_type);
CREATE INDEX idx_audit_logs_entity_id ON audit_logs(entity_id);
CREATE INDEX idx_audit_logs_action ON audit_logs(action);
CREATE INDEX idx_audit_logs_created_at ON audit_logs(created_at);
CREATE INDEX idx_audit_logs_entity_composite ON audit_logs(entity_type, entity_id);

-- Attendance sessions
CREATE INDEX idx_attendance_sessions_schedule_id ON attendance_sessions(schedule_id);
CREATE INDEX idx_attendance_sessions_date ON attendance_sessions(date);
CREATE UNIQUE INDEX idx_attendance_sessions_schedule_date ON attendance_sessions(schedule_id, date);

-- Student attendance
CREATE INDEX idx_student_attendance_session_id ON student_attendance(session_id);
CREATE INDEX idx_student_attendance_student_id ON student_attendance(student_id);
CREATE UNIQUE INDEX idx_student_attendance_session_student ON student_attendance(session_id, student_id);
```

---

## Open Issues

### Critical (Must Fix Before Production)

1. **Missing Audit Logging:**
   - `AttendanceDisputeService::createDispute()` - Add audit logging for dispute creation
   - `AttendanceDisputeService::resolveDispute()` - Add audit logging for dispute resolution
   - `AttendanceSessionService::createOrGetSession()` - Add audit logging for session creation
   - `AttendanceSessionService::recordTeacherArrival()` - Add audit logging for teacher arrival

### High Priority (Fix Soon)

2. **Database Indexes:**
   - Create migration scripts for all recommended indexes
   - Test query performance with indexes

3. **HTTPS Configuration:**
   - Configure SSL/TLS certificates
   - Set up HTTP to HTTPS redirect
   - Configure HSTS headers

### Medium Priority (Can Deploy with Monitoring)

4. **Database Backups:**
   - Set up automated backup cron job
   - Configure backup retention policy
   - Test backup restoration procedure

5. **JWT Secret Rotation:**
   - Document rotation procedure
   - Create migration plan for existing tokens

---

## Sign-Off

**Technical Lead:** _________________ Date: _________

**Security Review:** _________________ Date: _________

**Operations Lead:** _________________ Date: _________

**Final Approval:** _________________ Date: _________

---

## Notes

- This checklist must be reviewed and signed off before any production deployment
- All critical and high-priority issues must be resolved
- Medium-priority issues can be addressed post-deployment with monitoring
- Regular reviews (quarterly) should be conducted to ensure continued compliance

