-- ============================================================================ 
-- FULL DATABASE SCHEMA: Attendance System
-- Combined from: mysql_schema.sql, mysql_refactor.sql, mysql_refactor_v2.sql
-- Target: MySQL 8.0+
-- 
-- This script will DROP all existing tables and recreate the latest schema.
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. Cleanup: Drop existing tables
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS disputes;
DROP TABLE IF EXISTS teacher_attendance;
DROP TABLE IF EXISTS student_attendance; -- Deprecated
DROP TABLE IF EXISTS attendance_sessions;
DROP TABLE IF EXISTS attendance_policies;
DROP TABLE IF EXISTS schedules;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS schools;
DROP TABLE IF EXISTS colleges;
DROP TABLE IF EXISTS campuses; -- Deprecated
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 2. Roles Table
-- -----------------------------------------------------------------------------
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Colleges (Top Level)
-- -----------------------------------------------------------------------------
CREATE TABLE colleges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. Schools
-- -----------------------------------------------------------------------------
CREATE TABLE schools (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    college_id INT NOT NULL,
    program_duration_years INT NOT NULL DEFAULT 4,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (college_id) REFERENCES colleges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. Academic Classes
-- -----------------------------------------------------------------------------
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    school_id INT NOT NULL,
    year_level INT NOT NULL DEFAULT 1, -- Added by refactor
    academic_year VARCHAR(20) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. Users Table
-- -----------------------------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    title VARCHAR(50) NULL, -- Added by refactor v2
    email VARCHAR(150) NOT NULL UNIQUE,
    phone_number VARCHAR(20) NULL, -- Often used, good to have 
    office_number VARCHAR(50) NULL, -- Added by refactor v2
    office_building VARCHAR(100) NULL, -- Added by refactor v2
    password_hash VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
    
    -- Hierarchical Assignment
    college_id INT NULL,
    school_id INT NULL,
    assigned_class_id INT NULL, -- Added by refactor for Class Reps
    
    -- Security / Access
    is_password_change_required BOOLEAN NOT NULL DEFAULT FALSE, -- Added by refactor
    scope_id INT NULL, -- Added by refactor
    
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (role_id) REFERENCES roles(id),
    FOREIGN KEY (college_id) REFERENCES colleges(id) ON DELETE SET NULL,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_class_id) REFERENCES classes(id) ON DELETE SET NULL,
    
    CHECK (status IN ('ACTIVE', 'INACTIVE', 'LOCKED', 'SUSPENDED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. Schedules
-- -----------------------------------------------------------------------------
CREATE TABLE schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    subject_name VARCHAR(100) NOT NULL,
    teacher_id INT NOT NULL,
    course_code VARCHAR(50) NULL, -- Added by refactor v2
    day_of_week INT NOT NULL,
    start_time VARCHAR(5) NOT NULL,
    end_time VARCHAR(5) NOT NULL,
    room_number VARCHAR(50) NULL, -- Added by refactor v2
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    
    CHECK (day_of_week BETWEEN 1 AND 7)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. Attendance Policies
-- -----------------------------------------------------------------------------
CREATE TABLE attendance_policies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    late_threshold_minutes INT NOT NULL DEFAULT 15,
    effective_from DATETIME NOT NULL,
    created_by_admin_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by_admin_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. Attendance Sessions
-- -----------------------------------------------------------------------------
CREATE TABLE attendance_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT NOT NULL,
    date DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'open',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
    UNIQUE KEY unique_session (schedule_id, date),
    
    CHECK (status IN ('open', 'locked'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 10. Teacher Attendance
-- -----------------------------------------------------------------------------
CREATE TABLE teacher_attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    teacher_id INT NOT NULL,
    marked_by_rep_id INT NOT NULL,
    arrival_timestamp DATETIME NULL, -- Added by refactor v2
    system_status VARCHAR(20) NOT NULL,
    is_disputed BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (session_id) REFERENCES attendance_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    FOREIGN KEY (marked_by_rep_id) REFERENCES users(id),
    
    UNIQUE KEY unique_teacher_session (session_id),
    CHECK (system_status IN ('ON_TIME', 'LATE', 'ABSENT'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 11. Disputes
-- -----------------------------------------------------------------------------
CREATE TABLE disputes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_attendance_id INT NOT NULL,
    raised_by_teacher_id INT NOT NULL,
    reason TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'OPEN',
    resolution TEXT NULL,
    resolved_by_admin_id INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL,
    
    FOREIGN KEY (teacher_attendance_id) REFERENCES teacher_attendance(id) ON DELETE CASCADE,
    FOREIGN KEY (raised_by_teacher_id) REFERENCES users(id),
    FOREIGN KEY (resolved_by_admin_id) REFERENCES users(id),
    
    CHECK (status IN ('OPEN', 'RESOLVED'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 12. Audit Logs
-- -----------------------------------------------------------------------------
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    actor_id INT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id VARCHAR(50) NULL,
    metadata JSON NOT NULL, -- MySQL 5.7+ supports JSON. Note: Default removed to avoid syntax issues in some versions if () empty
    previous_hash VARCHAR(64) NULL,
    hash VARCHAR(64) NULL,
    type VARCHAR(20) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 13. Indexes
-- -----------------------------------------------------------------------------
CREATE INDEX idx_audit_logs_timestamp ON audit_logs(created_at);
CREATE INDEX idx_teacher_attendance_session ON teacher_attendance(session_id);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_teacher_attendance_arrival ON teacher_attendance(arrival_timestamp);
CREATE INDEX idx_audit_logs_action ON audit_logs(action);

-- -----------------------------------------------------------------------------
-- 14. Seed Data
-- -----------------------------------------------------------------------------

-- Roles
INSERT INTO roles (id, name) VALUES
(1, 'SUPER_ADMIN'),
(2, 'COLLEGE_ADMIN'),
(3, 'SCHOOL_ADMIN'),
(4, 'TEACHER'),
(5, 'CLASS_REP')
-- (6, 'STUDENT') Removed by refactor
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Default Super Admin
-- Password: password (hashed with bcrypt)
INSERT INTO users (name, email, password_hash, role_id, status) VALUES
('System Administrator', 'admin@attendance.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'ACTIVE')
ON DUPLICATE KEY UPDATE email=VALUES(email);
