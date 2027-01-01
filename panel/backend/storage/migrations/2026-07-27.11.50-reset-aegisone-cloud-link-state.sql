-- Reset AegisOne/AegisOneCloud link state after panel identity drift bugs.
-- This intentionally wipes only connection-specific state so panels re-link cleanly
-- after upgrading, while preserving feature flags and custom endpoint URLs.

DELETE FROM `aegisone_settings`
WHERE `name` IN (
	'aegisonecloud_access_public_key',
	'aegisonecloud_access_private_key',
	'aegisonecloud_access_last_rotated',
	'aegisonecloud_cloud_public_key',
	'aegisonecloud_cloud_private_key',
	'aegisonecloud_cloud_last_rotated',
	'aegisonecloud_member_user_uuid',
	'aegisonecloud_team_uuid',
	'aegisonecloud_authorizer_aegisone_user_id',
	'aegisonecloud_authorizer_aegisone_uuid',
	'aegisonecloud_member_map',
	'aegisonecloud_linked_at',
	'aegisonecloud_relink_pending_at',
	'aegisonecloud_cloud_id',
	'aegisonecloud_cloud_name',
	'aegisonecloud_team_name',
	'aegisonecloud_team_slug',
	'aegisonecloud_authorizer_email',
	'aegisonecloud_authorizer_name',
	'aegisonecloud_last_synced_at'
);

