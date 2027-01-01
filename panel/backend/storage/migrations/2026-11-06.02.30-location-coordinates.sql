-- Optional map coordinates for locations (used by the admin node status map).
-- Guarded so the migration is safe to re-run on MySQL 8 / MariaDB.
SET @aegisone_loc_lat_exists := (
	SELECT COUNT(*)
	FROM information_schema.COLUMNS
	WHERE TABLE_SCHEMA = DATABASE()
	  AND TABLE_NAME = 'aegisone_locations'
	  AND COLUMN_NAME = 'latitude'
);
SET @aegisone_loc_lat_sql := IF(
	@aegisone_loc_lat_exists = 0,
	'ALTER TABLE `aegisone_locations` ADD `latitude` DECIMAL(10,7) NULL DEFAULT NULL AFTER `flag_code`, ADD `longitude` DECIMAL(10,7) NULL DEFAULT NULL AFTER `latitude`',
	'SELECT 1'
);
PREPARE aegisone_loc_lat_stmt FROM @aegisone_loc_lat_sql;
EXECUTE aegisone_loc_lat_stmt;
DEALLOCATE PREPARE aegisone_loc_lat_stmt;
