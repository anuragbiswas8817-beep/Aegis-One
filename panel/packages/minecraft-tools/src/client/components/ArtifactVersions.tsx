import type { UseQueryResult } from '@tanstack/react-query';
import { formatDate, titleCase } from '../format';
import type { ProviderProject, ProviderVersion, ProviderVersionsResult } from '../types';
import Pagination from './Pagination';
import QueryError from './QueryError';

interface Props {
    project: ProviderProject | null;
    versions: UseQueryResult<ProviderVersionsResult>;
    selected: ProviderVersion | null;
    page: number;
    onPage: (page: number) => void;
    onChoose: (version: ProviderVersion) => void;
}

export default function ArtifactVersions({ project, versions, selected, page, onPage, onChoose }: Props) {
    if (!project) {
        return null;
    }

    if (versions.isError) {
        return <QueryError error={versions.error} onRetry={() => versions.refetch()} />;
    }

    if (versions.isLoading) {
        return <p className='minecraft-tools__muted'>Loading versions…</p>;
    }

    const data = versions.data;

    return (
        <section className='minecraft-tools__card minecraft-tools__versions'>
            <h4>Versions · {project.name}</h4>
            {data?.warning && <p className='minecraft-tools__warning'>{data.warning}</p>}
            {data?.items.length === 0 && <p className='minecraft-tools__empty'>No versions matched these filters.</p>}
            <div className='minecraft-tools__operations'>
                {data?.items.map((item) => (
                    <button
                        type='button'
                        key={item.id}
                        className='minecraft-tools__button'
                        aria-pressed={selected?.id === item.id}
                        onClick={() => onChoose(item)}
                    >
                        {item.name} · {titleCase(item.channel)} · {formatDate(item.published_at)}
                    </button>
                ))}
            </div>
            <Pagination page={page} hasMore={data?.pagination.has_more ?? false} onPage={onPage} />
        </section>
    );
}
