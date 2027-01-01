ALTER TABLE `aegisone_web_nodes`
	MODIFY COLUMN `daemonBase` VARCHAR(191) NOT NULL DEFAULT '/var/lib/aegisonequilld';
