-- API clients: keep public-key Bearer sign-in only for keys that existed before this change.
-- Until now every API client could also sign in with its public_key as a Bearer token.
-- New keys only accept the private key. Keys created before this migration are marked
-- with public_key_auth = 1, so integrations that send the public_key keep working while
-- their owners rotate to the private key. Regenerating the keys or turning the option off
-- on the key clears the mark; the panel-wide switch api_clients_allow_public_key_auth=false
-- turns it off for every key.
-- Guarded with information_schema checks so it is safe to re-run and also works on MySQL 8.
-- The backfill has its own phase marker (a row in aegisone_migrations). The key that
-- existed last when the columns are added is remembered, and only keys up to that id are
-- marked. If the run stops between adding the columns and the backfill, the next run
-- finishes the backfill from that boundary, and keys created in between stay unmarked.
-- First touch: neither column exists yet and no phase was recorded. Remember the last
-- existing key before anything changes, so a later retry still knows the boundary.
SET @aegisone_untouched = (
	SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
	WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_apikeys_client' AND COLUMN_NAME IN ('public_key_auth', 'public_key_auth_last_used_at')
) AND (
	SELECT COUNT(*) = 0 FROM `aegisone_migrations` WHERE `script` LIKE 'phase:api-client-public-key-auth:%'
);
SET @aegisone_boundary = IF(@aegisone_untouched, (SELECT COALESCE(MAX(`id`), 0) FROM `aegisone_apikeys_client`), NULL);

INSERT INTO `aegisone_migrations` (`script`, `migrated`)
SELECT CONCAT('phase:api-client-public-key-auth:boundary:', @aegisone_boundary), 'true'
WHERE @aegisone_untouched;

SET @aegisone_add_public_key_auth = (
	SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
	WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_apikeys_client' AND COLUMN_NAME = 'public_key_auth'
);
SET @aegisone_sql = IF(
	@aegisone_add_public_key_auth,
	'ALTER TABLE `aegisone_apikeys_client` ADD COLUMN `public_key_auth` TINYINT(1) NOT NULL DEFAULT 0 AFTER `private_key_hash`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

SET @aegisone_sql = IF(
	(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'aegisone_apikeys_client' AND COLUMN_NAME = 'public_key_auth_last_used_at') = 0,
	'ALTER TABLE `aegisone_apikeys_client` ADD COLUMN `public_key_auth_last_used_at` DATETIME NULL DEFAULT NULL AFTER `public_key_auth`',
	'SELECT 1'
);
PREPARE aegisone_stmt FROM @aegisone_sql;
EXECUTE aegisone_stmt;
DEALLOCATE PREPARE aegisone_stmt;

-- Columns already there but no phase at all: the earlier version of this file stopped
-- after adding them. Use the keys that exist now as the boundary.
INSERT INTO `aegisone_migrations` (`script`, `migrated`)
SELECT CONCAT('phase:api-client-public-key-auth:boundary:', (SELECT COALESCE(MAX(`id`), 0) FROM `aegisone_apikeys_client`)), 'true'
WHERE NOT EXISTS (
	SELECT 1 FROM `aegisone_migrations` WHERE `script` LIKE 'phase:api-client-public-key-auth:%'
);

SET @aegisone_phase = (
	SELECT `script` FROM `aegisone_migrations`
	WHERE `script` LIKE 'phase:api-client-public-key-auth:%'
	ORDER BY `id` ASC LIMIT 1
);

UPDATE `aegisone_apikeys_client`
SET `public_key_auth` = 1
WHERE @aegisone_phase LIKE 'phase:api-client-public-key-auth:boundary:%'
	AND `id` <= CAST(SUBSTRING_INDEX(@aegisone_phase, ':', -1) AS UNSIGNED);

UPDATE `aegisone_migrations`
SET `script` = 'phase:api-client-public-key-auth:done'
WHERE `script` LIKE 'phase:api-client-public-key-auth:boundary:%';
