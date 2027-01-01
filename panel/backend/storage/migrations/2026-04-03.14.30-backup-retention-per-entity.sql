ALTER TABLE `aegisone_servers`
	ADD COLUMN `backup_retention_mode` VARCHAR(32) NULL DEFAULT NULL COMMENT 'NULL=inherit panel, hard_limit, fifo_rolling' AFTER `backup_limit`;

ALTER TABLE `aegisone_vm_instances`
	ADD COLUMN `backup_retention_mode` VARCHAR(32) NULL DEFAULT NULL COMMENT 'NULL=inherit panel, hard_limit, fifo_rolling' AFTER `backup_limit`;

