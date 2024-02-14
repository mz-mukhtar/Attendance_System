
-- ============================================================================
-- REFACTOR SCRIPT V2: Final Implementation v3.0 (Idempotent & Collation Fix)
-- Target: MySQL 8.0+
-- 
-- Changes:
--   1. schedules: Add course_code, room_number
--   2. users: Add title, office_number, office_building
--   3. teacher_attendance: Add arrival_timestamp (DATETIME)
-- ============================================================================

DELIMITER //

DROP PROCEDURE IF EXISTS AddColumnIfNotExists//

CREATE PROCEDURE AddColumnIfNotExists(
    IN tableName VARCHAR(255),
    IN colName VARCHAR(255),
    IN colDef VARCHAR(255)
)
BEGIN
    DECLARE col_count INT;
    
    -- Check if column exists, handling collation issues by forcing a common collation
    -- We use explicit casting to ensure compatibility with INFORMATION_SCHEMA
    SELECT COUNT(*) INTO col_count
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = tableName 
      AND COLUMN_NAME = colName COLLATE utf8_general_ci;

    IF col_count = 0 THEN
        SET @sql = CONCAT('ALTER TABLE `', tableName, '` ADD COLUMN `', colName, '` ', colDef);
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END //

DROP PROCEDURE IF EXISTS CreateIndexIfNotExists//

CREATE PROCEDURE CreateIndexIfNotExists(
    IN tableName VARCHAR(255),
    IN indexName VARCHAR(255),
    IN indexCols VARCHAR(255)
)
BEGIN
    DECLARE idx_count INT;

    -- Check if index exists, handling collation issues
    SELECT COUNT(*) INTO idx_count
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = tableName 
      AND INDEX_NAME = indexName COLLATE utf8_general_ci;

    IF idx_count = 0 THEN
        SET @sql = CONCAT('CREATE INDEX `', indexName, '` ON `', tableName, '`(', indexCols, ')');
        PREPARE stmt FROM @sql;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END //

DELIMITER ;

-- 1. Alter schedules table
CALL AddColumnIfNotExists('schedules', 'course_code', 'VARCHAR(50) NULL AFTER class_id');
CALL AddColumnIfNotExists('schedules', 'room_number', 'VARCHAR(50) NULL AFTER end_time');

-- 2. Alter users table
CALL AddColumnIfNotExists('users', 'title', 'VARCHAR(50) NULL AFTER name');
CALL AddColumnIfNotExists('users', 'office_number', 'VARCHAR(50) NULL AFTER phone_number');
CALL AddColumnIfNotExists('users', 'office_building', 'VARCHAR(100) NULL AFTER office_number');

-- 3. Alter teacher_attendance table
CALL AddColumnIfNotExists('teacher_attendance', 'arrival_timestamp', 'DATETIME NULL AFTER marked_by_rep_id');

-- 4. Add Indexes for Reporting Performance
CALL CreateIndexIfNotExists('teacher_attendance', 'idx_teacher_attendance_arrival', 'arrival_timestamp');
CALL CreateIndexIfNotExists('audit_logs', 'idx_audit_logs_action', 'action');

-- Clean up
DROP PROCEDURE IF EXISTS AddColumnIfNotExists;
DROP PROCEDURE IF EXISTS CreateIndexIfNotExists;
