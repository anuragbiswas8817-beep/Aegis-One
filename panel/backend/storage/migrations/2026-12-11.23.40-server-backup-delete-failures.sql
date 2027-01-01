-- Track backup deletions that the node (or remote storage) did not complete, so admins can
-- retry them in bulk. All columns are nullable or default to 0: existing backups are unchanged
-- and a backup without delete_failed_at behaves exactly as before.
-- Guarded with information_schema checks so it is safe to re-run and also works on MySQL 8.
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_server_backups' AND COLUMN_NAME = 'delete_failed_at') = 0,
	'ALTER TABLE `aegisone_server_backups` ADD COLUMN `delete_failed_at` TIMESTAMP NULL DEFAULT NULL AFTER `deleted_at`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_server_backups' AND COLUMN_NAME = 'delete_error') = 0,
	'ALTER TABLE `aegisone_server_backups` ADD COLUMN `delete_error` VARCHAR(1000) NULL DEFAULT NULL AFTER `delete_failed_at`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_server_backups' AND COLUMN_NAME = 'delete_attempts') = 0,
	'ALTER TABLE `aegisone_server_backups` ADD COLUMN `delete_attempts` INT(11) NOT NULL DEFAULT 0 AFTER `delete_error`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_server_backups' AND INDEX_NAME = 'server_backups_delete_failed_index') = 0,
	'ALTER TABLE `aegisone_server_backups` ADD INDEX `server_backups_delete_failed_index` (`delete_failed_at`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
