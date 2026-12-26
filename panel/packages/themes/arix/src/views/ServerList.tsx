import { Play, RotateCcw, Server as ServerIcon, Square } from 'lucide-react';
import {
    Button,
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
    NewLinkButton,
    PageHeading,
    Pagination,
    Spinner,
    Switch,
    cn,
} from '@aegisone/sdk';
import { Slot, View, type ServerListItem, type ServerListModel, type ViewProps } from '@aegisone/sdk/theme';

/** Power actions use the dashboard item's own model, so they also work before a console connects. */
function PowerButtons({ item }: { item: ServerListItem }) {
    const { state, permissions, actions, sending } = item;

    if (state.kind !== 'ready') {
        return null;
    }

    return (
        <div className='arix-server-tile-power'>
            {state.power === 'offline'
                ? permissions.start && (
                      <Button size='xsmall' color='green' disabled={sending} onClick={actions.start}>
                          <Play className='size-3.5' aria-hidden /> Start
                      </Button>
                  )
                : [
                      permissions.restart && (
                          <Button key='restart' size='xsmall' color='grey' disabled={sending} onClick={actions.restart}>
                              <RotateCcw className='size-3.5' aria-hidden /> Restart
                          </Button>
                      ),
                      permissions.stop && (
                          <Button key='stop' size='xsmall' color='red' disabled={sending} onClick={actions.stop}>
                              <Square className='size-3.5' aria-hidden /> Stop
                          </Button>
                      ),
                  ]}
        </div>
    );
}

function ServerTile({ item, className }: { item: ServerListItem; className?: string }) {
    const { server } = item;

    return (
        <li className={cn('arix-server-tile', className)}>
            <Slot name='dashboard.serverRow.before' data={server} />
            <View name='dashboard.serverCard' server={server} />
            <Slot name='dashboard.serverRow.metrics.after' data={server} />
            <PowerButtons item={item} />
            <Slot name='dashboard.serverRow.after' data={server} />
        </li>
    );
}

function NoServers({ model }: { model: ServerListModel }) {
    const others = model.scope === 'others';

    return (
        <Empty className='arix-surface rounded-lg'>
            <EmptyHeader>
                <EmptyMedia variant='icon'>
                    <ServerIcon />
                </EmptyMedia>
                <EmptyTitle>{others ? 'No other servers' : 'No servers yet'}</EmptyTitle>
                <EmptyDescription>
                    {others
                        ? 'There are no servers owned by other users.'
                        : 'Servers you own or are invited to will appear here.'}
                </EmptyDescription>
            </EmptyHeader>
            {model.canCreateServers && (
                <EmptyContent>
                    <NewLinkButton to='/panel/servers/new'>New server</NewLinkButton>
                </EmptyContent>
            )}
        </Empty>
    );
}

/** The dashboard's server cards in an Arix grid, with the original pagination and extension slots. */
export default function ServerList({ model, className }: ViewProps<'dashboard.serverList'>) {
    const others = model.scope === 'others';
    const { pagination } = model;

    return (
        <div className={cn('arix-server-list', className)}>
            <PageHeading
                title='Servers'
                className='mb-4'
                actions={
                    model.canViewOthers && (
                        <Switch
                            checked={others}
                            onChange={() => model.actions.setScope(others ? 'mine' : 'others')}
                            label={others ? "Showing others' servers" : 'Showing your servers'}
                            controlPosition='end'
                            className='gap-2'
                        />
                    )
                }
            />
            <Slot name='dashboard.before' />
            {pagination ? (
                <Pagination
                    data={{
                        data: [...model.servers],
                        meta: {
                            pagination: {
                                total: pagination.total,
                                count: pagination.count,
                                per_page: pagination.perPage,
                                current_page: pagination.currentPage,
                                total_pages: pagination.totalPages,
                            },
                        },
                    }}
                    onPageSelect={model.actions.setPage}
                >
                    {({ items }) =>
                        items.length > 0 ? (
                            <ul className='arix-server-grid'>
                                {items.map((item) => (
                                    <ServerTile key={item.uuid} item={item} />
                                ))}
                            </ul>
                        ) : (
                            <NoServers model={model} />
                        )
                    }
                </Pagination>
            ) : (
                <Spinner centered size='large' />
            )}
            <Slot name='dashboard.after' />
        </div>
    );
}
