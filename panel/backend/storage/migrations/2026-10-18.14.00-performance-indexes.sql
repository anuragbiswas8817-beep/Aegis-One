-- Guarded with information_schema checks so it is safe to re-run and also works on MySQL 8.
-- Indexes for the hot list queries (found by profiling with 300k activity rows):
--  * admin/user activity logs sort by created_at (full scan + filesort without it)
--  * per-user / per-server activity and backup lists filter then sort
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_activity' AND INDEX_NAME = 'activity_created_at_index') = 0,
	'ALTER TABLE `aegisone_activity` ADD INDEX `activity_created_at_index` (`created_at`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_activity' AND INDEX_NAME = 'activity_user_uuid_created_at_index') = 0,
	'ALTER TABLE `aegisone_activity` ADD INDEX `activity_user_uuid_created_at_index` (`user_uuid`, `created_at`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_server_activities' AND INDEX_NAME = 'server_activities_server_timestamp_index') = 0,
	'ALTER TABLE `aegisone_server_activities` ADD INDEX `server_activities_server_timestamp_index` (`server_id`, `timestamp`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_server_activities' AND INDEX_NAME = 'server_activities_user_timestamp_index') = 0,
	'ALTER TABLE `aegisone_server_activities` ADD INDEX `server_activities_user_timestamp_index` (`user_id`, `timestamp`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_server_backups' AND INDEX_NAME = 'backups_server_deleted_created_index') = 0,
	'ALTER TABLE `aegisone_server_backups` ADD INDEX `backups_server_deleted_created_index` (`server_id`, `deleted_at`, `created_at`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
