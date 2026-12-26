import { cn } from '@aegisone/sdk';
import type { ViewProps } from '@aegisone/sdk/theme';

/** The engine owns terminal output and command history; Arix owns the surrounding surface. */
export default function Terminal({ className, Default }: ViewProps<'server.terminal'>) {
    return <Default className={cn('arix-terminal', className)} />;
}
