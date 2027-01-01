-- Guarded with information_schema checks so it is safe to re-run and also works on MySQL 8.
-- Note the server's users keep on an allocation (separate from the admin `notes`).
-- Cleared whenever the allocation leaves the server.
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_allocations' AND COLUMN_NAME = 'server_notes') = 0,
	'ALTER TABLE `aegisone_allocations` ADD COLUMN `server_notes` VARCHAR(255) NULL DEFAULT NULL AFTER `notes`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
