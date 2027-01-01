-- Unique short UUID for WebSpaces (idempotent when index already exists on some engines)
ALTER TABLE `aegisone_webspaces`
	ADD UNIQUE INDEX `aegisone_webspaces_uuidShort_unique` (`uuidShort`);
