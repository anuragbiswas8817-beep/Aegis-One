import type { ResellerAttributes, ResellerUsage } from './types';

export function usagePercent(used: number, limit: number): number | null {
    if (limit <= 0) {
        return null;
    }

    return Math.max(0, Math.min(100, (used / limit) * 100));
}

export function formatNumber(value: number): string {
    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(value);
}

export function formatUsageValue(key: string, value: number): string {
    if (key === 'memory' || key === 'disk') {
        return `${formatNumber(value)} MiB`;
    }
    if (key === 'cpu') {
        return `${formatNumber(value)} %`;
    }

    return formatNumber(value);
}

export function usageTone(percent: number | null): 'neutral' | 'accent' | 'warning' | 'danger' {
    if (percent === null) {
        return 'neutral';
    }
    if (percent >= 90) {
        return 'danger';
    }
    if (percent >= 75) {
        return 'warning';
    }

    return 'accent';
}

export function parseList(value: string): string[] {
    return value
        .split(',')
        .map((item) => item.trim())
        .filter((item) => item !== '');
}

export function parseNodeList(value: string): number[] {
    return parseList(value).map((item) => Number(item));
}

export function formValues(attributes: ResellerAttributes): Record<string, string | boolean> {
    return {
        name: attributes.name,
        memory_limit: String(attributes.limits.memory),
        disk_limit: String(attributes.limits.disk),
        cpu_limit: String(attributes.limits.cpu),
        server_limit: String(attributes.limits.servers),
        database_limit: String(attributes.limits.databases),
        backup_limit: String(attributes.limits.backups),
        allocation_limit: String(attributes.limits.allocations),
        allowed_node_ids: attributes.allowed_node_ids.join(', '),
        allowed_egg_tags: attributes.allowed_egg_tags.join(', '),
        allow_console: attributes.access.console,
        allow_files: attributes.access.files,
        allow_sftp: attributes.access.sftp,
    };
}

export function emptyUsage(): ResellerUsage {
    return { servers: 0, memory: 0, disk: 0, cpu: 0, databases: 0, backups: 0, allocations: 0 };
}
