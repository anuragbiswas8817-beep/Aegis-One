-- Indexes for lookups that scanned whole tables:
--   webspaces.owner_id        user webspace list and per-user webspace counts
--   node_alerts(status, ...)  status page and admin alert lists filter on status, newest first
--   mail_queue(status, ...)   mail sender picks pending mail by age; cleanup deletes old sent/failed mail
--   notifications.created_at  storage cleanup by age
--   vm_logs.created_at        storage cleanup by age
--   users.first_seen          admin analytics (new users per day / month)
--   users.last_seen           admin analytics (active users)
--   servers.created_at        admin analytics (servers created per day)
-- Each index is guarded so the migration is safe to re-run.

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_webspaces' AND INDEX_NAME = 'aegisone_webspaces_owner_id_index') = 0,
	'ALTER TABLE `aegisone_webspaces` ADD INDEX `aegisone_webspaces_owner_id_index` (`owner_id`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_node_alerts' AND INDEX_NAME = 'node_alerts_status_created_at') = 0,
	'ALTER TABLE `aegisone_node_alerts` ADD INDEX `node_alerts_status_created_at` (`status`, `created_at`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_mail_queue' AND INDEX_NAME = 'mail_queue_status_created_at_index') = 0,
	'ALTER TABLE `aegisone_mail_queue` ADD INDEX `mail_queue_status_created_at_index` (`status`, `created_at`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_notifications' AND INDEX_NAME = 'aegisone_notifications_created_at_index') = 0,
	'ALTER TABLE `aegisone_notifications` ADD INDEX `aegisone_notifications_created_at_index` (`created_at`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_vm_logs' AND INDEX_NAME = 'aegisone_vm_logs_created_at_idx') = 0,
	'ALTER TABLE `aegisone_vm_logs` ADD INDEX `aegisone_vm_logs_created_at_idx` (`created_at`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_users' AND INDEX_NAME = 'users_first_seen_index') = 0,
	'ALTER TABLE `aegisone_users` ADD INDEX `users_first_seen_index` (`first_seen`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_users' AND INDEX_NAME = 'users_last_seen_index') = 0,
	'ALTER TABLE `aegisone_users` ADD INDEX `users_last_seen_index` (`last_seen`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_servers' AND INDEX_NAME = 'servers_created_at_index') = 0,
	'ALTER TABLE `aegisone_servers` ADD INDEX `servers_created_at_index` (`created_at`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
