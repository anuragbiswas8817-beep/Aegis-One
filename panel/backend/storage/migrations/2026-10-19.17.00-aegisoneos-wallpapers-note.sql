CREATE TABLE IF NOT EXISTS `aegisone_aegisoneos_meta` (
    `k` VARCHAR(64) NOT NULL,
    `v` TEXT NULL,
    PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `aegisone_aegisoneos_meta` (`k`, `v`) VALUES ('feature_wallpapers', '1');
