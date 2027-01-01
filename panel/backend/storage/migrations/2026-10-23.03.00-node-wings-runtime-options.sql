-- Guarded with information_schema checks so it is safe to re-run and also works on MySQL 8.
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_nodes' AND COLUMN_NAME = 'wings_check_install_exit_code') = 0,
	'ALTER TABLE `aegisone_nodes` ADD COLUMN `wings_check_install_exit_code` TINYINT(1) NOT NULL DEFAULT 0 AFTER `fastdl_port`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_nodes' AND COLUMN_NAME = 'wings_cpu_shares') = 0,
	'ALTER TABLE `aegisone_nodes` ADD COLUMN `wings_cpu_shares` INT(10) UNSIGNED NOT NULL DEFAULT 1024 AFTER `wings_check_install_exit_code`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
