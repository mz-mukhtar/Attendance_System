-- ============================================================================
-- REFACTOR SCRIPT: Teacher Punctuality Monitoring System
-- Target: MySQL 8.0+
-- 
-- Changes:
--   1. Remove campuses table and all references
--   2. Add year_level to classes
--   3. Add user onboarding fields (assigned_class_id, is_password_change_required, scope_id)
--   4. Drop student_attendance table
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. Drop student_attendance (no longer needed)
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS student_attendance;

-- -----------------------------------------------------------------------------
-- 2. Drop FK constraints on campus_id, then remove campus columns
-- -----------------------------------------------------------------------------

-- Drop any FK on users.campus_id
SET @fk_name = (
    SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'campus_id'
      AND REFERENCED_TABLE_NAME IS NOT NULL
    LIMIT 1
);
SET @sql = IF(@fk_name IS NOT NULL,
    CONCAT('ALTER TABLE users DROP FOREIGN KEY ', @fk_name),
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE users DROP COLUMN IF EXISTS campus_id;

-- Drop any FK on colleges.campus_id
SET @fk_name = (
    SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'colleges'
      AND COLUMN_NAME = 'campus_id'
      AND REFERENCED_TABLE_NAME IS NOT NULL
    LIMIT 1
);
SET @sql = IF(@fk_name IS NOT NULL,
    CONCAT('ALTER TABLE colleges DROP FOREIGN KEY ', @fk_name),
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE colleges DROP COLUMN IF EXISTS campus_id;

-- Now safe to drop campuses table
DROP TABLE IF EXISTS campuses;

-- -----------------------------------------------------------------------------
-- 4. Add year_level to classes (1-7)
-- -----------------------------------------------------------------------------
ALTER TABLE classes 
    ADD COLUMN year_level INT NOT NULL DEFAULT 1 AFTER name;

-- -----------------------------------------------------------------------------
-- 5. Add onboarding & scope fields to users
-- -----------------------------------------------------------------------------
-- assigned_class_id: Links CLASS_REP to their class
ALTER TABLE users 
    ADD COLUMN assigned_class_id INT NULL AFTER school_id,
    ADD COLUMN is_password_change_required BOOLEAN NOT NULL DEFAULT FALSE AFTER assigned_class_id,
    ADD COLUMN scope_id INT NULL AFTER is_password_change_required;

-- Add FK for assigned_class_id
ALTER TABLE users
    ADD CONSTRAINT fk_users_assigned_class 
    FOREIGN KEY (assigned_class_id) REFERENCES classes(id) ON DELETE SET NULL;

-- -----------------------------------------------------------------------------
-- 6. Drop the STUDENT role (no longer used)
-- -----------------------------------------------------------------------------
DELETE FROM roles WHERE name = 'STUDENT';

SET FOREIGN_KEY_CHECKS = 1;
