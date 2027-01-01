-- Guarded with information_schema checks so it is safe to re-run and also works on MySQL 8.
-- AegisOneTail host agent credentials on VDS / Proxmox nodes.
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_nodes' AND COLUMN_NAME = 'aegisonetail_enabled') = 0,
	'ALTER TABLE `aegisone_vm_nodes` ADD COLUMN `aegisonetail_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `rescue_iso`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_nodes' AND COLUMN_NAME = 'aegisonetail_url') = 0,
	'ALTER TABLE `aegisone_vm_nodes` ADD COLUMN `aegisonetail_url` VARCHAR(512) NOT NULL DEFAULT '''' AFTER `aegisonetail_enabled`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_nodes' AND COLUMN_NAME = 'aegisonetail_token') = 0,
	'ALTER TABLE `aegisone_vm_nodes` ADD COLUMN `aegisonetail_token` TEXT NULL DEFAULT NULL AFTER `aegisonetail_url`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_nodes' AND COLUMN_NAME = 'aegisonetail_tls_no_verify') = 0,
	'ALTER TABLE `aegisone_vm_nodes` ADD COLUMN `aegisonetail_tls_no_verify` TINYINT(1) NOT NULL DEFAULT 0 AFTER `aegisonetail_token`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
