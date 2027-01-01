-- Make node_id column nullable to allow databases without a node assignment
-- This is useful for migration purposes and databases that don't belong to a specific node
-- Drop the foreign key constraint first
ALTER TABLE `aegisone_databases`
DROP FOREIGN KEY `aegisone_databases_node_id_foreign`;

-- Modify the column to allow NULL values
ALTER TABLE `aegisone_databases` MODIFY COLUMN `node_id` INT (11) NULL DEFAULT NULL;

-- Re-add the foreign key constraint (NULL values are allowed and will skip the foreign key check)
ALTER TABLE `aegisone_databases` ADD CONSTRAINT `aegisone_databases_node_id_foreign` FOREIGN KEY (`node_id`) REFERENCES `aegisone_nodes` (`id`) ON DELETE CASCADE;