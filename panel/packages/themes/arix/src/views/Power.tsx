import { cn } from '@aegisone/sdk';
import type { ViewProps } from '@aegisone/sdk/theme';

/** Keep Classic's permissions, actions, confirmation dialog and power slots under Arix's skin. */
export default function Power({ className, Default }: ViewProps<'server.power'>) {
    return <Default className={cn('arix-power', className)} />;
}
