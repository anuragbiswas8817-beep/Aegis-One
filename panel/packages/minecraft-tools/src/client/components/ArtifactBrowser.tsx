import { useState, type FormEvent } from 'react';
import { useQuery } from '@tanstack/react-query';
import { getVersions, searchProvider } from '../api';
import { defaultDirectory, defaultPlatform, isJavaContext, providerSupportsContext } from '../compatibility';
import type { MinecraftContext, ProviderFile, ProviderInfo, ProviderProject, ProviderVersion } from '../types';
import ArtifactBrowserForm from './ArtifactBrowserForm';
import ArtifactSearchResults from './ArtifactSearchResults';
import ArtifactVersions from './ArtifactVersions';
import DownloadReview from './DownloadReview';
import { useArtifactDownload } from '../useArtifactDownload';

interface Props {
    serverUuid: string;
    context: MinecraftContext | undefined;
    providers: ProviderInfo[];
    canDownload: boolean;
    onStarted: () => void;
}

interface ContextFilters {
    gameVersion: string | null;
    loader: string | null;
}

interface QueueState {
    canDownload: boolean;
    providerConfigured: boolean;
    supported: boolean;
    javaContext: boolean;
    projectIdentifier: string;
    project: ProviderProject | null;
    version: ProviderVersion | null;
    files: ProviderFile[];
    needsFileChoice: boolean;
    fileName: string;
    needsPlatform: boolean;
}

function canQueueDownload(input: QueueState): boolean {
    if (!input.canDownload || !input.providerConfigured || !input.supported || !input.javaContext) {
        return false;
    }

    if (!input.projectIdentifier || !input.project || !input.version || input.files.length === 0) {
        return false;
    }

    if (input.needsFileChoice && input.fileName === '') {
        return false;
    }

    return !input.needsPlatform;
}

function needsPlatformChoice(providerId: string, platformValue: string, files: ProviderFile[]): boolean {
    if (providerId !== 'hangar' || platformValue !== '') {
        return false;
    }

    const platforms = new Set(files.map((file) => file.platform).filter((value): value is string => value !== null));

    return platforms.size > 1;
}

function selectedFileName(item: ProviderVersion): string {
    const primary = item.files.filter((file) => file.primary);

    if (item.files.length !== 1 && primary.length !== 1) {
        return '';
    }

    const selected = primary[0] ?? item.files[0];

    return selected?.name ?? '';
}

function contextFilters(context: MinecraftContext | undefined): ContextFilters {
    return {
        gameVersion: context?.minecraft_version ?? null,
        loader: context?.loader ?? null,
    };
}

function BrowserMessages({
    provider,
    javaContext,
    supported,
    software,
    error,
    notice,
}: {
    provider: ProviderInfo | undefined;
    javaContext: boolean;
    supported: boolean;
    software: string | undefined;
    error: string | null;
    notice: string | null;
}) {
    return (
        <>
            {provider?.configured === false && (
                <p className='minecraft-tools__muted'>
                    An administrator must configure {provider.name} before searching it.
                </p>
            )}
            {!javaContext && (
                <p className='minecraft-tools__muted'>
                    Downloading requires a recognized Java Minecraft context. Metadata browsing remains available.
                </p>
            )}
            {javaContext && !supported && (
                <p className='minecraft-tools__error'>
                    This provider does not support the detected {software} loader. Choose another provider.
                </p>
            )}
            {error && (
                <p className='minecraft-tools__error' role='alert'>
                    {error}
                </p>
            )}
            {notice && (
                <p className='minecraft-tools__notice' role='status'>
                    {notice}
                </p>
            )}
        </>
    );
}

export default function ArtifactBrowser({ serverUuid, context, providers, canDownload, onStarted }: Props) {
    const [providerId, setProviderId] = useState('modrinth');
    const [query, setQuery] = useState('');
    const [searchTerm, setSearchTerm] = useState('');
    const [searchRequested, setSearchRequested] = useState(false);
    const [searchPage, setSearchPage] = useState(1);
    const [project, setProject] = useState<ProviderProject | null>(null);
    const [version, setVersion] = useState<ProviderVersion | null>(null);
    const [versionsPage, setVersionsPage] = useState(1);
    const [platform, setPlatform] = useState('');
    const [fileName, setFileName] = useState('');
    const [directoryChoice, setDirectoryChoice] = useState<'/plugins' | '/mods' | null>(null);

    const { gameVersion, loader } = contextFilters(context);
    const provider = providers.find((item) => item.id === providerId);
    const platformValue = providerId === 'hangar' ? platform || defaultPlatform(context) : '';
    const projectIdentifier = project?.slug || project?.id || '';
    const directory = directoryChoice ?? defaultDirectory(context);
    const javaContext = isJavaContext(context);
    const supported = providerSupportsContext(providerId, context);

    const search = useQuery({
        queryKey: [
            'minecraft-tools',
            serverUuid,
            'artifact-search',
            providerId,
            searchTerm,
            searchPage,
            gameVersion,
            loader,
        ],
        queryFn: () =>
            searchProvider(serverUuid, providerId, { query: searchTerm, gameVersion, loader, page: searchPage }),
        enabled: searchRequested,
        retry: false,
    });
    const versions = useQuery({
        queryKey: [
            'minecraft-tools',
            serverUuid,
            'artifact-versions',
            providerId,
            projectIdentifier,
            versionsPage,
            platformValue,
            gameVersion,
            loader,
        ],
        queryFn: () =>
            getVersions(serverUuid, providerId, projectIdentifier, {
                gameVersion,
                loader,
                platform: platformValue || null,
                page: versionsPage,
            }),
        enabled: projectIdentifier !== '',
        retry: false,
    });

    const files = version?.files ?? [];
    const needsFileChoice = files.length > 1;
    const needsPlatform = needsPlatformChoice(providerId, platformValue, files);
    const canQueue = canQueueDownload({
        canDownload,
        providerConfigured: provider?.configured !== false,
        supported,
        javaContext,
        projectIdentifier,
        project,
        version,
        files,
        needsFileChoice,
        fileName,
        needsPlatform,
    });
    const { starting, error, notice, start, clearError, clearMessages } = useArtifactDownload({
        serverUuid,
        providerId,
        project,
        projectIdentifier,
        version,
        fileName,
        platformValue,
        directory,
        canStart: canQueue,
        onStarted,
    });
    const canStart = canQueue && !starting;

    const changeProvider = (id: string) => {
        setProviderId(id);
        setProject(null);
        setVersion(null);
        setFileName('');
        setSearchRequested(false);
        setSearchPage(1);
        setVersionsPage(1);
        setPlatform('');
        setDirectoryChoice(null);
        clearMessages();
    };

    const submitSearch = (event: FormEvent) => {
        event.preventDefault();
        setProject(null);
        setVersion(null);
        setSearchTerm(query.trim());
        setSearchPage(1);
        setSearchRequested(true);
        clearError();
    };

    const chooseProject = (item: ProviderProject) => {
        setProject(item);
        setVersion(null);
        setFileName('');
        setVersionsPage(1);
        setPlatform(providerId === 'hangar' ? defaultPlatform(context) : '');
        clearError();
    };

    const chooseVersion = (item: ProviderVersion) => {
        setVersion(item);
        setFileName(selectedFileName(item));
        clearError();
    };

    const changeSearchPage = (page: number) => {
        setSearchPage(page);
        setProject(null);
        setVersion(null);
        setFileName('');
    };

    const changeVersionsPage = (page: number) => {
        setVersionsPage(page);
        setVersion(null);
        setFileName('');
    };

    const changePlatform = (value: string) => {
        setPlatform(value);
        setVersion(null);
        setFileName('');
    };

    return (
        <div className='minecraft-tools__browser'>
            <div className='minecraft-tools__operation-header'>
                <div>
                    <h3>Find an artifact</h3>
                    <p className='minecraft-tools__muted'>
                        Search provider metadata, then review the exact file before queueing it.
                    </p>
                </div>
            </div>
            <ArtifactBrowserForm
                providerId={providerId}
                providers={providers}
                query={query}
                onProviderChange={changeProvider}
                onQueryChange={setQuery}
                onSubmit={submitSearch}
            />
            <BrowserMessages
                provider={provider}
                javaContext={javaContext}
                supported={supported}
                software={context?.software}
                error={error}
                notice={notice}
            />
            <ArtifactSearchResults
                requested={searchRequested}
                search={search}
                providerName={provider?.name ?? providerId}
                page={searchPage}
                onPage={changeSearchPage}
                onChoose={chooseProject}
            />
            <ArtifactVersions
                project={project}
                versions={versions}
                selected={version}
                page={versionsPage}
                onPage={changeVersionsPage}
                onChoose={chooseVersion}
            />
            <DownloadReview
                version={version}
                providerId={providerId}
                platformValue={platformValue}
                onPlatformChange={changePlatform}
                fileName={fileName}
                onFileNameChange={setFileName}
                directory={directory}
                onDirectoryChange={setDirectoryChoice}
                needsPlatform={needsPlatform}
                canDownload={canDownload}
                canStart={canStart}
                starting={starting}
                onStart={start}
            />
        </div>
    );
}
