import { cn } from '@aegisone/sdk';
import { View, type ViewProps } from '@aegisone/sdk/theme';

function statusLabel(state: ViewProps<'layout.server'>['model']['state']): string {
    return state ?? 'loading';
}

/**
 * Arix's server header over Classic's navigation and page outlet. `Default` keeps the navigation
 * model, admin links, extension items and both navigation slots intact.
 */
export default function ServerLayout({ model, Default }: ViewProps<'layout.server'>) {
    const status = statusLabel(model.state);

    return (
        <div className='arix-server-layout'>
            <header className='arix-server-header page-width'>
                <div className='arix-server-header-copy'>
                    <span className='arix-server-kicker'>Server</span>
                    <h1>{model.name}</h1>
                    <p>{model.identifier}</p>
                </div>
                <div className='arix-server-header-actions'>
                    <span
                        className={cn('arix-status', status === 'running' && 'arix-status-online')}
                        data-status={status}
                    >
                        {status}
                    </span>
                    {/* Power controls are shared by every server page, not just the console. */}
                    {!model.conflict && <View name='server.power' />}
                </div>
            </header>
            <Default className='arix-classic-server-layout' />
        </div>
    );
}
