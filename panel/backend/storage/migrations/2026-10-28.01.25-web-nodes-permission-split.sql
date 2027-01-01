-- Split web hosting node permissions off Wings admin.nodes.*.
-- 1) Roles with Wings node access get matching admin.web_nodes.*.
-- 2) Roles with webspaces view also get admin.web_nodes.view so mail/DNS/webspace
--    pickers keep working without needing Wings node rights.

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.web_nodes.view'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.view'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.web_nodes.view'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.web_nodes.create'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.create'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.web_nodes.create'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.web_nodes.edit'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.edit'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.web_nodes.edit'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.web_nodes.delete'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.delete'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.web_nodes.delete'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.web_nodes.view'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.webspaces.view'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.web_nodes.view'
	);
