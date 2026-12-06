SET @ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'exam_schedules' AND column_name = 'exam_period'
), 'SELECT 1', 'ALTER TABLE exam_schedules CHANGE semester exam_period VARCHAR(255) NOT NULL');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @ddl = IF(EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'exam_schedules' AND column_name = 'semester'
), 'SELECT 1', 'ALTER TABLE exam_schedules ADD semester TINYINT UNSIGNED NULL');
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
