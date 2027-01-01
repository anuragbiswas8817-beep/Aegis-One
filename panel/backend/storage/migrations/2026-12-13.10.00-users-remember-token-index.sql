-- Authenticated requests carrying a legacy remember token look the user up by
-- remember_token (User::getUserByRememberToken). Without an index that is a full scan
-- of aegisone_users on every request. Guarded so it is safe to re-run.

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_users' AND INDEX_NAME = 'users_remember_token_index') = 0,
	'ALTER TABLE `aegisone_users` ADD INDEX `users_remember_token_index` (`remember_token`)',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;
