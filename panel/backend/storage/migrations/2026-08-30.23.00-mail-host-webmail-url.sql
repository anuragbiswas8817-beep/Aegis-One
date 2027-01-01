ALTER TABLE `aegisone_mail_hosts`
    ADD COLUMN `webmail_url` VARCHAR(512) NULL DEFAULT NULL AFTER `dkim_record`;
