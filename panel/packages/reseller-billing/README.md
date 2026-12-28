# Reseller & Billing (phase 1 draft)

This package contains the authorized phase-1 reseller pool, lifecycle, root-admin API, and admin-screen draft. It is an extension package; no core panel, Wings, or installer files are part of this change.

## Security boundary

The provider uses the panel's supported extension hooks to decorate these container-resolved action contracts:

- server create, build update, and details update;
- database create, backup initiation, and allocation assignment;
- user deletion and user updates (including the reseller `root_admin` invariant).

Server ownership is saved by `ServerFields` inside the core creation transaction, before Wings provisioning; the field hook rejects ownership changes on existing rows. The normal container dependency path for database deployment reaches the database-create decorator. Direct model writes, callers that instantiate core actions manually, and other core action contracts are outside this decorator boundary. In particular, direct `AssignsAvailableAllocations` use is not delegated by this phase. Complete enforcement against every possible caller requires either additional approved wrappers or minimal host integration; this draft does not claim that boundary is closed.

Pool serialization currently uses a lock-capable cache store (the panel's production default is Redis). The lock must be shared by all panel workers. Native verification of cache locking, extension boot, migration rollback, and concurrent quota enforcement is still required.

## Deferred scope

Reseller login/API access, a reseller portal or client server-management API, billing/subscription schema, and core console/files/SFTP policy delegation are not implemented. The manifest contains admin screens only. The access flags are stored for a later phase and do not grant access by themselves.

## Native tests

See `tests/README.md`. Native Pest tests require a real PHP/Composer installation, an enabled extension, and a dedicated testing database. They have not been run in an environment without those dependencies.
