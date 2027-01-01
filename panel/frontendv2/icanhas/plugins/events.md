# Plugin PHP Events: Complete List

Every event a plugin can listen to, taken from `backend/app/Plugins/Events/Events/*Event.php`. Each static method returns the event id string. The generated catalog at [../events/](../events/) (`../events/all.json` for RAG) adds the payload keys and the files that emit each event.

`backend/tests/Plugins/EventsDocTest.php` fails when an event class gains an event that is missing from this page, so add new events here when you add them to core.

## Listening to an event

Register listeners in `processEvents()` of your entry class. It runs once per request while the plugin loads.

```php
<?php

namespace App\Addons\myplugin;

use App\App;
use App\Plugins\AppPlugin;
use App\Plugins\PluginEvents;
use App\Plugins\Events\Events\UserEvent;
use App\Plugins\Events\Events\ServerEvent;

class MyPlugin implements AppPlugin
{
    public static function processEvents(PluginEvents $event): void
    {
        $event->on(UserEvent::onUserCreated(), function ($user = null, ...$rest): void {
            if (!is_array($user)) {
                return;
            }
            App::getInstance(true)->getLogger()->info('myplugin: new user ' . ($user['username'] ?? '?'));
        });

        $event->on(ServerEvent::onServerDeleted(), function (...$args): void {
            // inspect $args while developing, then name the parameters you need
        });
    }

    public static function pluginInstall(): void
    {
    }

    public static function pluginUpdate(?string $oldVersion, ?string $newVersion): void
    {
    }

    public static function pluginUninstall(): void
    {
    }
}
```

How arguments arrive:

- Core emits with `$eventManager->emit(UserEvent::onUserCreated(), ['user' => $data, 'user_id' => $id, ...])`.
- `PluginEvents::emit()` drops the array keys and calls each listener with the values in order (`$listener(...array_values($arguments))`). Your parameter names do not matter, only their position.
- Some events are emitted from more than one place with different payloads (for example `onUserCreated` from the admin users controller and from the Pterodactyl importer). Give parameters defaults or use `...$args`, and check the "data keys" and "source files" for the event in the [generated catalog](../events/).
- A few methods in different classes return the same id (for example `ServerEvent::onServerBackupCreated()` and `ServerBackupEvent::onServerBackupCreated()` both return `aegisone:user:server:backup:created`). Listening to either one receives both.
- Listeners run inside the request. Keep them fast and catch your own exceptions.

## Emitting your own events

```php
global $eventManager;
if (isset($eventManager)) {
    $eventManager->emit('myplugin:invoice:paid', ['invoice' => $invoice]);
}
```

Prefix custom ids with your plugin identifier and list them in your plugin README.

## Safer listeners, filters, and mail hooks

`PluginEvents::emit()` now isolates each listener. A thrown exception is logged, recorded in plugin health, and skipped so the request does not return 500.

Use `filter($event, $value, ...$args)` when a plugin should change a value. A listener that returns `null` leaves the value unchanged. Use `until($event, ...$args)` when the first non-null return should win.

Mail and webhook hooks (string ids, not Event classes):

- `onMailSending` — `filterCancellable($data)`. Return `false` or `['cancel' => true]` to skip queueing the message; later listeners cannot undo that. Returning a modified array changes subject, body, or recipients before insert.
- `onMailSent` — `emit` after the row is queued. Payload is a single list element: `[id, user_uuid, subject, body]`.
- `onWebhookDispatching` — `filterCancellable($data, $event)`. Same cancel rules as mail.
- `onWebhookDispatched` — `emit` after the delivery is queued: `[event, queued, payload]`.

```php
$event->on('onMailSending', function (array $data) {
    $data['subject'] = '[Panel] ' . ($data['subject'] ?? '');
    return $data;
});
```

Admin → Plugins → Health shows the last listener, load, or cron error plus a log tail. Copy diagnostics copies a JSON snapshot to the clipboard for support.

## All events

There are 465 events in 59 classes.

[AllocationsEvent](#allocationsevent) · [AppEvent](#appevent) · [AuthEvent](#authevent) · [BackupPolicyEvent](#backuppolicyevent) · [ChatbotEvent](#chatbotevent) · [CloudManagementEvent](#cloudmanagementevent) · [CloudPluginsEvent](#cloudpluginsevent) · [ConsoleEvent](#consoleevent) · [DatabaseManagementEvent](#databasemanagementevent) · [DatabaseSnapshotsEvent](#databasesnapshotsevent) · [DatabasesEvent](#databasesevent) · [DnsHostsEvent](#dnshostsevent) · [AegisOneZeroTrustEvent](#aegisonezerotrustevent) · [FileManagerEvent](#filemanagerevent) · [HostingPackagesEvent](#hostingpackagesevent) · [ImagesEvent](#imagesevent) · [KnowledgebaseEvent](#knowledgebaseevent) · [LdapProvidersEvent](#ldapprovidersevent) · [LocationsEvent](#locationsevent) · [LogViewerEvent](#logviewerevent) · [MailHostsEvent](#mailhostsevent) · [MailTemplatesEvent](#mailtemplatesevent) · [MountsEvent](#mountsevent) · [NodesEvent](#nodesevent) · [NotificationsEvent](#notificationsevent) · [OidcProvidersEvent](#oidcprovidersevent) · [PasskeysEvent](#passkeysevent) · [PermissionsEvent](#permissionsevent) · [PluginManagerEvent](#pluginmanagerevent) · [PluginUiEvent](#pluginuievent) · [PluginsSettingsEvent](#pluginssettingsevent) · [QuilldEvent](#quilldevent) · [RateLimiterEvent](#ratelimiterevent) · [RealmsEvent](#realmsevent) · [RedirectLinksEvent](#redirectlinksevent) · [RolesEvent](#rolesevent) · [ServerAllocationEvent](#serverallocationevent) · [ServerBackupEvent](#serverbackupevent) · [ServerDatabaseEvent](#serverdatabaseevent) · [ServerEvent](#serverevent) · [ServerFilesEvent](#serverfilesevent) · [ServerProxyEvent](#serverproxyevent) · [ServerScheduleEvent](#serverscheduleevent) · [ServerSubuserEvent](#serversubuserevent) · [ServerTaskEvent](#servertaskevent) · [ServerUserEvent](#serveruserevent) · [SettingsEvent](#settingsevent) · [SpellsEvent](#spellsevent) · [SubdomainsEvent](#subdomainsevent) · [TicketEvent](#ticketevent) · [UserApiClientEvent](#userapiclientevent) · [UserEvent](#userevent) · [UserSshKeyEvent](#usersshkeyevent) · [VdsEvent](#vdsevent) · [VdsNodeEvent](#vdsnodeevent) · [WebNodeEvent](#webnodeevent) · [WebPlatesEvent](#webplatesevent) · [WebSpaceEvent](#webspaceevent) · [WingsEvent](#wingsevent)

### AllocationsEvent

7 events. Payload keys and emit sites: [../events/allocations.html](../events/allocations.html)

| Method | Event id |
| --- | --- |
| `AllocationsEvent::onAllocationCreated()` | `aegisone:admin:allocations:allocation:created` |
| `AllocationsEvent::onAllocationDeleted()` | `aegisone:admin:allocations:allocation:deleted` |
| `AllocationsEvent::onAllocationNotFound()` | `aegisone:admin:allocations:allocation:not:found` |
| `AllocationsEvent::onAllocationRetrieved()` | `aegisone:admin:allocations:allocation:retrieved` |
| `AllocationsEvent::onAllocationsError()` | `aegisone:admin:allocations:error` |
| `AllocationsEvent::onAllocationsRetrieved()` | `aegisone:admin:allocations:retrieved` |
| `AllocationsEvent::onAllocationUpdated()` | `aegisone:admin:allocations:allocation:updated` |

### AppEvent

1 events. Payload keys and emit sites: [../events/app.html](../events/app.html)

| Method | Event id |
| --- | --- |
| `AppEvent::onRouterReady()` | `router::Ready` |

### AuthEvent

18 events. Payload keys and emit sites: [../events/auth.html](../events/auth.html)

| Method | Event id |
| --- | --- |
| `AuthEvent::onAuth2FAEnabled()` | `aegisone:auth:2fa:enabled` |
| `AuthEvent::onAuth2FAFailed()` | `aegisone:auth:2fa:failed` |
| `AuthEvent::onAuth2FASetup()` | `aegisone:auth:2fa:setup` |
| `AuthEvent::onAuth2FAVerified()` | `aegisone:auth:2fa:verified` |
| `AuthEvent::onAuthAccountLocked()` | `aegisone:auth:account:locked` |
| `AuthEvent::onAuthAccountUnlocked()` | `aegisone:auth:account:unlocked` |
| `AuthEvent::onAuthEmailChanged()` | `aegisone:auth:email:changed` |
| `AuthEvent::onAuthEmailLoginCodeRequested()` | `aegisone:auth:email:login:code:requested` |
| `AuthEvent::onAuthForgotPassword()` | `aegisone:auth:forgot:password` |
| `AuthEvent::onAuthForgotPasswordFailed()` | `aegisone:auth:forgot:password:failed` |
| `AuthEvent::onAuthLoginFailed()` | `aegisone:auth:login:failed` |
| `AuthEvent::onAuthLoginSuccess()` | `aegisone:auth:login:success` |
| `AuthEvent::onAuthLogout()` | `aegisone:auth:logout` |
| `AuthEvent::onAuthPasswordChanged()` | `aegisone:auth:password:changed` |
| `AuthEvent::onAuthPasswordResetFailed()` | `aegisone:auth:password:reset:failed` |
| `AuthEvent::onAuthRegisterSuccess()` | `aegisone:auth:register:success` |
| `AuthEvent::onAuthRegistrationFailed()` | `aegisone:auth:registration:failed` |
| `AuthEvent::onAuthResetPasswordSuccess()` | `aegisone:auth:reset:password:success` |

### BackupPolicyEvent

5 events. Payload keys and emit sites: [../events/backup-policy.html](../events/backup-policy.html)

| Method | Event id |
| --- | --- |
| `BackupPolicyEvent::onBackupPolicyCreated()` | `aegisone:admin:backup_policy:created` |
| `BackupPolicyEvent::onBackupPolicyDeleted()` | `aegisone:admin:backup_policy:deleted` |
| `BackupPolicyEvent::onBackupPolicyRunCompleted()` | `aegisone:admin:backup_policy:run:completed` |
| `BackupPolicyEvent::onBackupPolicyRunStarted()` | `aegisone:admin:backup_policy:run:started` |
| `BackupPolicyEvent::onBackupPolicyUpdated()` | `aegisone:admin:backup_policy:updated` |

### ChatbotEvent

2 events. Payload keys and emit sites: [../events/chatbot.html](../events/chatbot.html)

| Method | Event id |
| --- | --- |
| `ChatbotEvent::onConversationDeleted()` | `aegisone:chatbot:conversation:delete` |
| `ChatbotEvent::onConversationMemoryUpdated()` | `aegisone:chatbot:conversation:memory:update` |

### CloudManagementEvent

5 events. Payload keys and emit sites: [../events/cloud-management.html](../events/cloud-management.html)

| Method | Event id |
| --- | --- |
| `CloudManagementEvent::onCloudCredentialsRetrieved()` | `aegisone:admin:cloud:credentials:retrieved` |
| `CloudManagementEvent::onCloudCredentialsRotated()` | `aegisone:admin:cloud:credentials:rotated` |
| `CloudManagementEvent::onCloudCredentialsStored()` | `aegisone:admin:cloud:cloud:credentials:stored` |
| `CloudManagementEvent::onCloudManagementError()` | `aegisone:admin:cloud:error` |
| `CloudManagementEvent::onPanelCredentialsStored()` | `aegisone:admin:cloud:panel:credentials:stored` |

### CloudPluginsEvent

2 events. Payload keys and emit sites: [../events/cloud-plugins.html](../events/cloud-plugins.html)

| Method | Event id |
| --- | --- |
| `CloudPluginsEvent::onPluginInstalled()` | `aegisone:cloud:plugin:installed` |
| `CloudPluginsEvent::onPluginUninstalled()` | `aegisone:cloud:plugin:uninstalled` |

### ConsoleEvent

3 events. Payload keys and emit sites: [../events/console.html](../events/console.html)

| Method | Event id |
| --- | --- |
| `ConsoleEvent::onCommandExecuted()` | `aegisone:admin:console:command:executed` |
| `ConsoleEvent::onConsoleError()` | `aegisone:admin:console:error` |
| `ConsoleEvent::onSystemInfoRetrieved()` | `aegisone:admin:console:system_info:retrieved` |

### DatabaseManagementEvent

3 events. Payload keys and emit sites: [../events/database-management.html](../events/database-management.html)

| Method | Event id |
| --- | --- |
| `DatabaseManagementEvent::onDatabaseManagementError()` | `aegisone:admin:database_management:error` |
| `DatabaseManagementEvent::onMigrationsExecuted()` | `aegisone:admin:database_management:migrations:executed` |
| `DatabaseManagementEvent::onStatusRetrieved()` | `aegisone:admin:database_management:status:retrieved` |

### DatabaseSnapshotsEvent

4 events. Payload keys and emit sites: [../events/database-snapshots.html](../events/database-snapshots.html)

| Method | Event id |
| --- | --- |
| `DatabaseSnapshotsEvent::onSnapshotCreated()` | `aegisone:database:snapshot:created` |
| `DatabaseSnapshotsEvent::onSnapshotDeleted()` | `aegisone:database:snapshot:deleted` |
| `DatabaseSnapshotsEvent::onSnapshotDownloaded()` | `aegisone:database:snapshot:downloaded` |
| `DatabaseSnapshotsEvent::onSnapshotRestored()` | `aegisone:database:snapshot:restored` |

### DatabasesEvent

11 events. Payload keys and emit sites: [../events/databases.html](../events/databases.html)

| Method | Event id |
| --- | --- |
| `DatabasesEvent::onDatabaseConnectionError()` | `aegisone:admin:databases:database:connection:error` |
| `DatabasesEvent::onDatabaseConnectionTested()` | `aegisone:admin:databases:connection:tested` |
| `DatabasesEvent::onDatabaseCreated()` | `aegisone:admin:databases:database:created` |
| `DatabasesEvent::onDatabaseDeleted()` | `aegisone:admin:databases:database:deleted` |
| `DatabasesEvent::onDatabaseHealthChecked()` | `aegisone:admin:databases:database:health:checked` |
| `DatabasesEvent::onDatabaseNotFound()` | `aegisone:admin:databases:database:not:found` |
| `DatabasesEvent::onDatabaseRetrieved()` | `aegisone:admin:databases:database:retrieved` |
| `DatabasesEvent::onDatabasesByNodeRetrieved()` | `aegisone:admin:databases:by:node:retrieved` |
| `DatabasesEvent::onDatabasesError()` | `aegisone:admin:databases:error` |
| `DatabasesEvent::onDatabasesRetrieved()` | `aegisone:admin:databases:retrieved` |
| `DatabasesEvent::onDatabaseUpdated()` | `aegisone:admin:databases:database:updated` |

### DnsHostsEvent

3 events. Payload keys and emit sites: [../events/dns-hosts.html](../events/dns-hosts.html)

| Method | Event id |
| --- | --- |
| `DnsHostsEvent::onDnsHostCreated()` | `aegisone:admin:dns_hosts:host:created` |
| `DnsHostsEvent::onDnsHostDeleted()` | `aegisone:admin:dns_hosts:host:deleted` |
| `DnsHostsEvent::onDnsHostUpdated()` | `aegisone:admin:dns_hosts:host:updated` |

### AegisOneZeroTrustEvent

7 events. Payload keys and emit sites: [../events/aegisone-zero-trust.html](../events/aegisone-zero-trust.html)

| Method | Event id |
| --- | --- |
| `AegisOneZeroTrustEvent::onAegisOneZeroTrustConfigRetrieved()` | `aegisone:admin:aegisonezerotrust:config:retrieved` |
| `AegisOneZeroTrustEvent::onAegisOneZeroTrustConfigUpdated()` | `aegisone:admin:aegisonezerotrust:config:updated` |
| `AegisOneZeroTrustEvent::onAegisOneZeroTrustError()` | `aegisone:admin:aegisonezerotrust:error` |
| `AegisOneZeroTrustEvent::onAegisOneZeroTrustLogsRetrieved()` | `aegisone:admin:aegisonezerotrust:logs:retrieved` |
| `AegisOneZeroTrustEvent::onAegisOneZeroTrustScanCompleted()` | `aegisone:admin:aegisonezerotrust:scan:completed` |
| `AegisOneZeroTrustEvent::onAegisOneZeroTrustScanError()` | `aegisone:admin:aegisonezerotrust:scan:error` |
| `AegisOneZeroTrustEvent::onAegisOneZeroTrustScanStarted()` | `aegisone:admin:aegisonezerotrust:scan:started` |

### FileManagerEvent

6 events. Payload keys and emit sites: [../events/file-manager.html](../events/file-manager.html)

| Method | Event id |
| --- | --- |
| `FileManagerEvent::onDirectoryBrowsed()` | `aegisone:admin:file_manager:directory:browsed` |
| `FileManagerEvent::onFileCreated()` | `aegisone:admin:file_manager:file:created` |
| `FileManagerEvent::onFileDeleted()` | `aegisone:admin:file_manager:file:deleted` |
| `FileManagerEvent::onFileManagerError()` | `aegisone:admin:file_manager:error` |
| `FileManagerEvent::onFileRead()` | `aegisone:admin:file_manager:file:read` |
| `FileManagerEvent::onFileSaved()` | `aegisone:admin:file_manager:file:saved` |

### HostingPackagesEvent

3 events. Payload keys and emit sites: [../events/hosting-packages.html](../events/hosting-packages.html)

| Method | Event id |
| --- | --- |
| `HostingPackagesEvent::onHostingPackageCreated()` | `aegisone:admin:hosting_packages:package:created` |
| `HostingPackagesEvent::onHostingPackageDeleted()` | `aegisone:admin:hosting_packages:package:deleted` |
| `HostingPackagesEvent::onHostingPackageUpdated()` | `aegisone:admin:hosting_packages:package:updated` |

### ImagesEvent

7 events. Payload keys and emit sites: [../events/images.html](../events/images.html)

| Method | Event id |
| --- | --- |
| `ImagesEvent::onImageCreated()` | `aegisone:admin:images:image:created` |
| `ImagesEvent::onImageDeleted()` | `aegisone:admin:images:image:deleted` |
| `ImagesEvent::onImageNotFound()` | `aegisone:admin:images:image:not:found` |
| `ImagesEvent::onImageRetrieved()` | `aegisone:admin:images:image:retrieved` |
| `ImagesEvent::onImagesError()` | `aegisone:admin:images:error` |
| `ImagesEvent::onImagesRetrieved()` | `aegisone:admin:images:retrieved` |
| `ImagesEvent::onImageUpdated()` | `aegisone:admin:images:image:updated` |

### KnowledgebaseEvent

23 events. Payload keys and emit sites: [../events/knowledgebase.html](../events/knowledgebase.html)

| Method | Event id |
| --- | --- |
| `KnowledgebaseEvent::onKnowledgebaseArticleCreated()` | `aegisone:admin:knowledgebase:article:created` |
| `KnowledgebaseEvent::onKnowledgebaseArticleDeleted()` | `aegisone:admin:knowledgebase:article:deleted` |
| `KnowledgebaseEvent::onKnowledgebaseArticleRetrieved()` | `aegisone:admin:knowledgebase:article:retrieved` |
| `KnowledgebaseEvent::onKnowledgebaseArticlesReordered()` | `aegisone:admin:knowledgebase:articles:reordered` |
| `KnowledgebaseEvent::onKnowledgebaseArticlesRetrieved()` | `aegisone:admin:knowledgebase:articles:retrieved` |
| `KnowledgebaseEvent::onKnowledgebaseArticleUpdated()` | `aegisone:admin:knowledgebase:article:updated` |
| `KnowledgebaseEvent::onKnowledgebaseAttachmentDeleted()` | `aegisone:admin:knowledgebase:attachment:deleted` |
| `KnowledgebaseEvent::onKnowledgebaseAttachmentsRetrieved()` | `aegisone:admin:knowledgebase:attachments:retrieved` |
| `KnowledgebaseEvent::onKnowledgebaseAttachmentUploaded()` | `aegisone:admin:knowledgebase:attachment:uploaded` |
| `KnowledgebaseEvent::onKnowledgebaseCategoriesRetrieved()` | `aegisone:admin:knowledgebase:categories:retrieved` |
| `KnowledgebaseEvent::onKnowledgebaseCategoryCreated()` | `aegisone:admin:knowledgebase:category:created` |
| `KnowledgebaseEvent::onKnowledgebaseCategoryDeleted()` | `aegisone:admin:knowledgebase:category:deleted` |
| `KnowledgebaseEvent::onKnowledgebaseCategoryRetrieved()` | `aegisone:admin:knowledgebase:category:retrieved` |
| `KnowledgebaseEvent::onKnowledgebaseCategoryUpdated()` | `aegisone:admin:knowledgebase:category:updated` |
| `KnowledgebaseEvent::onKnowledgebaseIconUploaded()` | `aegisone:admin:knowledgebase:icon:uploaded` |
| `KnowledgebaseEvent::onKnowledgebaseTagCreated()` | `aegisone:admin:knowledgebase:tag:created` |
| `KnowledgebaseEvent::onKnowledgebaseTagDeleted()` | `aegisone:admin:knowledgebase:tag:deleted` |
| `KnowledgebaseEvent::onKnowledgebaseTagsRetrieved()` | `aegisone:admin:knowledgebase:tags:retrieved` |
| `KnowledgebaseEvent::onUserKnowledgebaseArticleRetrieved()` | `aegisone:user:knowledgebase:article:retrieved` |
| `KnowledgebaseEvent::onUserKnowledgebaseArticlesRetrieved()` | `aegisone:user:knowledgebase:articles:retrieved` |
| `KnowledgebaseEvent::onUserKnowledgebaseCategoriesRetrieved()` | `aegisone:user:knowledgebase:categories:retrieved` |
| `KnowledgebaseEvent::onUserKnowledgebaseCategoryArticlesRetrieved()` | `aegisone:user:knowledgebase:category:articles:retrieved` |
| `KnowledgebaseEvent::onUserKnowledgebaseCategoryRetrieved()` | `aegisone:user:knowledgebase:category:retrieved` |

### LdapProvidersEvent

3 events. Payload keys and emit sites: [../events/ldap-providers.html](../events/ldap-providers.html)

| Method | Event id |
| --- | --- |
| `LdapProvidersEvent::onLdapProviderCreated()` | `aegisone:ldap:provider:create` |
| `LdapProvidersEvent::onLdapProviderDeleted()` | `aegisone:ldap:provider:delete` |
| `LdapProvidersEvent::onLdapProviderUpdated()` | `aegisone:ldap:provider:update` |

### LocationsEvent

7 events. Payload keys and emit sites: [../events/locations.html](../events/locations.html)

| Method | Event id |
| --- | --- |
| `LocationsEvent::onLocationCreated()` | `aegisone:admin:locations:location:created` |
| `LocationsEvent::onLocationDeleted()` | `aegisone:admin:locations:location:deleted` |
| `LocationsEvent::onLocationNotFound()` | `aegisone:admin:locations:location:not:found` |
| `LocationsEvent::onLocationRetrieved()` | `aegisone:admin:locations:location:retrieved` |
| `LocationsEvent::onLocationsError()` | `aegisone:admin:locations:error` |
| `LocationsEvent::onLocationsRetrieved()` | `aegisone:admin:locations:retrieved` |
| `LocationsEvent::onLocationUpdated()` | `aegisone:admin:locations:location:updated` |

### LogViewerEvent

4 events. Payload keys and emit sites: [../events/log-viewer.html](../events/log-viewer.html)

| Method | Event id |
| --- | --- |
| `LogViewerEvent::onLogCleared()` | `aegisone:admin:log_viewer:cleared` |
| `LogViewerEvent::onLogsUploaded()` | `aegisone:admin:log_viewer:uploaded` |
| `LogViewerEvent::onLogViewed()` | `aegisone:admin:log_viewer:viewed` |
| `LogViewerEvent::onLogViewerError()` | `aegisone:admin:log_viewer:error` |

### MailHostsEvent

3 events. Payload keys and emit sites: [../events/mail-hosts.html](../events/mail-hosts.html)

| Method | Event id |
| --- | --- |
| `MailHostsEvent::onMailHostCreated()` | `aegisone:admin:mail_hosts:host:created` |
| `MailHostsEvent::onMailHostDeleted()` | `aegisone:admin:mail_hosts:host:deleted` |
| `MailHostsEvent::onMailHostUpdated()` | `aegisone:admin:mail_hosts:host:updated` |

### MailTemplatesEvent

7 events. Payload keys and emit sites: [../events/mail-templates.html](../events/mail-templates.html)

| Method | Event id |
| --- | --- |
| `MailTemplatesEvent::onMailTemplateCreated()` | `aegisone:admin:mail_templates:template:created` |
| `MailTemplatesEvent::onMailTemplateDeleted()` | `aegisone:admin:mail_templates:template:deleted` |
| `MailTemplatesEvent::onMailTemplateNotFound()` | `aegisone:admin:mail_templates:template:not:found` |
| `MailTemplatesEvent::onMailTemplateRetrieved()` | `aegisone:admin:mail_templates:template:retrieved` |
| `MailTemplatesEvent::onMailTemplatesError()` | `aegisone:admin:mail_templates:error` |
| `MailTemplatesEvent::onMailTemplatesRetrieved()` | `aegisone:admin:mail_templates:retrieved` |
| `MailTemplatesEvent::onMailTemplateUpdated()` | `aegisone:admin:mail_templates:template:updated` |

### MountsEvent

3 events. Payload keys and emit sites: [../events/mounts.html](../events/mounts.html)

| Method | Event id |
| --- | --- |
| `MountsEvent::onMountCreated()` | `aegisone:admin:mounts:mount:created` |
| `MountsEvent::onMountDeleted()` | `aegisone:admin:mounts:mount:deleted` |
| `MountsEvent::onMountUpdated()` | `aegisone:admin:mounts:mount:updated` |

### NodesEvent

9 events. Payload keys and emit sites: [../events/nodes.html](../events/nodes.html)

| Method | Event id |
| --- | --- |
| `NodesEvent::onNodeConnectionError()` | `aegisone:admin:nodes:node:connection:error` |
| `NodesEvent::onNodeCreated()` | `aegisone:admin:nodes:node:created` |
| `NodesEvent::onNodeDeleted()` | `aegisone:admin:nodes:node:deleted` |
| `NodesEvent::onNodeKeyReset()` | `aegisone:admin:nodes:node:key:reset` |
| `NodesEvent::onNodeNotFound()` | `aegisone:admin:nodes:node:not:found` |
| `NodesEvent::onNodeRetrieved()` | `aegisone:admin:nodes:node:retrieved` |
| `NodesEvent::onNodesError()` | `aegisone:admin:nodes:error` |
| `NodesEvent::onNodesRetrieved()` | `aegisone:admin:nodes:retrieved` |
| `NodesEvent::onNodeUpdated()` | `aegisone:admin:nodes:node:updated` |

### NotificationsEvent

8 events. Payload keys and emit sites: [../events/notifications.html](../events/notifications.html)

| Method | Event id |
| --- | --- |
| `NotificationsEvent::onNotificationCreated()` | `aegisone:admin:notifications:notification:created` |
| `NotificationsEvent::onNotificationDeleted()` | `aegisone:admin:notifications:notification:deleted` |
| `NotificationsEvent::onNotificationDismissed()` | `aegisone:user:notifications:notification:dismissed` |
| `NotificationsEvent::onNotificationNotFound()` | `aegisone:admin:notifications:notification:not:found` |
| `NotificationsEvent::onNotificationRetrieved()` | `aegisone:admin:notifications:notification:retrieved` |
| `NotificationsEvent::onNotificationsError()` | `aegisone:admin:notifications:error` |
| `NotificationsEvent::onNotificationsRetrieved()` | `aegisone:admin:notifications:retrieved` |
| `NotificationsEvent::onNotificationUpdated()` | `aegisone:admin:notifications:notification:updated` |

### OidcProvidersEvent

3 events. Payload keys and emit sites: [../events/oidc-providers.html](../events/oidc-providers.html)

| Method | Event id |
| --- | --- |
| `OidcProvidersEvent::onOidcProviderCreated()` | `aegisone:oidc:provider:create` |
| `OidcProvidersEvent::onOidcProviderDeleted()` | `aegisone:oidc:provider:delete` |
| `OidcProvidersEvent::onOidcProviderUpdated()` | `aegisone:oidc:provider:update` |

### PasskeysEvent

5 events. Payload keys and emit sites: [../events/passkeys.html](../events/passkeys.html)

| Method | Event id |
| --- | --- |
| `PasskeysEvent::onPasskeyAuthenticationFailed()` | `aegisone:auth:passkey:authentication:failed` |
| `PasskeysEvent::onPasskeyAuthenticationSuccess()` | `aegisone:auth:passkey:authentication:success` |
| `PasskeysEvent::onPasskeyDeleted()` | `aegisone:auth:passkey:deleted` |
| `PasskeysEvent::onPasskeyRegistered()` | `aegisone:auth:passkey:registered` |
| `PasskeysEvent::onPasskeyUpdated()` | `aegisone:auth:passkey:updated` |

### PermissionsEvent

7 events. Payload keys and emit sites: [../events/permissions.html](../events/permissions.html)

| Method | Event id |
| --- | --- |
| `PermissionsEvent::onPermissionCreated()` | `aegisone:admin:permissions:permission:created` |
| `PermissionsEvent::onPermissionDeleted()` | `aegisone:admin:permissions:permission:deleted` |
| `PermissionsEvent::onPermissionNotFound()` | `aegisone:admin:permissions:permission:not:found` |
| `PermissionsEvent::onPermissionRetrieved()` | `aegisone:admin:permissions:permission:retrieved` |
| `PermissionsEvent::onPermissionsError()` | `aegisone:admin:permissions:error` |
| `PermissionsEvent::onPermissionsRetrieved()` | `aegisone:admin:permissions:retrieved` |
| `PermissionsEvent::onPermissionUpdated()` | `aegisone:admin:permissions:permission:updated` |

### PluginManagerEvent

5 events. Payload keys and emit sites: [../events/plugin-manager.html](../events/plugin-manager.html)

| Method | Event id |
| --- | --- |
| `PluginManagerEvent::onPluginCreated()` | `aegisone:admin:plugin_manager:plugin:created` |
| `PluginManagerEvent::onPluginFileCreated()` | `aegisone:admin:plugin_manager:file:created` |
| `PluginManagerEvent::onPluginManagerError()` | `aegisone:admin:plugin_manager:error` |
| `PluginManagerEvent::onPluginSettingsUpdated()` | `aegisone:admin:plugin_manager:settings:updated` |
| `PluginManagerEvent::onPluginUpdated()` | `aegisone:admin:plugin_manager:plugin:updated` |

### PluginUiEvent

7 events. Payload keys and emit sites: [../events/plugin-ui.html](../events/plugin-ui.html)

| Method | Event id |
| --- | --- |
| `PluginUiEvent::onOverridesRetrieved()` | `aegisone:system:plugins:ui:overrides:retrieved` |
| `PluginUiEvent::onPublicPagesRetrieved()` | `aegisone:system:plugins:ui:public-pages:retrieved` |
| `PluginUiEvent::onSidebarRetrieved()` | `aegisone:system:plugins:ui:sidebar:retrieved` |
| `PluginUiEvent::onThemesRetrieved()` | `aegisone:system:plugins:ui:themes:retrieved` |
| `PluginUiEvent::onUiError()` | `aegisone:system:plugins:ui:error` |
| `PluginUiEvent::onUiPacksRetrieved()` | `aegisone:system:plugins:ui:packs:retrieved` |
| `PluginUiEvent::onWidgetsRetrieved()` | `aegisone:system:plugins:ui:widgets:retrieved` |

### PluginsSettingsEvent

2 events. Payload keys and emit sites: [../events/plugins-settings.html](../events/plugins-settings.html)

| Method | Event id |
| --- | --- |
| `PluginsSettingsEvent::onPluginSettingDelete()` | `plugins:settings:delete` |
| `PluginsSettingsEvent::onPluginSettingUpdate()` | `plugins:settings:update` |

### QuilldEvent

8 events. Payload keys and emit sites: [../events/quilld.html](../events/quilld.html)

| Method | Event id |
| --- | --- |
| `QuilldEvent::onQuilldActivityLogged()` | `aegisone:quilld:activity:logged` |
| `QuilldEvent::onQuilldConfigRetrieved()` | `aegisone:quilld:config:retrieved` |
| `QuilldEvent::onQuilldInstallCompleted()` | `aegisone:quilld:install:completed` |
| `QuilldEvent::onQuilldInstallRetrieved()` | `aegisone:quilld:install:retrieved` |
| `QuilldEvent::onQuilldSftpAuthenticated()` | `aegisone:quilld:sftp:authenticated` |
| `QuilldEvent::onQuilldTransferStatusReported()` | `aegisone:quilld:transfer:status` |
| `QuilldEvent::onQuilldWebSpaceRetrieved()` | `aegisone:quilld:webspace:retrieved` |
| `QuilldEvent::onQuilldWebSpaceUpdated()` | `aegisone:quilld:webspace:updated` |

### RateLimiterEvent

4 events. Payload keys and emit sites: [../events/rate-limiter.html](../events/rate-limiter.html)

| Method | Event id |
| --- | --- |
| `RateLimiterEvent::onRateLimiterBulkUpdated()` | `aegisone:rate-limiter:bulk:update` |
| `RateLimiterEvent::onRateLimiterDeleted()` | `aegisone:rate-limiter:delete` |
| `RateLimiterEvent::onRateLimiterGlobalUpdated()` | `aegisone:rate-limiter:global:update` |
| `RateLimiterEvent::onRateLimiterUpdated()` | `aegisone:rate-limiter:update` |

### RealmsEvent

7 events. Payload keys and emit sites: [../events/realms.html](../events/realms.html)

| Method | Event id |
| --- | --- |
| `RealmsEvent::onRealmCreated()` | `aegisone:admin:realms:realm:created` |
| `RealmsEvent::onRealmDeleted()` | `aegisone:admin:realms:realm:deleted` |
| `RealmsEvent::onRealmNotFound()` | `aegisone:admin:realms:realm:not:found` |
| `RealmsEvent::onRealmRetrieved()` | `aegisone:admin:realms:realm:retrieved` |
| `RealmsEvent::onRealmsError()` | `aegisone:admin:realms:error` |
| `RealmsEvent::onRealmsRetrieved()` | `aegisone:admin:realms:retrieved` |
| `RealmsEvent::onRealmUpdated()` | `aegisone:admin:realms:realm:updated` |

### RedirectLinksEvent

7 events. Payload keys and emit sites: [../events/redirect-links.html](../events/redirect-links.html)

| Method | Event id |
| --- | --- |
| `RedirectLinksEvent::onRedirectLinkCreated()` | `aegisone:admin:redirect_links:link:created` |
| `RedirectLinksEvent::onRedirectLinkDeleted()` | `aegisone:admin:redirect_links:link:deleted` |
| `RedirectLinksEvent::onRedirectLinkNotFound()` | `aegisone:admin:redirect_links:link:not:found` |
| `RedirectLinksEvent::onRedirectLinkRetrieved()` | `aegisone:admin:redirect_links:link:retrieved` |
| `RedirectLinksEvent::onRedirectLinksError()` | `aegisone:admin:redirect_links:error` |
| `RedirectLinksEvent::onRedirectLinksRetrieved()` | `aegisone:admin:redirect_links:retrieved` |
| `RedirectLinksEvent::onRedirectLinkUpdated()` | `aegisone:admin:redirect_links:link:updated` |

### RolesEvent

7 events. Payload keys and emit sites: [../events/roles.html](../events/roles.html)

| Method | Event id |
| --- | --- |
| `RolesEvent::onRoleCreated()` | `aegisone:admin:roles:role:created` |
| `RolesEvent::onRoleDeleted()` | `aegisone:admin:roles:role:deleted` |
| `RolesEvent::onRoleNotFound()` | `aegisone:admin:roles:role:not:found` |
| `RolesEvent::onRoleRetrieved()` | `aegisone:admin:roles:role:retrieved` |
| `RolesEvent::onRolesError()` | `aegisone:admin:roles:error` |
| `RolesEvent::onRolesRetrieved()` | `aegisone:admin:roles:retrieved` |
| `RolesEvent::onRoleUpdated()` | `aegisone:admin:roles:role:updated` |

### ServerAllocationEvent

3 events. Payload keys and emit sites: [../events/server-allocation.html](../events/server-allocation.html)

| Method | Event id |
| --- | --- |
| `ServerAllocationEvent::onServerAllocationDeleted()` | `aegisone:user:server:allocation:deleted` |
| `ServerAllocationEvent::onServerAllocationError()` | `aegisone:user:server:allocation:error` |
| `ServerAllocationEvent::onServerAllocationSetPrimary()` | `aegisone:user:server:allocation:set_primary` |

### ServerBackupEvent

5 events. Payload keys and emit sites: [../events/server-backup.html](../events/server-backup.html)

| Method | Event id |
| --- | --- |
| `ServerBackupEvent::onServerBackupCreated()` | `aegisone:user:server:backup:created` |
| `ServerBackupEvent::onServerBackupDeleted()` | `aegisone:user:server:backup:deleted` |
| `ServerBackupEvent::onServerBackupDownloaded()` | `aegisone:user:server:backup:downloaded` |
| `ServerBackupEvent::onServerBackupError()` | `aegisone:user:server:backup:error` |
| `ServerBackupEvent::onServerBackupRestored()` | `aegisone:user:server:backup:restored` |

### ServerDatabaseEvent

4 events. Payload keys and emit sites: [../events/server-database.html](../events/server-database.html)

| Method | Event id |
| --- | --- |
| `ServerDatabaseEvent::onServerDatabaseCreated()` | `aegisone:user:server:database:created` |
| `ServerDatabaseEvent::onServerDatabaseDeleted()` | `aegisone:user:server:database:deleted` |
| `ServerDatabaseEvent::onServerDatabaseError()` | `aegisone:user:server:database:error` |
| `ServerDatabaseEvent::onServerDatabaseUpdated()` | `aegisone:user:server:database:updated` |

### ServerEvent

51 events. Payload keys and emit sites: [../events/server.html](../events/server.html)

| Method | Event id |
| --- | --- |
| `ServerEvent::onServerAllocationCreated()` | `aegisone:server:allocation:create` |
| `ServerEvent::onServerAllocationDeleted()` | `aegisone:user:server:allocation:deleted` |
| `ServerEvent::onServerAllocationUpdated()` | `aegisone:server:allocation:update` |
| `ServerEvent::onServerBackupCreated()` | `aegisone:user:server:backup:created` |
| `ServerEvent::onServerBackupDeleted()` | `aegisone:user:server:backup:deleted` |
| `ServerEvent::onServerBackupLocked()` | `aegisone:server:backup:lock` |
| `ServerEvent::onServerBackupRestored()` | `aegisone:user:server:backup:restored` |
| `ServerEvent::onServerBackupUnlocked()` | `aegisone:server:backup:unlock` |
| `ServerEvent::onServerCreated()` | `aegisone:server:created` |
| `ServerEvent::onServerDatabaseCreated()` | `aegisone:user:server:database:created` |
| `ServerEvent::onServerDatabaseDeleted()` | `aegisone:user:server:database:deleted` |
| `ServerEvent::onServerDatabaseUpdated()` | `aegisone:user:server:database:updated` |
| `ServerEvent::onServerDeleted()` | `aegisone:server:delete` |
| `ServerEvent::onServerDirectoryCreated()` | `aegisone:user:server:directory:created` |
| `ServerEvent::onServerFileCompressed()` | `aegisone:server:file:compress` |
| `ServerEvent::onServerFileDecompressed()` | `aegisone:server:file:decompress` |
| `ServerEvent::onServerFilePermissionsChanged()` | `aegisone:server:file:permissions` |
| `ServerEvent::onServerFileRenamed()` | `aegisone:user:server:file:renamed` |
| `ServerEvent::onServerFilesCopied()` | `aegisone:server:files:copy` |
| `ServerEvent::onServerFilesDeleted()` | `aegisone:user:server:files:deleted` |
| `ServerEvent::onServerFileUploaded()` | `aegisone:user:server:file:uploaded` |
| `ServerEvent::onServerFileWritten()` | `aegisone:user:server:file:saved` |
| `ServerEvent::onServerLifecycleHookCompleted()` | `aegisone:server:lifecycle-hook:completed` |
| `ServerEvent::onServerLifecycleHookFailed()` | `aegisone:server:lifecycle-hook:failed` |
| `ServerEvent::onServerLifecycleHookStarted()` | `aegisone:server:lifecycle-hook:started` |
| `ServerEvent::onServerLifecycleHookStepCompleted()` | `aegisone:server:lifecycle-hook:step:completed` |
| `ServerEvent::onServerLifecycleHookStepFailed()` | `aegisone:server:lifecycle-hook:step:failed` |
| `ServerEvent::onServerLifecycleHookStepStarted()` | `aegisone:server:lifecycle-hook:step:started` |
| `ServerEvent::onServerPowerAction()` | `aegisone:server:power:action` |
| `ServerEvent::onServerPullProcessDeleted()` | `aegisone:user:server:pull:deleted` |
| `ServerEvent::onServerReinstalled()` | `aegisone:server:reinstall` |
| `ServerEvent::onServerScheduleCreated()` | `aegisone:user:server:schedule:created` |
| `ServerEvent::onServerScheduleDeleted()` | `aegisone:user:server:schedule:deleted` |
| `ServerEvent::onServerScheduleStatusToggled()` | `aegisone:server:schedule:status:toggle` |
| `ServerEvent::onServerScheduleUpdated()` | `aegisone:user:server:schedule:updated` |
| `ServerEvent::onServerSubuserCreated()` | `aegisone:user:server:subuser:created` |
| `ServerEvent::onServerSubuserDeleted()` | `aegisone:user:server:subuser:deleted` |
| `ServerEvent::onServerSubuserUpdated()` | `aegisone:user:server:subuser:updated` |
| `ServerEvent::onServerSuspended()` | `aegisone:server:suspended` |
| `ServerEvent::onServerTaskCreated()` | `aegisone:user:server:task:created` |
| `ServerEvent::onServerTaskDeleted()` | `aegisone:user:server:task:deleted` |
| `ServerEvent::onServerTaskSequenceUpdated()` | `aegisone:user:server:task:sequence:updated` |
| `ServerEvent::onServerTaskStatusToggled()` | `aegisone:server:task:status:toggle` |
| `ServerEvent::onServerTaskUpdated()` | `aegisone:user:server:task:updated` |
| `ServerEvent::onServerTransferCancelled()` | `aegisone:server:transfer:cancelled` |
| `ServerEvent::onServerTransferCompleted()` | `aegisone:server:transfer:completed` |
| `ServerEvent::onServerTransferFailed()` | `aegisone:server:transfer:failed` |
| `ServerEvent::onServerTransferInitiated()` | `aegisone:server:transfer:initiated` |
| `ServerEvent::onServerTransferred()` | `aegisone:server:transferred` |
| `ServerEvent::onServerUnsuspended()` | `aegisone:server:unsuspended` |
| `ServerEvent::onServerUpdated()` | `aegisone:server:update` |

### ServerFilesEvent

7 events. Payload keys and emit sites: [../events/server-files.html](../events/server-files.html)

| Method | Event id |
| --- | --- |
| `ServerFilesEvent::onServerDirectoryCreated()` | `aegisone:user:server:directory:created` |
| `ServerFilesEvent::onServerFileRenamed()` | `aegisone:user:server:file:renamed` |
| `ServerFilesEvent::onServerFileSaved()` | `aegisone:user:server:file:saved` |
| `ServerFilesEvent::onServerFilesDeleted()` | `aegisone:user:server:files:deleted` |
| `ServerFilesEvent::onServerFilesError()` | `aegisone:user:server:files:error` |
| `ServerFilesEvent::onServerFileUploaded()` | `aegisone:user:server:file:uploaded` |
| `ServerFilesEvent::onServerPullProcessDeleted()` | `aegisone:user:server:pull:deleted` |

### ServerProxyEvent

2 events. Payload keys and emit sites: [../events/server-proxy.html](../events/server-proxy.html)

| Method | Event id |
| --- | --- |
| `ServerProxyEvent::onServerProxyCreated()` | `aegisone:server:proxy:create` |
| `ServerProxyEvent::onServerProxyDeleted()` | `aegisone:server:proxy:delete` |

### ServerScheduleEvent

5 events. Payload keys and emit sites: [../events/server-schedule.html](../events/server-schedule.html)

| Method | Event id |
| --- | --- |
| `ServerScheduleEvent::onServerScheduleCreated()` | `aegisone:user:server:schedule:created` |
| `ServerScheduleEvent::onServerScheduleDeleted()` | `aegisone:user:server:schedule:deleted` |
| `ServerScheduleEvent::onServerScheduleError()` | `aegisone:user:server:schedule:error` |
| `ServerScheduleEvent::onServerScheduleTriggered()` | `aegisone:user:server:schedule:triggered` |
| `ServerScheduleEvent::onServerScheduleUpdated()` | `aegisone:user:server:schedule:updated` |

### ServerSubuserEvent

4 events. Payload keys and emit sites: [../events/server-subuser.html](../events/server-subuser.html)

| Method | Event id |
| --- | --- |
| `ServerSubuserEvent::onServerSubuserCreated()` | `aegisone:user:server:subuser:created` |
| `ServerSubuserEvent::onServerSubuserDeleted()` | `aegisone:user:server:subuser:deleted` |
| `ServerSubuserEvent::onServerSubuserError()` | `aegisone:user:server:subuser:error` |
| `ServerSubuserEvent::onServerSubuserUpdated()` | `aegisone:user:server:subuser:updated` |

### ServerTaskEvent

5 events. Payload keys and emit sites: [../events/server-task.html](../events/server-task.html)

| Method | Event id |
| --- | --- |
| `ServerTaskEvent::onServerTaskCreated()` | `aegisone:user:server:task:created` |
| `ServerTaskEvent::onServerTaskDeleted()` | `aegisone:user:server:task:deleted` |
| `ServerTaskEvent::onServerTaskError()` | `aegisone:user:server:task:error` |
| `ServerTaskEvent::onServerTaskSequenceUpdated()` | `aegisone:user:server:task:sequence:updated` |
| `ServerTaskEvent::onServerTaskUpdated()` | `aegisone:user:server:task:updated` |

### ServerUserEvent

3 events. Payload keys and emit sites: [../events/server-user.html](../events/server-user.html)

| Method | Event id |
| --- | --- |
| `ServerUserEvent::onServerUserDeleted()` | `aegisone:user:server:deleted` |
| `ServerUserEvent::onServerUserError()` | `aegisone:user:server:error` |
| `ServerUserEvent::onServerUserUpdated()` | `aegisone:user:server:updated` |

### SettingsEvent

7 events. Payload keys and emit sites: [../events/settings.html](../events/settings.html)

| Method | Event id |
| --- | --- |
| `SettingsEvent::onSettingRetrieved()` | `aegisone:admin:settings:setting:retrieved` |
| `SettingsEvent::onSettingsByCategoryRetrieved()` | `aegisone:admin:settings:category:retrieved` |
| `SettingsEvent::onSettingsError()` | `aegisone:admin:settings:error` |
| `SettingsEvent::onSettingsRetrieved()` | `aegisone:admin:settings:retrieved` |
| `SettingsEvent::onSettingsUpdated()` | `aegisone:admin:settings:updated` |
| `SettingsEvent::onSettingUpdated()` | `aegisone:admin:settings:setting:updated` |
| `SettingsEvent::onSettingValidationError()` | `aegisone:admin:settings:validation:error` |

### SpellsEvent

15 events. Payload keys and emit sites: [../events/spells.html](../events/spells.html)

| Method | Event id |
| --- | --- |
| `SpellsEvent::onSpellCreated()` | `aegisone:admin:spells:spell:created` |
| `SpellsEvent::onSpellDeleted()` | `aegisone:admin:spells:spell:deleted` |
| `SpellsEvent::onSpellExported()` | `aegisone:admin:spells:spell:exported` |
| `SpellsEvent::onSpellNotFound()` | `aegisone:admin:spells:spell:not:found` |
| `SpellsEvent::onSpellRetrieved()` | `aegisone:admin:spells:spell:retrieved` |
| `SpellsEvent::onSpellsByRealmRetrieved()` | `aegisone:admin:spells:by:realm:retrieved` |
| `SpellsEvent::onSpellsError()` | `aegisone:admin:spells:error` |
| `SpellsEvent::onSpellsImported()` | `aegisone:admin:spells:spells:imported` |
| `SpellsEvent::onSpellsReordered()` | `aegisone:admin:spells:reordered` |
| `SpellsEvent::onSpellsRetrieved()` | `aegisone:admin:spells:retrieved` |
| `SpellsEvent::onSpellUpdated()` | `aegisone:admin:spells:spell:updated` |
| `SpellsEvent::onSpellVariableCreated()` | `aegisone:admin:spells:variable:created` |
| `SpellsEvent::onSpellVariableDeleted()` | `aegisone:admin:spells:variable:deleted` |
| `SpellsEvent::onSpellVariablesRetrieved()` | `aegisone:admin:spells:variables:retrieved` |
| `SpellsEvent::onSpellVariableUpdated()` | `aegisone:admin:spells:variable:updated` |

### SubdomainsEvent

10 events. Payload keys and emit sites: [../events/subdomains.html](../events/subdomains.html)

| Method | Event id |
| --- | --- |
| `SubdomainsEvent::onSubdomainCreated()` | `aegisone:user:subdomain:created` |
| `SubdomainsEvent::onSubdomainDeleted()` | `aegisone:user:subdomain:deleted` |
| `SubdomainsEvent::onSubdomainDomainCreated()` | `aegisone:admin:subdomains:domain:created` |
| `SubdomainsEvent::onSubdomainDomainDeleted()` | `aegisone:admin:subdomains:domain:deleted` |
| `SubdomainsEvent::onSubdomainDomainNotFound()` | `aegisone:admin:subdomains:domain:not:found` |
| `SubdomainsEvent::onSubdomainDomainRetrieved()` | `aegisone:admin:subdomains:domain:retrieved` |
| `SubdomainsEvent::onSubdomainDomainsRetrieved()` | `aegisone:admin:subdomains:domains:retrieved` |
| `SubdomainsEvent::onSubdomainDomainUpdated()` | `aegisone:admin:subdomains:domain:updated` |
| `SubdomainsEvent::onSubdomainsError()` | `aegisone:admin:subdomains:error` |
| `SubdomainsEvent::onSubdomainSettingsUpdated()` | `aegisone:admin:subdomains:settings:updated` |

### TicketEvent

21 events. Payload keys and emit sites: [../events/ticket.html](../events/ticket.html)

| Method | Event id |
| --- | --- |
| `TicketEvent::onTicketAttachmentCreated()` | `aegisone:ticket:attachment:created` |
| `TicketEvent::onTicketAttachmentDeleted()` | `aegisone:ticket:attachment:deleted` |
| `TicketEvent::onTicketAttachmentUpdated()` | `aegisone:ticket:attachment:updated` |
| `TicketEvent::onTicketCategoryCreated()` | `aegisone:ticket:category:created` |
| `TicketEvent::onTicketCategoryDeleted()` | `aegisone:ticket:category:deleted` |
| `TicketEvent::onTicketCategoryUpdated()` | `aegisone:ticket:category:updated` |
| `TicketEvent::onTicketClosed()` | `aegisone:ticket:closed` |
| `TicketEvent::onTicketCreated()` | `aegisone:ticket:created` |
| `TicketEvent::onTicketDeleted()` | `aegisone:ticket:deleted` |
| `TicketEvent::onTicketMessageCreated()` | `aegisone:ticket:message:created` |
| `TicketEvent::onTicketMessageDeleted()` | `aegisone:ticket:message:deleted` |
| `TicketEvent::onTicketMessageUpdated()` | `aegisone:ticket:message:updated` |
| `TicketEvent::onTicketPriorityCreated()` | `aegisone:ticket:priority:created` |
| `TicketEvent::onTicketPriorityDeleted()` | `aegisone:ticket:priority:deleted` |
| `TicketEvent::onTicketPriorityUpdated()` | `aegisone:ticket:priority:updated` |
| `TicketEvent::onTicketReopened()` | `aegisone:ticket:reopened` |
| `TicketEvent::onTicketStatusChanged()` | `aegisone:ticket:status:changed` |
| `TicketEvent::onTicketStatusCreated()` | `aegisone:ticket:status:created` |
| `TicketEvent::onTicketStatusDeleted()` | `aegisone:ticket:status:deleted` |
| `TicketEvent::onTicketStatusUpdated()` | `aegisone:ticket:status:updated` |
| `TicketEvent::onTicketUpdated()` | `aegisone:ticket:updated` |

### UserApiClientEvent

4 events. Payload keys and emit sites: [../events/user-api-client.html](../events/user-api-client.html)

| Method | Event id |
| --- | --- |
| `UserApiClientEvent::onUserApiClientCreated()` | `aegisone:user:api_client:created` |
| `UserApiClientEvent::onUserApiClientDeleted()` | `aegisone:user:api_client:deleted` |
| `UserApiClientEvent::onUserApiClientError()` | `aegisone:user:api_client:error` |
| `UserApiClientEvent::onUserApiClientUpdated()` | `aegisone:user:api_client:updated` |

### UserEvent

10 events. Payload keys and emit sites: [../events/user.html](../events/user.html)

| Method | Event id |
| --- | --- |
| `UserEvent::onUserApiKeyCreated()` | `aegisone:user:api_client:created` |
| `UserEvent::onUserApiKeyDeleted()` | `aegisone:user:api_client:deleted` |
| `UserEvent::onUserApiKeyUpdated()` | `aegisone:user:api_client:updated` |
| `UserEvent::onUserCreated()` | `aegisone:user:created` |
| `UserEvent::onUserDeleted()` | `aegisone:user:deleted` |
| `UserEvent::onUserSshKeyCreated()` | `aegisone:user:ssh_key:created` |
| `UserEvent::onUserSshKeyDeleted()` | `aegisone:user:ssh_key:deleted` |
| `UserEvent::onUserSshKeyUpdated()` | `aegisone:user:ssh_key:updated` |
| `UserEvent::onUserUpdate()` | `aegisone:user:update` |
| `UserEvent::onUserUpdated()` | `aegisone:user:updated` |

### UserSshKeyEvent

4 events. Payload keys and emit sites: [../events/user-ssh-key.html](../events/user-ssh-key.html)

| Method | Event id |
| --- | --- |
| `UserSshKeyEvent::onUserSshKeyCreated()` | `aegisone:user:ssh_key:created` |
| `UserSshKeyEvent::onUserSshKeyDeleted()` | `aegisone:user:ssh_key:deleted` |
| `UserSshKeyEvent::onUserSshKeyError()` | `aegisone:user:ssh_key:error` |
| `UserSshKeyEvent::onUserSshKeyUpdated()` | `aegisone:user:ssh_key:updated` |

### VdsEvent

17 events. Payload keys and emit sites: [../events/vds.html](../events/vds.html)

| Method | Event id |
| --- | --- |
| `VdsEvent::onVdsBackupCreated()` | `aegisone:vds:backup:create` |
| `VdsEvent::onVdsBackupDeleted()` | `aegisone:vds:backup:delete` |
| `VdsEvent::onVdsBackupRestored()` | `aegisone:vds:backup:restore` |
| `VdsEvent::onVdsConsoleAccessed()` | `aegisone:vds:console:access` |
| `VdsEvent::onVdsCreated()` | `aegisone:vds:created` |
| `VdsEvent::onVdsDeleted()` | `aegisone:vds:deleted` |
| `VdsEvent::onVdsIsoMounted()` | `aegisone:vds:iso:mount` |
| `VdsEvent::onVdsIsoUnmounted()` | `aegisone:vds:iso:unmount` |
| `VdsEvent::onVdsNetworkUpdated()` | `aegisone:vds:network:update` |
| `VdsEvent::onVdsPowerAction()` | `aegisone:vds:power:action` |
| `VdsEvent::onVdsQemuHardwareUpdated()` | `aegisone:vds:qemu:hardware:update` |
| `VdsEvent::onVdsReinstalled()` | `aegisone:vds:reinstall` |
| `VdsEvent::onVdsSubuserCreated()` | `aegisone:vds:subuser:create` |
| `VdsEvent::onVdsSubuserDeleted()` | `aegisone:vds:subuser:delete` |
| `VdsEvent::onVdsSuspended()` | `aegisone:vds:suspended` |
| `VdsEvent::onVdsUnsuspended()` | `aegisone:vds:unsuspended` |
| `VdsEvent::onVdsUpdated()` | `aegisone:vds:updated` |

### VdsNodeEvent

10 events. Payload keys and emit sites: [../events/vds-node.html](../events/vds-node.html)

| Method | Event id |
| --- | --- |
| `VdsNodeEvent::onVdsNodeCreated()` | `aegisone:vds:node:create` |
| `VdsNodeEvent::onVdsNodeDeleted()` | `aegisone:vds:node:delete` |
| `VdsNodeEvent::onVdsNodeIpCreated()` | `aegisone:vds:node:ip:create` |
| `VdsNodeEvent::onVdsNodeIpDeleted()` | `aegisone:vds:node:ip:delete` |
| `VdsNodeEvent::onVdsNodeIpPrimarySet()` | `aegisone:vds:node:ip:primary` |
| `VdsNodeEvent::onVdsNodeIpUpdated()` | `aegisone:vds:node:ip:update` |
| `VdsNodeEvent::onVdsNodeUpdated()` | `aegisone:vds:node:update` |
| `VdsNodeEvent::onVdsTemplateCreated()` | `aegisone:vds:template:create` |
| `VdsNodeEvent::onVdsTemplateDeleted()` | `aegisone:vds:template:delete` |
| `VdsNodeEvent::onVdsTemplateUpdated()` | `aegisone:vds:template:update` |

### WebNodeEvent

4 events. Payload keys and emit sites: [../events/web-node.html](../events/web-node.html)

| Method | Event id |
| --- | --- |
| `WebNodeEvent::onWebNodeCreated()` | `aegisone:web:node:create` |
| `WebNodeEvent::onWebNodeDeleted()` | `aegisone:web:node:delete` |
| `WebNodeEvent::onWebNodeKeyReset()` | `aegisone:web:node:key:reset` |
| `WebNodeEvent::onWebNodeUpdated()` | `aegisone:web:node:update` |

### WebPlatesEvent

3 events. Payload keys and emit sites: [../events/web-plates.html](../events/web-plates.html)

| Method | Event id |
| --- | --- |
| `WebPlatesEvent::onWebPlateCreated()` | `aegisone:admin:web_plates:plate:created` |
| `WebPlatesEvent::onWebPlateDeleted()` | `aegisone:admin:web_plates:plate:deleted` |
| `WebPlatesEvent::onWebPlateUpdated()` | `aegisone:admin:web_plates:plate:updated` |

### WebSpaceEvent

33 events. Payload keys and emit sites: [../events/web-space.html](../events/web-space.html)

| Method | Event id |
| --- | --- |
| `WebSpaceEvent::onWebSpaceAppInstalled()` | `aegisone:webspace:app:installed` |
| `WebSpaceEvent::onWebSpaceAppUpdated()` | `aegisone:webspace:app:updated` |
| `WebSpaceEvent::onWebSpaceBackupCreated()` | `aegisone:webspace:backup:create` |
| `WebSpaceEvent::onWebSpaceBackupDeleted()` | `aegisone:webspace:backup:delete` |
| `WebSpaceEvent::onWebSpaceBackupRestored()` | `aegisone:webspace:backup:restore` |
| `WebSpaceEvent::onWebSpaceConsoleAccessed()` | `aegisone:webspace:console:access` |
| `WebSpaceEvent::onWebSpaceCreated()` | `aegisone:webspace:created` |
| `WebSpaceEvent::onWebSpaceDatabaseCreated()` | `aegisone:webspace:database:create` |
| `WebSpaceEvent::onWebSpaceDatabaseDeleted()` | `aegisone:webspace:database:delete` |
| `WebSpaceEvent::onWebSpaceDeleted()` | `aegisone:webspace:deleted` |
| `WebSpaceEvent::onWebSpaceDirectoryCreated()` | `aegisone:webspace:directory:create` |
| `WebSpaceEvent::onWebSpaceDnsRecordCreated()` | `aegisone:webspace:dns:record:created` |
| `WebSpaceEvent::onWebSpaceDnsRecordDeleted()` | `aegisone:webspace:dns:record:deleted` |
| `WebSpaceEvent::onWebSpaceDnsRecordUpdated()` | `aegisone:webspace:dns:record:updated` |
| `WebSpaceEvent::onWebSpaceDnsZoneLinked()` | `aegisone:webspace:dns:zone:linked` |
| `WebSpaceEvent::onWebSpaceDnsZoneUnlinked()` | `aegisone:webspace:dns:zone:unlinked` |
| `WebSpaceEvent::onWebSpaceFilesDeleted()` | `aegisone:webspace:files:delete` |
| `WebSpaceEvent::onWebSpaceMailboxCreated()` | `aegisone:webspace:mailbox:create` |
| `WebSpaceEvent::onWebSpaceMailboxDeleted()` | `aegisone:webspace:mailbox:delete` |
| `WebSpaceEvent::onWebSpaceReinstalled()` | `aegisone:webspace:reinstall` |
| `WebSpaceEvent::onWebSpaceScheduleCreated()` | `aegisone:webspace:schedule:create` |
| `WebSpaceEvent::onWebSpaceScheduleDeleted()` | `aegisone:webspace:schedule:delete` |
| `WebSpaceEvent::onWebSpaceScheduleUpdated()` | `aegisone:webspace:schedule:update` |
| `WebSpaceEvent::onWebSpaceSftpAccountCreated()` | `aegisone:webspace:sftp:account:created` |
| `WebSpaceEvent::onWebSpaceSftpAccountDeleted()` | `aegisone:webspace:sftp:account:deleted` |
| `WebSpaceEvent::onWebSpaceSftpAccountUpdated()` | `aegisone:webspace:sftp:account:updated` |
| `WebSpaceEvent::onWebSpaceSftpPasswordReset()` | `aegisone:webspace:sftp:password:reset` |
| `WebSpaceEvent::onWebSpaceSubuserCreated()` | `aegisone:webspace:subuser:create` |
| `WebSpaceEvent::onWebSpaceSubuserDeleted()` | `aegisone:webspace:subuser:delete` |
| `WebSpaceEvent::onWebSpaceSubuserUpdated()` | `aegisone:webspace:subuser:update` |
| `WebSpaceEvent::onWebSpaceSuspended()` | `aegisone:webspace:suspended` |
| `WebSpaceEvent::onWebSpaceUnsuspended()` | `aegisone:webspace:unsuspended` |
| `WebSpaceEvent::onWebSpaceUpdated()` | `aegisone:webspace:updated` |

### WingsEvent

22 events. Payload keys and emit sites: [../events/wings.html](../events/wings.html)

| Method | Event id |
| --- | --- |
| `WingsEvent::onWingsActivityLogged()` | `aegisone:wings:activity:logged` |
| `WingsEvent::onWingsBackupCompletionReported()` | `aegisone:wings:backup:completion:reported` |
| `WingsEvent::onWingsBackupRestorationReported()` | `aegisone:wings:backup:restoration:reported` |
| `WingsEvent::onWingsBackupUploadInfoRetrieved()` | `aegisone:wings:backup:upload:info:retrieved` |
| `WingsEvent::onWingsDockerDiskUsageRetrieved()` | `aegisone:wings:docker:disk:usage:retrieved` |
| `WingsEvent::onWingsDockerPruneCompleted()` | `aegisone:wings:docker:prune:completed` |
| `WingsEvent::onWingsError()` | `aegisone:wings:error` |
| `WingsEvent::onWingsNodeConnectionStatus()` | `aegisone:wings:node:connection:status` |
| `WingsEvent::onWingsNodeError()` | `aegisone:wings:node:error` |
| `WingsEvent::onWingsNodeIpsRetrieved()` | `aegisone:wings:node:ips:retrieved` |
| `WingsEvent::onWingsNodeSystemInfoRetrieved()` | `aegisone:wings:node:system:info:retrieved` |
| `WingsEvent::onWingsNodeUtilizationRetrieved()` | `aegisone:wings:node:utilization:retrieved` |
| `WingsEvent::onWingsRemoteServersRetrieved()` | `aegisone:wings:servers:remote:retrieved` |
| `WingsEvent::onWingsServerConnectionStatus()` | `aegisone:wings:server:connection:status` |
| `WingsEvent::onWingsServerError()` | `aegisone:wings:server:error` |
| `WingsEvent::onWingsServerInfoRetrieved()` | `aegisone:wings:server:info:retrieved` |
| `WingsEvent::onWingsServerInstallCompleted()` | `aegisone:wings:server:install:completed` |
| `WingsEvent::onWingsServerInstallRetrieved()` | `aegisone:wings:server:install:retrieved` |
| `WingsEvent::onWingsServersResetCompleted()` | `aegisone:wings:servers:reset:completed` |
| `WingsEvent::onWingsServerStatusRetrieved()` | `aegisone:wings:server:status:retrieved` |
| `WingsEvent::onWingsServerStatusUpdated()` | `aegisone:wings:server:status:updated` |
| `WingsEvent::onWingsSftpAuthentication()` | `aegisone:wings:sftp:authentication` |
