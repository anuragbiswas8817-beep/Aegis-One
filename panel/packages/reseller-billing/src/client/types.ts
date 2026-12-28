export interface Pagination {
    total: number;
    count: number;
    per_page: number;
    current_page: number;
    total_pages: number;
}

export interface ResellerUsage {
    servers: number;
    memory: number;
    disk: number;
    cpu: number;
    databases: number;
    backups: number;
    allocations: number;
}

export interface ResellerLimits {
    memory: number;
    disk: number;
    cpu: number;
    servers: number;
    databases: number;
    backups: number;
    allocations: number;
}

export interface ResellerAttributes {
    id: number;
    user_id: number;
    name: string;
    status: 'active' | 'suspended';
    suspended_at: string | null;
    suspension_reason: string | null;
    user: {
        id: number;
        username: string;
        email: string;
        first_name: string;
        last_name: string;
    } | null;
    limits: ResellerLimits;
    allowed_node_ids: number[];
    allowed_egg_tags: string[];
    access: {
        console: boolean;
        files: boolean;
        sftp: boolean;
    };
    usage: ResellerUsage;
    clients_count: number;
    servers_count: number;
    created_at: string;
    updated_at: string;
}

export interface ResellerItem {
    object: 'reseller';
    attributes: ResellerAttributes;
    meta?: Record<string, unknown>;
}

export interface ResellerList {
    object: 'list';
    data: ResellerItem[];
    meta?: {
        pagination?: Pagination;
        [key: string]: unknown;
    };
}

export interface ResellerInput {
    user_id?: number | null;
    email?: string;
    username?: string;
    name_first?: string;
    name_last?: string;
    password?: string;
    name?: string;
    memory_limit?: number;
    disk_limit?: number;
    cpu_limit?: number;
    server_limit?: number;
    database_limit?: number;
    backup_limit?: number;
    allocation_limit?: number;
    allowed_node_ids?: number[] | null;
    allowed_egg_tags?: string[] | null;
    allow_console?: boolean;
    allow_files?: boolean;
    allow_sftp?: boolean;
}
