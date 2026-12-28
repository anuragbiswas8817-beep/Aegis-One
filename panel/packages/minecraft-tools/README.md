# Minecraft Tools

Minecraft Tools is an Aegis-One panel extension for Minecraft server management. The package is self-contained under `panel/packages/minecraft-tools/`; it does not modify the panel's core file, backup, daemon, or Wings implementations.

## Phases

The management UI exposes the phases in this order:

1. **Version Manager** — MCJars catalog previews, offline loader/JAR installation, Java image selection, confirmed wipes, and rollback archives.
2. **Plugins** — provider downloads plus local enable, disable, and confirmed delete actions.
3. **Mods** — the same provider and local lifecycle for mod JARs.
4. **Players** — player discovery, online console actions, offline JSON configuration changes, and backed-up playerdata NBT editing.
5. **Worlds** — discovery, create, activate, duplicate, rename, reset, delete, ZIP/TAR/TAR.GZ upload, and TAR.GZ export.
6. **Modpacks** — archive review, exact review-hash confirmation, dependency verification, client-only file filtering, and installation.
7. **Recycle Bin** — reversible file/folder moves, restore, file download, and confirmed permanent deletion.
8. **Drive Backups** — Google Drive OAuth configuration, queued backup upload, SHA-256 read-back verification, download, confirmed restore, and deletion.

Provider artifact downloads retain the `MinecraftOperation` lifecycle. Local plugin/mod actions and the other management phases use server-scoped `MinecraftTask` queue records. Drive backup creation returns a `DriveBackup` record whose `pending`, `running`, `completed`, or `failed` status is updated by its queue job.

## Availability and permissions

- The extension screen and every server API route require the egg's **`minecraft`** tag.
- `ext.minecraft-tools.view` allows context, provider metadata, and operation reads.
- `ext.minecraft-tools.downloads` is required for provider downloads and local artifact lifecycle actions.
- Version, world, player, modpack, recycle-bin, and Drive actions additionally require their corresponding extension permission and the relevant core file/backup/console permissions.
- Every route performs its own authorization check. Download URLs and queue tokens are not included in ordinary task API output or activity properties.

Routes are mounted below:

```text
/api/client/servers/{server}/extensions/minecraft-tools
```

## Download and archive safety

- Provider downloads are resolved by the panel before Wings sees them. Redirects are followed manually, at most four times, with automatic redirect handling disabled.
- Only HTTPS port 443 and approved public hosts are accepted. Credentials, fragments, private/reserved addresses, and unsafe DNS results are refused.
- A final `200` response and a positive `Content-Length` are required for provider downloads. Provider sizes and hashes are checked when supplied.
- The panel permits two artifact pulls in flight per server, leaving capacity for other Wings jobs. Additional operations remain queued.
- ZIP inspection rejects traversal, links, duplicate/case-colliding paths, unsafe sizes, and file/directory prefix collisions.
- World uploads accept ZIP, TAR, and TAR.GZ. ZIP files are inspected in the panel; tar archives are decompressed into an extension-owned staging directory by Wings and inspected before the destination is swapped.
- World export uses Wings' TAR.GZ format. A single root world folder is removed when uploading so the archive can be restored to the requested world directory.
- Modpack installation requires an exact review hash. Dependencies must have verifiable downloads and cryptographic hashes; client-only content is removed before server installation.
- Version rollback and Drive restore extract into an extension staging directory, inspect the complete tree, and swap server entries with rollback on failure. A separate safety backup is retained.
- Drive upload verifies the temporary archive size and SHA-256 before upload and verifies the downloaded Drive object again before marking the backup completed.

## Production installation

The built assets are in `dist/`; do not commit local `node_modules`, `.vite`, or `dist` output. Run these commands from the panel root after building the frontend:

```bash
cd panel/packages/minecraft-tools
npm install --legacy-peer-deps --no-package-lock --no-audit --no-fund
npm run typecheck
npm test
npm run build
cd ../..

php artisan p:extension:pack packages/minecraft-tools --output=/tmp/minecraft-tools.pteroext
php artisan p:extension:install /tmp/minecraft-tools.pteroext --enable
php artisan queue:restart
```

For a development checkout, `php artisan p:extension:dev packages/minecraft-tools --enable` builds and publishes the package without maintaining a separate production archive.

The queue connection must be a real worker-backed driver such as Redis or database; do not use the synchronous queue in production. Ensure the standard queue worker is running under Supervisor/systemd:

```bash
php artisan queue:work --queue=standard --sleep=3 --tries=1
```

Restart the worker after deploying the extension. Downloads use short queued jobs rather than holding a worker for an entire transfer.

Configure optional CurseForge and Google Drive OAuth credentials in **Admin → Extensions → Minecraft Tools**. API keys, client secrets, and refresh tokens are stored as extension secrets and are never returned by extension APIs.

## Verification

The source package includes focused provider, URL-policy, download-client, context-detection, and frontend tests. A custom PHP WASM parser/test runner can check syntax and isolated pure-PHP behavior, but it is **not** a substitute for native Laravel/PHPUnit or an end-to-end Wings test.

Before production use, run the panel's native PHP test suite, migration/install checks, queue-worker integration tests, and real Wings download/restore tests. In particular, verify:

1. Install and enable the extension; confirm migrations and the queue worker are healthy.
2. Open a server whose egg has the `minecraft` tag and confirm a non-Minecraft egg cannot access the routes.
3. Download a small artifact and confirm `pending`/`starting` → `running` → `completed`, with no destination overwrite.
4. Cancel queued and running operations and confirm cancellation is logged without signed URLs.
5. Install and roll back a small loader archive, and confirm a failed extraction leaves the original files intact.
6. Create, duplicate, rename, reset, upload, export, and delete a small world; confirm failed uploads do not delete the previous world.
7. Review and install a small modpack, including a dependency hash mismatch and a client-only file.
8. Move a file through Recycle Bin, restore it, and permanently delete a confirmed item.
9. With test Drive OAuth credentials, create a backup, verify its SHA-256 read-back, download it, restore it offline, and delete it.
10. Check activity entries for queued, started, completed/failed, and cancelled events without credentials, payloads, queue tokens, or resolved download URLs.
