import { Alert, ServerContentBlock, cn } from '@aegisone/sdk';
import { Slot, View, type ServerConsoleModel, type ViewProps } from '@aegisone/sdk/theme';

const notices = {
    maintenance: 'The node of this server is currently under maintenance and all actions are unavailable.',
    installing: 'This server is currently running its installation process and most actions are unavailable.',
    transferring: 'This server is currently being transferred to another node and all actions are unavailable.',
} satisfies Record<NonNullable<ServerConsoleModel['notice']>, string>;

/**
 * The console keeps the engine's terminal, graphs, feature prompts and extension slots. Power is in
 * the server layout's header, so it is available on every server page without being duplicated here.
 */
export default function ConsolePage({ model, active, className }: ViewProps<'page.server.console'>) {
    return (
        <ServerContentBlock title={active ? 'Console' : undefined} className={cn('arix-console', className)}>
            {model.notice && (
                <Alert type='warning' className='mb-4'>
                    {notices[model.notice]}
                </Alert>
            )}
            <Slot name='server.console.before' data={model.server} />
            <div className='arix-console-grid grid gap-4 xl:grid-cols-[minmax(0,1fr)_18rem]'>
                <View name='server.terminal' className='arix-console-terminal' />
                <View name='server.stats' className='arix-console-stats' />
            </div>
            <View name='server.graphs' className='arix-console-graphs mt-4 gap-4' />
            <Slot name='server.console.after' data={model.server} />
            {model.features.map((name) => (
                <View key={name} name={name} />
            ))}
        </ServerContentBlock>
    );
}
