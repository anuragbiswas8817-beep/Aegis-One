import { useState } from 'react';
import { useQuery, useQueryClient, type UseQueryResult } from '@tanstack/react-query';
import { ServerContentBlock, TitledGreyBox, useCurrentServerRequired, useServerPermission } from '@aegisone/sdk';
import { httpErrorToHuman } from '@aegisone/sdk/api';
import { cancelOperation, getContext, getOperations, getProviders } from '../api';
import { titleCase } from '../format';
import type { MinecraftContext, MinecraftOperation, ProviderInfo } from '../types';
import OperationCard from '../components/OperationCard';
import ArtifactBrowser from '../components/ArtifactBrowser';
import QueryError from '../components/QueryError';
import ManagementPanel from './ManagementPanel';

function ContextItem({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <div className='minecraft-tools__muted'>{label}</div>
            <div>{value}</div>
        </div>
    );
}

function ContextPanel({ context }: { context: UseQueryResult<MinecraftContext> }) {
    if (context.isError) {
        return <QueryError error={context.error} onRetry={() => context.refetch()} />;
    }

    if (context.isLoading) {
        return <p className='minecraft-tools__muted'>Detecting Minecraft context…</p>;
    }

    const data = context.data;

    if (!data) {
        return null;
    }

    return (
        <>
            <div className='minecraft-tools__grid'>
                <ContextItem label='Edition' value={titleCase(data.edition)} />
                <ContextItem label='Software' value={titleCase(data.software)} />
                <ContextItem label='Minecraft version' value={data.minecraft_version ?? 'Not reliably detected'} />
                <ContextItem label='Server / loader version' value={data.software_version ?? 'Not reliably detected'} />
                {data.build_type && <ContextItem label='Forge build type' value={titleCase(data.build_type)} />}
            </div>
            {!data.detected && (
                <p className='minecraft-tools__muted'>
                    This egg is not recognized as a Java or Bedrock Minecraft server. No startup command or hidden
                    variable is exposed.
                </p>
            )}
        </>
    );
}

function ProviderPanel({ providers }: { providers: UseQueryResult<ProviderInfo[]> }) {
    if (providers.isError) {
        return <QueryError error={providers.error} onRetry={() => providers.refetch()} />;
    }

    if (providers.isLoading) {
        return <p className='minecraft-tools__muted'>Loading provider configuration…</p>;
    }

    return (
        <>
            <div className='minecraft-tools__grid'>
                {(providers.data ?? []).map((provider) => (
                    <section className='minecraft-tools__card' key={provider.id}>
                        <h3>{provider.name}</h3>
                        <p>{provider.description}</p>
                        <p>
                            <span
                                className={`minecraft-tools__badge${provider.configured ? ' minecraft-tools__badge--success' : ' minecraft-tools__badge--warning'}`}
                            >
                                {provider.configured ? 'Configured' : 'Administrator setup required'}
                            </span>
                        </p>
                    </section>
                ))}
            </div>
            <p className='minecraft-tools__muted'>
                CurseForge requires an API key in the extension’s administrator settings. Provider credentials and
                download URLs stay on the panel.
            </p>
        </>
    );
}

function OperationsPanel({
    operations,
    canCancel,
    cancelling,
    onCancel,
}: {
    operations: UseQueryResult<MinecraftOperation[]>;
    canCancel: boolean;
    cancelling: string | null;
    onCancel: (operation: MinecraftOperation) => void;
}) {
    if (operations.isError) {
        return <QueryError error={operations.error} onRetry={() => operations.refetch()} />;
    }

    if (operations.isLoading) {
        return <p className='minecraft-tools__muted'>Loading artifact operations…</p>;
    }

    const rows = operations.data ?? [];

    if (rows.length === 0) {
        return <p className='minecraft-tools__empty'>No artifact downloads have been started for this server.</p>;
    }

    return (
        <>
            <div className='minecraft-tools__operations'>
                {rows.map((operation) => (
                    <OperationCard
                        key={operation.id}
                        operation={operation}
                        canCancel={canCancel}
                        cancelling={cancelling === operation.id}
                        onCancel={onCancel}
                    />
                ))}
            </div>
            <p className='minecraft-tools__muted'>
                Downloads use an isolated staging directory. A completed row means the staged file matched the
                provider’s byte size and was moved without overwriting; provider checksums are metadata, not a verified
                hash result.
            </p>
        </>
    );
}

export default function OverviewScreen() {
    const server = useCurrentServerRequired();
    const uuid = server.attributes.uuid;
    const queryClient = useQueryClient();
    const canView = useServerPermission('ext.minecraft-tools.view');
    const canDownload = useServerPermission(['ext.minecraft-tools.downloads', 'file.create', 'file.update']);
    const canCancel = useServerPermission(['ext.minecraft-tools.downloads', 'file.update']);
    const [cancelling, setCancelling] = useState<string | null>(null);
    const [actionError, setActionError] = useState<string | null>(null);

    const context = useQuery({
        queryKey: ['minecraft-tools', uuid, 'context'],
        queryFn: () => getContext(uuid),
        enabled: canView,
        retry: false,
    });
    const providers = useQuery({
        queryKey: ['minecraft-tools', uuid, 'providers'],
        queryFn: () => getProviders(uuid),
        enabled: canView,
        retry: false,
    });
    const operations = useQuery({
        queryKey: ['minecraft-tools', uuid, 'operations'],
        queryFn: () => getOperations(uuid),
        enabled: canView,
        retry: false,
        refetchInterval: 4000,
        refetchIntervalInBackground: false,
    });

    const refresh = () => queryClient.invalidateQueries({ queryKey: ['minecraft-tools', uuid] });
    const cancel = async (operation: MinecraftOperation) => {
        if (
            !window.confirm(`Cancel the download of ${operation.file_name}? Any partial file will remain in staging.`)
        ) {
            return;
        }

        setCancelling(operation.id);
        setActionError(null);
        try {
            await cancelOperation(uuid, operation.id);
            await refresh();
        } catch (error) {
            setActionError(httpErrorToHuman(error));
        } finally {
            setCancelling(null);
        }
    };

    if (!canView) {
        return (
            <ServerContentBlock title='Minecraft Tools'>
                <p>You do not have permission to view this server’s Minecraft tools.</p>
            </ServerContentBlock>
        );
    }

    return (
        <ServerContentBlock title='Minecraft Tools'>
            <div className='minecraft-tools'>
                <div className='minecraft-tools__actions'>
                    <button type='button' className='minecraft-tools__button' onClick={refresh}>
                        Refresh
                    </button>
                    <span className='minecraft-tools__muted'>
                        Shared layer · provider metadata and staged artifact operations
                    </span>
                </div>
                {actionError && (
                    <p className='minecraft-tools__error' role='alert'>
                        {actionError}
                    </p>
                )}
                <TitledGreyBox title='Detected server context'>
                    <ContextPanel context={context} />
                </TitledGreyBox>
                <TitledGreyBox title='Metadata providers'>
                    <ProviderPanel providers={providers} />
                </TitledGreyBox>
                <ManagementPanel serverUuid={uuid} />
                <TitledGreyBox title='Artifact downloads'>
                    <ArtifactBrowser
                        serverUuid={uuid}
                        context={context.data}
                        providers={providers.data ?? []}
                        canDownload={canDownload}
                        onStarted={refresh}
                    />
                </TitledGreyBox>
                <TitledGreyBox title='Artifact operations'>
                    <OperationsPanel
                        operations={operations}
                        canCancel={canCancel}
                        cancelling={cancelling}
                        onCancel={cancel}
                    />
                </TitledGreyBox>
            </div>
        </ServerContentBlock>
    );
}
