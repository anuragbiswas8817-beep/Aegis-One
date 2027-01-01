ALTER TABLE `aegisone_web_nodes`
	ADD COLUMN `quilldConfigOverrides` TEXT NULL DEFAULT NULL AFTER `addonsPath`;
