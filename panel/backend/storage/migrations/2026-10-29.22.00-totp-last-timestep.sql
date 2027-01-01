-- TOTP replay protection: last accepted TOTP timestep per user, so a code cannot be used twice.
-- Guarded with an information_schema check so it is safe to re-run and also works on MySQL 8.
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_users' AND COLUMN_NAME = 'two_fa_last_timestep') = 0,
	'ALTER TABLE `aegisone_users` ADD COLUMN `two_fa_last_timestep` bigint (20) DEFAULT NULL',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
