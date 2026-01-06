-- db_migration.sql
-- Ready-to-run SQL migration for esl_management
-- Usage:
-- 1) BACKUP your database before running this file (use phpMyAdmin export or mysqldump).
--    Example: mysqldump -u root -p esl_management > esl_management_backup.sql
-- 2) Run with the mysql client: mysql -u root -p esl_management < db_migration.sql
-- 3) If your MySQL is older than 8.0, some "IF NOT EXISTS" clauses on ALTER TABLE may fail;
--    follow the commented alternatives below.

-- -----------------------------------------------------------------------------
-- NOTES
-- - student.student_id and teacher.teacher_id are VARCHAR keys used by the PHP code.
-- - schedules.id is INT AUTO_INCREMENT and used by save/update/delete endpoints.
-- - student.mode is the source of truth for online/offline coloring.
-- - For safety, disable foreign_key_checks during structural changes, then re-enable.
-- -----------------------------------------------------------------------------

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------
-- Create student table if missing
-- ------------------------------
CREATE TABLE IF NOT EXISTS `student` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` VARCHAR(32) NOT NULL UNIQUE,
  `fname_student` VARCHAR(100) NOT NULL,
  `lname_student` VARCHAR(100) NOT NULL,
  `gender` ENUM('Male','Female','Other') DEFAULT NULL,
  `age` TINYINT UNSIGNED DEFAULT NULL,
  `course` VARCHAR(150) DEFAULT NULL,
  `weeks` SMALLINT UNSIGNED DEFAULT 0,
  `mode` ENUM('online','offline') NOT NULL DEFAULT 'online',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`student_id`),
  INDEX (`mode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------
-- Create teacher table if missing
-- ------------------------------
CREATE TABLE IF NOT EXISTS `teacher` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `teacher_id` VARCHAR(32) NOT NULL UNIQUE,
  `fname_teacher` VARCHAR(100) NOT NULL,
  `lname_teacher` VARCHAR(100) NOT NULL,
  `gender` ENUM('Male','Female','Other') DEFAULT NULL,
  `educational_level` VARCHAR(150) DEFAULT NULL,
  `age` TINYINT UNSIGNED DEFAULT NULL,
  `email` VARCHAR(150) DEFAULT NULL,
  `contact_number` VARCHAR(20) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`teacher_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------
-- Create schedules table if missing
-- ------------------------------
CREATE TABLE IF NOT EXISTS `schedules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` VARCHAR(32) DEFAULT NULL,
  `student_name` VARCHAR(255) DEFAULT NULL,
  `teacher_id` VARCHAR(32) DEFAULT NULL,
  `teacher` VARCHAR(255) DEFAULT NULL,
  `subject` VARCHAR(255) DEFAULT NULL,
  `class_type` VARCHAR(64) DEFAULT NULL,
  `notes` TEXT,
  `is_regular` TINYINT(1) NOT NULL DEFAULT 1,
  `day_of_week` TINYINT UNSIGNED DEFAULT NULL,
  `start` DATETIME DEFAULT NULL,
  `end` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`student_id`),
  INDEX (`teacher_id`),
  INDEX (`day_of_week`),
  INDEX (`start`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- If you want foreign key constraints linking by string keys, you can add them.
-- Warning: adding FK constraints to existing heterogeneous data may fail; verify first.
-- Example (uncomment to enable if data is consistent):
-- ALTER TABLE `schedules`
--   ADD CONSTRAINT `fk_schedules_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`student_id`) ON UPDATE CASCADE ON DELETE RESTRICT,
--   ADD CONSTRAINT `fk_schedules_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teacher`(`teacher_id`) ON UPDATE CASCADE ON DELETE SET NULL;

-- -----------------------------------------------------------------------------
-- ALTER existing tables / normalize types
-- -----------------------------------------------------------------------------
-- Add mode column to student (MySQL 8+ supports IF NOT EXISTS):
ALTER TABLE `student` ADD COLUMN IF NOT EXISTS `mode` ENUM('online','offline') NOT NULL DEFAULT 'online';

-- Ensure teacher table has all required columns (MySQL 8+):
ALTER TABLE `teacher` ADD COLUMN IF NOT EXISTS `gender` ENUM('Male','Female','Other') DEFAULT NULL;
ALTER TABLE `teacher` ADD COLUMN IF NOT EXISTS `educational_level` VARCHAR(150) DEFAULT NULL;
ALTER TABLE `teacher` ADD COLUMN IF NOT EXISTS `age` TINYINT UNSIGNED DEFAULT NULL;
ALTER TABLE `teacher` ADD COLUMN IF NOT EXISTS `email` VARCHAR(150) DEFAULT NULL;
ALTER TABLE `teacher` ADD COLUMN IF NOT EXISTS `contact_number` VARCHAR(20) DEFAULT NULL;

-- If your MySQL is older and does NOT support ADD COLUMN IF NOT EXISTS, run this instead (uncomment):
-- SELECT COUNT(*) INTO @col_exists FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'student' AND COLUMN_NAME = 'mode';
-- IF @col_exists = 0 THEN ALTER TABLE `student` ADD COLUMN `mode` ENUM('online','offline') NOT NULL DEFAULT 'online'; END IF;

-- Ensure schedules has student_id/teacher_id as VARCHAR (modify if already present)
ALTER TABLE `schedules`
  MODIFY COLUMN `student_id` VARCHAR(32) NOT NULL,
  MODIFY COLUMN `teacher_id` VARCHAR(32) NULL;

-- Drop legacy student_mode column if present (MySQL 8+ syntax):
ALTER TABLE `schedules` DROP COLUMN IF EXISTS `student_mode`;

-- For older MySQL remove column guard (uncomment and run only if column exists):
-- ALTER TABLE `schedules` DROP COLUMN `student_mode`;

-- Ensure schedules.id is primary auto-increment (if the table existed without it):
-- If the table already had an `id` primary key this will silently fail; otherwise adjust manually.
-- The following is safe only if `id` doesn't exist:
-- ALTER TABLE `schedules` ADD COLUMN IF NOT EXISTS `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST;

-- -----------------------------------------------------------------------------
-- Useful helper queries (verification and diagnostics)
-- -----------------------------------------------------------------------------
-- 1) Check table structure:
-- DESCRIBE student;
-- DESCRIBE teacher;
-- DESCRIBE schedules;

-- 2) Check that 'mode' exists and has values:
-- SELECT student_id, fname_student, lname_student, mode FROM student LIMIT 50;

-- 3) Example overlap check for a student (replace ? with values):
-- This returns any schedule on the same day_of_week that overlaps a proposed slot.
-- SELECT * FROM schedules
-- WHERE student_id = 'S25120001'
--   AND is_regular = 1 AND day_of_week = 1
--   AND NOT (end_time <= '07:00:00' OR start_time >= '07:50:00');

-- For date-based (irregular) instances:
-- SELECT * FROM schedules
-- WHERE student_id = 'S25120001'
--   AND is_regular = 0 AND date = '2025-12-08'
--   AND NOT (end_time <= '07:00:00' OR start_time >= '07:50:00');

-- 4) Seed sample data (uncomment to insert):
-- INSERT INTO student (student_id, fname_student, lname_student, gender, age, course, weeks, mode)
-- VALUES ('S25120001','Alice','Garcia','Female',25,'General English',12,'online');

-- INSERT INTO teacher (teacher_id, fname_teacher, lname_teacher)
-- VALUES ('T001','Maria','Santos');

-- INSERT INTO schedules (student_id, student_name, teacher_id, teacher_name, subject, class_type, is_regular, day_of_week, start_time, end_time)
-- VALUES ('S25120001','Alice Garcia','T001','Maria Santos','English Basic','1-on-1',1,1,'07:00:00','07:50:00');

SET FOREIGN_KEY_CHECKS = 1;

-- End of migration file
  