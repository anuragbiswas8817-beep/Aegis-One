export interface MinecraftContext {
    detected: boolean;
    edition: 'java' | 'bedrock' | 'unknown';
    software: string;
    minecraft_version: string | null;
    software_version: string | null;
    loader: string | null;
    build_type: string | null;
}

export interface ProviderInfo {
    id: string;
    name: string;
    description: string;
    configured: boolean;
    capabilities: string[];
}

export interface ProviderProject {
    id: string;
    slug: string;
    name: string;
    summary: string;
    url: string;
    loaders: string[];
    game_versions: string[];
}

export interface ProviderFile {
    id: string;
    name: string;
    size: number | null;
    hashes: { algorithm: string; value: string }[];
    primary: boolean;
    platform: string | null;
}

export interface ProviderVersion {
    id: string;
    name: string;
    channel: string;
    published_at: string | null;
    game_versions: string[];
    loaders: string[];
    platform: string | null;
    files: ProviderFile[];
}

export interface Pagination {
    page: number;
    per_page: number;
    count: number;
    total?: number | null;
    has_more: boolean;
}

export interface ProviderSearchResult {
    items: ProviderProject[];
    pagination: Pagination;
    warning?: string;
}

export interface ProviderVersionsResult {
    project: ProviderProject;
    items: ProviderVersion[];
    pagination: Pagination;
    warning?: string;
}

export type OperationStatus = 'pending' | 'starting' | 'running' | 'completed' | 'failed' | 'cancelled';

export interface MinecraftOperation {
    id: string;
    provider: string;
    project_id: string;
    project_slug: string;
    project_name: string;
    version_id: string;
    version_name: string;
    file_name: string;
    directory: string;
    staging_path: string;
    status: OperationStatus;
    compatibility: 'compatible' | 'unverified';
    progress: number;
    expected_size: number | null;
    hash: { algorithm: string; value: string } | null;
    verification: 'size_verified' | 'not_verified';
    error: string | null;
    created_at: string | null;
    updated_at: string | null;
    completed_at: string | null;
}

export interface ApiEnvelope<T> {
    data: T;
}
