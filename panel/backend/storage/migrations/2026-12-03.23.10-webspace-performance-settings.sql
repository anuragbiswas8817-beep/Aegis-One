ALTER TABLE `aegisone_webspaces`
	ADD COLUMN IF NOT EXISTS `performance_settings` TEXT NULL AFTER `waf_settings`;
