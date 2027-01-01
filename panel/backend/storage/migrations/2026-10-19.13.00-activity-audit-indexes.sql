-- Guarded with information_schema checks so it is safe to re-run and also works on MySQL 8.
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_activity' AND INDEX_NAME = 'idx_activity_created_at') = 0,
	'ALTER TABLE `aegisone_activity` ADD INDEX `idx_activity_created_at` (`created_at`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_activity' AND INDEX_NAME = 'idx_activity_name') = 0,
	'ALTER TABLE `aegisone_activity` ADD INDEX `idx_activity_name` (`name`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
