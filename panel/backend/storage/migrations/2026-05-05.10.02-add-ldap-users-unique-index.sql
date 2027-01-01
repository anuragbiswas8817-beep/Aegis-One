-- Add unique constraint for LDAP provider + DN combination
ALTER TABLE `aegisone_users`
  ADD UNIQUE KEY `aegisone_users_ldap_provider_dn_unique` (`ldap_provider_uuid`, `ldap_dn`);
