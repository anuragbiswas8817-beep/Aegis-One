-- Make server description column nullable to allow optional descriptions
ALTER TABLE `aegisone_servers` MODIFY COLUMN `description` TEXT NULL DEFAULT NULL;
