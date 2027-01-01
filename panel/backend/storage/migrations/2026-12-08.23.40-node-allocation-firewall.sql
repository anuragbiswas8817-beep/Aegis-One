-- Per-node toggle for firewall rules derived from server allocations (AegisOneWings
-- system.allocation_firewall). Off by default; backend auto lets Wings pick.
-- Guarded with information_schema checks so it is safe to re-run and also works on MySQL 8.
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_nodes' AND COLUMN_NAME = 'allocation_firewall_enabled') = 0,
	'ALTER TABLE `aegisone_nodes` ADD COLUMN `allocation_firewall_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `wings_cpu_shares`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_nodes' AND COLUMN_NAME = 'allocation_firewall_backend') = 0,
	'ALTER TABLE `aegisone_nodes` ADD COLUMN `allocation_firewall_backend` VARCHAR(16) NOT NULL DEFAULT ''auto'' AFTER `allocation_firewall_enabled`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
