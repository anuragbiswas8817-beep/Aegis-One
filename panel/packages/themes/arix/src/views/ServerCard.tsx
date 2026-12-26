import { ArrowUpRight } from 'lucide-react';
import { PanelLink, cn } from '@aegisone/sdk';
import { View, useThemeSettings, type ViewProps } from '@aegisone/sdk/theme';
import type { ThemeSettings } from '../theme-types';

function statusLabel(model: ViewProps<'dashboard.serverCard'>['model']): string {
    if (model.state.kind === 'ready') {
        return model.state.power;
    }

    return model.state.kind === 'unavailable' ? model.state.reason : 'loading';
}

/** Arix's banner-led server row, while retaining the engine's identity, address and metrics views. */
export default function ServerCard({ model, server, className }: ViewProps<'dashboard.serverCard'>) {
    const { serverBanner } = useThemeSettings<ThemeSettings>();
    const banner = serverBanner ?? '/assets/extensions/arix/minecraft-banner.png';
    const status = statusLabel(model);

    return (
        <article className={cn('arix-server-card', className)}>
            <div className='arix-server-banner'>
                <img src={banner} alt='' aria-hidden className='arix-server-banner-image' />
                <div className='arix-server-banner-shade' aria-hidden />
                <div className='arix-server-card-heading'>
                    <View name='dashboard.serverCard.identity' model={model} server={server} />
                    <span
                        className={cn('arix-status', status === 'running' && 'arix-status-online')}
                        data-status={status}
                    >
                        {status}
                    </span>
                </div>
            </div>
            <div className='arix-server-card-body'>
                <View name='dashboard.serverCard.address' model={model} server={server} />
                <View name='dashboard.serverCard.metrics' model={model} server={server} />
                <PanelLink
                    destination={{ to: '/server/$id', params: { id: model.identifier } }}
                    className='arix-manage-link'
                >
                    Manage server <ArrowUpRight className='size-4' aria-hidden />
                </PanelLink>
            </div>
        </article>
    );
}
