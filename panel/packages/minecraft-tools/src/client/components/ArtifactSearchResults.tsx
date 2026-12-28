import type { UseQueryResult } from '@tanstack/react-query';
import { titleCase } from '../format';
import type { ProviderProject, ProviderSearchResult } from '../types';
import Pagination from './Pagination';
import QueryError from './QueryError';

interface Props {
    requested: boolean;
    search: UseQueryResult<ProviderSearchResult>;
    providerName: string;
    page: number;
    onPage: (page: number) => void;
    onChoose: (project: ProviderProject) => void;
}

function loaderLabel(loaders: string[]): string {
    if (loaders.length === 0) {
        return 'Loader metadata unavailable';
    }

    return `Loaders: ${loaders.map(titleCase).join(', ')}`;
}

export default function ArtifactSearchResults({ requested, search, providerName, page, onPage, onChoose }: Props) {
    if (!requested) {
        return null;
    }

    if (search.isError) {
        return <QueryError error={search.error} onRetry={() => search.refetch()} />;
    }

    if (search.isLoading) {
        return <p className='minecraft-tools__muted'>Searching {providerName}…</p>;
    }

    const data = search.data;

    return (
        <div className='minecraft-tools__results'>
            {data?.warning && <p className='minecraft-tools__warning'>{data.warning}</p>}
            {data?.items.length === 0 && <p className='minecraft-tools__empty'>No projects matched this search.</p>}
            <div className='minecraft-tools__operations'>
                {data?.items.map((item) => (
                    <article className='minecraft-tools__card' key={`${item.id}:${item.slug}`}>
                        <h4>{item.name}</h4>
                        <p>{item.summary || 'No summary supplied.'}</p>
                        <p className='minecraft-tools__muted'>{loaderLabel(item.loaders)}</p>
                        <button type='button' className='minecraft-tools__button' onClick={() => onChoose(item)}>
                            View versions
                        </button>
                    </article>
                ))}
            </div>
            <Pagination page={page} hasMore={data?.pagination.has_more ?? false} onPage={onPage} />
        </div>
    );
}
