-- Guarded with information_schema checks so it is safe to re-run and also works on MySQL 8.
-- Remember which expiry date the owner was already warned about (reset when expires_at changes).
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_instances' AND COLUMN_NAME = 'expiry_warned_at') = 0,
	'ALTER TABLE `aegisone_vm_instances` ADD COLUMN `expiry_warned_at` DATETIME NULL DEFAULT NULL AFTER `expires_at`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
