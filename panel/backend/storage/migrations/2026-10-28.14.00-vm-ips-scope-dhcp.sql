-- Guarded with information_schema checks so it is safe to re-run and also works on MySQL 8.
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_ips' AND COLUMN_NAME = 'address_scope') = 0,
	'ALTER TABLE `aegisone_vm_ips` ADD COLUMN `address_scope` ENUM(''public'', ''private'') NOT NULL DEFAULT ''public'' AFTER `is_primary`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_ips' AND COLUMN_NAME = 'assignment_mode') = 0,
	'ALTER TABLE `aegisone_vm_ips` ADD COLUMN `assignment_mode` ENUM(''static'', ''dhcp'') NOT NULL DEFAULT ''static'' AFTER `address_scope`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_ips' AND COLUMN_NAME = 'pve_node') = 0,
	'ALTER TABLE `aegisone_vm_ips` ADD COLUMN `pve_node` VARCHAR(100) NULL DEFAULT NULL AFTER `assignment_mode`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_ips' AND INDEX_NAME = 'vm_ips_pve_node_idx') = 0,
	'ALTER TABLE `aegisone_vm_ips` ADD KEY `vm_ips_pve_node_idx` (`vm_node_id`, `pve_node`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_ips' AND INDEX_NAME = 'vm_ips_assignment_mode_idx') = 0,
	'ALTER TABLE `aegisone_vm_ips` ADD KEY `vm_ips_assignment_mode_idx` (`vm_node_id`, `assignment_mode`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
