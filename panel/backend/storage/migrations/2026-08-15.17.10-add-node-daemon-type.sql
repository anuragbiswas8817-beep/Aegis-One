ALTER TABLE `aegisone_nodes`
    ADD COLUMN `daemon_type` VARCHAR(32) NOT NULL DEFAULT 'aegisonewings' AFTER `daemonBase`;
