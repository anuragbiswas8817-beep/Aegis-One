-- Existing addon rows were inserted with enabled=false even though the panel
-- did not honor that flag. Treat every current row as enabled, then default
-- new rows to enabled so only an explicit disable turns a plugin off.
UPDATE `aegisone_addons`
SET `enabled` = 'true'
WHERE `enabled` = 'false';

ALTER TABLE `aegisone_addons`
  MODIFY `enabled` enum('false','true') NOT NULL DEFAULT 'true';
