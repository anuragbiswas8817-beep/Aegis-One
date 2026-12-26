import { cn } from '@aegisone/sdk';
import type { ViewComponent, ViewName, ViewProps } from '@aegisone/sdk/theme';

/**
 * A theme layer around a Classic server page. `Default` keeps the page's model, actions, slots and
 * any layers below this one intact while giving every server route the same Arix page frame.
 */
function page<N extends ViewName>(): ViewComponent<N> {
    return function ArixServerPage({ className, Default }: ViewProps<N>) {
        return (
            <div className={cn('arix-page', className)}>
                <Default />
            </div>
        );
    };
}

export const Activity = page<'page.server.activity'>();
export const Schedules = page<'page.server.schedules'>();
export const ScheduleDetail = page<'page.server.schedules.detail'>();
export const Users = page<'page.server.users'>();
export const CreateSubuser = page<'page.server.users.create'>();
export const Backups = page<'page.server.backups'>();
export const Settings = page<'page.server.settings'>();
export const Files = page<'page.server.files'>();
export const FileEditor = page<'page.server.files.editor'>();
export const Databases = page<'page.server.databases'>();
export const Network = page<'page.server.network'>();
export const Startup = page<'page.server.startup'>();
export const Conflict = page<'server.conflict'>();
