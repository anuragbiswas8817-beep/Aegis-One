-- Split VDS permissions off Wings admin.nodes.* without locking out existing roles.
-- Roles that already had game-node access get matching admin.vm_nodes.* / admin.vm_instances.*.

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.vm_nodes.view'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.view'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.vm_nodes.view'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.vm_nodes.create'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.create'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.vm_nodes.create'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.vm_nodes.edit'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.edit'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.vm_nodes.edit'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.vm_nodes.delete'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.delete'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.vm_nodes.delete'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.vm_instances.view'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.view'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.vm_instances.view'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.vm_instances.create'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.create'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.vm_instances.create'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.vm_instances.edit'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.edit'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.vm_instances.edit'
	);

INSERT INTO `aegisone_permissions` (`role_id`, `permission`)
SELECT p.`role_id`, 'admin.vm_instances.delete'
FROM `aegisone_permissions` p
WHERE p.`permission` = 'admin.nodes.delete'
	AND NOT EXISTS (
		SELECT 1 FROM `aegisone_permissions` x
		WHERE x.`role_id` = p.`role_id` AND x.`permission` = 'admin.vm_instances.delete'
	);
