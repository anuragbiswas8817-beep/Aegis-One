-- Node-hosted DNS (PowerDNS on AegisOneQuilld web node).

ALTER TABLE `aegisone_dns_hosts`
    ADD COLUMN `web_node_id` INT(11) NULL AFTER `account_id`,
    ADD KEY `aegisone_dns_hosts_web_node_id` (`web_node_id`);
