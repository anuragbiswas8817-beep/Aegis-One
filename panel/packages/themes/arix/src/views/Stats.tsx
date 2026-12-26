import { cn } from '@aegisone/sdk';
import type { ViewProps } from '@aegisone/sdk/theme';

/** Keep the live resource model and tile behavior; Arix restyles the tiles through their skin. */
export default function Stats({ className, Default }: ViewProps<'server.stats'>) {
    return (
        <div className={cn('arix-stats', className)}>
            <Default className='arix-classic-stats' />
        </div>
    );
}
