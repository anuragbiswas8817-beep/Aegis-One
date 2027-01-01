-- Per subuser file patterns hidden from that subuser.
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_server_subusers' AND COLUMN_NAME = 'ignored_files') = 0,
	'ALTER TABLE `aegisone_server_subusers` ADD COLUMN `ignored_files` TEXT NULL DEFAULT NULL',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
