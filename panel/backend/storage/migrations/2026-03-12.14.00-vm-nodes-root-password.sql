ALTER TABLE `aegisone_vm_nodes`
    ADD COLUMN IF NOT EXISTS `root_password` TEXT NULL;

