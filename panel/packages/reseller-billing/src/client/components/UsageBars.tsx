import { ProgressBar } from '@aegisone/sdk';
import { formatNumber, formatUsageValue, usagePercent, usageTone } from '../format';
import type { ResellerLimits, ResellerUsage } from '../types';

const rows: { key: keyof ResellerUsage; label: string; limitKey: keyof ResellerLimits }[] = [
    { key: 'servers', label: 'Servers', limitKey: 'servers' },
    { key: 'memory', label: 'Memory', limitKey: 'memory' },
    { key: 'disk', label: 'Disk', limitKey: 'disk' },
    { key: 'cpu', label: 'CPU', limitKey: 'cpu' },
    { key: 'databases', label: 'Databases', limitKey: 'databases' },
    { key: 'backups', label: 'Backups', limitKey: 'backups' },
    { key: 'allocations', label: 'Allocations', limitKey: 'allocations' },
];

export default function UsageBars({ usage, limits }: { usage: ResellerUsage; limits: ResellerLimits }) {
    return (
        <div className='rb-usage' aria-label='Reseller pool usage'>
            {rows.map(({ key, label, limitKey }) => {
                const used = usage[key];
                const limit = limits[limitKey];
                const percent = usagePercent(used, limit);
                const unlimited = limit === 0;
                const tone = usageTone(percent);

                return (
                    <div className='rb-usage__row' key={key}>
                        <div className='rb-usage__label'>
                            <span>{label}</span>
                            <span>
                                {formatUsageValue(key, used)} / {unlimited ? 'Unlimited' : formatUsageValue(key, limit)}
                            </span>
                        </div>
                        <ProgressBar value={percent} tone={tone} label={`${label} usage: ${formatNumber(used)}`} />
                        {!unlimited && used > limit ? <span className='rb-usage__over'>Over pool quota</span> : null}
                    </div>
                );
            })}
        </div>
    );
}
