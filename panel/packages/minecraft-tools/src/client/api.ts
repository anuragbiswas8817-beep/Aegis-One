import { http } from '@aegisone/sdk/api';
import type {
    ApiEnvelope,
    MinecraftContext,
    MinecraftOperation,
    ProviderInfo,
    ProviderSearchResult,
    ProviderVersionsResult,
} from './types';

export function minecraftToolsUrl(serverUuid: string, path = ''): string {
    return `/api/client/servers/${encodeURIComponent(serverUuid)}/extensions/minecraft-tools${path}`;
}

export async function getContext(serverUuid: string): Promise<MinecraftContext> {
    const response = await http.get<ApiEnvelope<MinecraftContext>>(minecraftToolsUrl(serverUuid, '/context'));

    return response.data.data;
}

export async function getProviders(serverUuid: string): Promise<ProviderInfo[]> {
    const response = await http.get<ApiEnvelope<ProviderInfo[]>>(minecraftToolsUrl(serverUuid, '/providers'));

    return response.data.data;
}

export async function getOperations(serverUuid: string): Promise<MinecraftOperation[]> {
    const response = await http.get<ApiEnvelope<MinecraftOperation[]>>(minecraftToolsUrl(serverUuid, '/operations'));

    return response.data.data;
}

export async function cancelOperation(serverUuid: string, id: string): Promise<MinecraftOperation> {
    const response = await http.delete<ApiEnvelope<MinecraftOperation>>(
        minecraftToolsUrl(serverUuid, `/operations/${id}`)
    );

    return response.data.data;
}

export interface ProviderFilters {
    query?: string;
    gameVersion?: string | null;
    loader?: string | null;
    platform?: string | null;
    page?: number;
}

function filterQuery(filters: ProviderFilters): string {
    const params = new URLSearchParams();

    if (filters.query) {
        params.set('query', filters.query);
    }

    if (filters.gameVersion) {
        params.set('game_version', filters.gameVersion);
    }

    if (filters.loader) {
        params.set('loader', filters.loader);
    }

    if (filters.platform) {
        params.set('platform', filters.platform);
    }

    if (filters.page && filters.page > 1) {
        params.set('page', String(filters.page));
    }

    const query = params.toString();

    return query ? `?${query}` : '';
}

export async function searchProvider(
    serverUuid: string,
    provider: string,
    filters: ProviderFilters
): Promise<ProviderSearchResult> {
    const path = `/providers/${encodeURIComponent(provider)}/search${filterQuery(filters)}`;
    const response = await http.get<ApiEnvelope<ProviderSearchResult>>(minecraftToolsUrl(serverUuid, path));

    return response.data.data;
}

export async function getVersions(
    serverUuid: string,
    provider: string,
    project: string,
    filters: ProviderFilters
): Promise<ProviderVersionsResult> {
    const path = `/providers/${encodeURIComponent(provider)}/projects/${encodeURIComponent(project)}/versions${filterQuery(filters)}`;
    const response = await http.get<ApiEnvelope<ProviderVersionsResult>>(minecraftToolsUrl(serverUuid, path));

    return response.data.data;
}

export interface StartOperationInput {
    provider: string;
    project: string;
    version: string;
    file?: string;
    platform?: string;
    directory: '/plugins' | '/mods';
}

export async function startOperation(serverUuid: string, input: StartOperationInput): Promise<MinecraftOperation> {
    const response = await http.post<ApiEnvelope<MinecraftOperation>>(
        minecraftToolsUrl(serverUuid, '/operations/downloads'),
        input
    );

    return response.data.data;
}
