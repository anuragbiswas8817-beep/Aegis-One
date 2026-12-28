import type { FormEvent } from 'react';
import type { ProviderInfo } from '../types';

interface Props {
    providerId: string;
    providers: ProviderInfo[];
    query: string;
    onProviderChange: (provider: string) => void;
    onQueryChange: (query: string) => void;
    onSubmit: (event: FormEvent) => void;
}

export default function ArtifactBrowserForm({
    providerId,
    providers,
    query,
    onProviderChange,
    onQueryChange,
    onSubmit,
}: Props) {
    const provider = providers.find((item) => item.id === providerId);

    return (
        <form className='minecraft-tools__form' onSubmit={onSubmit}>
            <label>
                <span>Provider</span>
                <select value={providerId} onChange={(event) => onProviderChange(event.target.value)}>
                    {providers.length === 0 && <option value='modrinth'>Modrinth</option>}
                    {providers.map((item) => (
                        <option key={item.id} value={item.id}>
                            {item.name}
                            {item.configured ? '' : ' (setup required)'}
                        </option>
                    ))}
                </select>
            </label>
            <label>
                <span>Search</span>
                <input
                    value={query}
                    onChange={(event) => onQueryChange(event.target.value)}
                    placeholder='Project name or slug'
                    maxLength={200}
                />
            </label>
            <button type='submit' className='minecraft-tools__button' disabled={provider?.configured === false}>
                Search
            </button>
        </form>
    );
}
