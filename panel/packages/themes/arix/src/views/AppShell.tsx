import { LayoutGrid, LogOut, Shield, UserRound, type LucideIcon } from 'lucide-react';
import { Avatar, PanelLink, SpinnerOverlay, Tooltip, cn } from '@aegisone/sdk';
import {
    Main,
    Slot,
    View,
    useThemeSettings,
    type AppLayoutLink,
    type AppLayoutModel,
    type ViewProps,
} from '@aegisone/sdk/theme';
import type { ThemeSettings } from '../theme-types';
import SchemeSwitch from '../SchemeSwitch';

const icons: Record<AppLayoutLink['id'], LucideIcon> = {
    dashboard: LayoutGrid,
    admin: Shield,
    account: UserRound,
};

const linkClass = cn(
    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-muted-foreground no-underline transition',
    'hover:bg-popover hover:text-foreground data-[status=active]:bg-primary/15 data-[status=active]:text-primary'
);

function Brand({ model }: { model: AppLayoutModel }) {
    const { logo } = useThemeSettings<ThemeSettings>();

    return (
        <PanelLink
            destination={{ to: '/' }}
            className='flex min-w-0 items-center gap-2 px-2 font-semibold no-underline'
        >
            <img
                src={logo ?? '/assets/extensions/arix/Arix.png'}
                alt=''
                className='size-9 shrink-0 rounded-lg object-cover shadow-md'
            />
            <span className='truncate text-foreground'>{model.brand.name}</span>
        </PanelLink>
    );
}

function Links({ model, compact }: { model: AppLayoutModel; compact: boolean }) {
    return (
        <>
            <Slot name='nav.items.before' />
            {model.links.map((link) => {
                const Glyph = icons[link.id];

                return (
                    <PanelLink
                        key={link.id}
                        destination={link.destination}
                        exact={link.exact}
                        className={linkClass}
                        aria-label={link.label}
                    >
                        <Glyph className='size-4 shrink-0' aria-hidden />
                        <span className={compact ? 'lg:sr-only' : undefined}>{link.label}</span>
                    </PanelLink>
                );
            })}
            <Slot name='nav.items.after' />
        </>
    );
}

function AccountControls({ model, compact }: { model: AppLayoutModel; compact: boolean }) {
    return (
        <div className='flex items-center gap-2'>
            <Avatar name={model.user.uuid} size={30} />
            <span className={cn('min-w-0 flex-1 truncate text-sm', compact && 'lg:sr-only')}>
                {model.user.username}
            </span>
            <SchemeSwitch />
            <Tooltip content='Sign out'>
                <button type='button' aria-label='Sign out' onClick={model.signOut} className={linkClass}>
                    <LogOut className='size-4' aria-hidden />
                </button>
            </Tooltip>
        </div>
    );
}

/** Arix's sidebar, top-bar and compact-sidebar interpretations of the same app links. */
export default function AppShell({ model, children, className }: ViewProps<'layout.app'>) {
    const {
        navigation = 'sidebar',
        compact,
        announcementEnabled,
        announcement = '',
    } = useThemeSettings<ThemeSettings>();
    const sidebar = navigation !== 'top';
    const compactNavigation = navigation === 'compact';

    return (
        <div className={cn('min-h-dvh', className, compact && 'arix-compact')}>
            <SpinnerOverlay visible={model.signingOut} fixed />
            {announcementEnabled && announcement ? (
                <div
                    role='status'
                    className='border-b border-primary/30 bg-primary/15 px-4 py-2 text-center text-sm text-foreground'
                >
                    {announcement}
                </div>
            ) : null}
            <div className={cn('flex min-h-dvh flex-col', sidebar && 'lg:flex-row')}>
                {sidebar ? (
                    <aside
                        className={cn(
                            'arix-sidebar flex shrink-0 items-center gap-2 border-border/70 p-3 lg:sticky lg:top-0 lg:h-dvh lg:flex-col lg:items-stretch lg:gap-6 lg:p-4',
                            compactNavigation ? 'lg:w-20' : 'lg:w-64'
                        )}
                    >
                        <Brand model={model} />
                        <nav aria-label='Main' className='flex flex-1 gap-1 lg:flex-none lg:flex-col'>
                            <Links model={model} compact={compactNavigation} />
                        </nav>
                        <View name='app.search' className={linkClass} />
                        <div className='lg:mt-auto'>
                            <AccountControls model={model} compact={compactNavigation} />
                        </div>
                    </aside>
                ) : null}
                <div className='min-w-0 flex-1'>
                    {!sidebar ? (
                        <header className='arix-topbar sticky top-0 z-20 border-b border-border/70 px-4 py-3'>
                            <div className='mx-auto flex max-w-panel flex-wrap items-center gap-3'>
                                <Brand model={model} />
                                <nav aria-label='Main' className='flex flex-1 flex-wrap items-center gap-1'>
                                    <Links model={model} compact={false} />
                                </nav>
                                <View name='app.search' className={linkClass} />
                                <AccountControls model={model} compact={false} />
                            </div>
                        </header>
                    ) : null}
                    <Main className='arix-main'>{children}</Main>
                </div>
            </div>
        </div>
    );
}
