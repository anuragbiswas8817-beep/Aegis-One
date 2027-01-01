ALTER TABLE `aegisone_allocations` 
ADD CONSTRAINT `allocations_server_id_foreign` 
FOREIGN KEY (`server_id`) REFERENCES `aegisone_servers` (`id`) ON DELETE SET NULL; 