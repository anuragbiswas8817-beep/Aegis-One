import { http } from '@aegisone/sdk/api';
import type { ResellerInput, ResellerItem, ResellerList } from './types';

export const resellerBillingRoot = '/api/admin/extensions/reseller-billing';

export function resellerBillingUrl(path = ''): string {
    return `${resellerBillingRoot}${path}`;
}

export interface ResellerListParams {
    page?: number;
    per_page?: number;
    filter?: string;
    status?: 'active' | 'suspended';
    sort?: string;
}

export async function listResellers(params: ResellerListParams = {}): Promise<ResellerList> {
    const response = await http.get<ResellerList>(resellerBillingUrl('/resellers'), { params });

    return response.data;
}

export async function getReseller(id: number | string): Promise<ResellerItem> {
    const response = await http.get<ResellerItem>(resellerBillingUrl(`/resellers/${encodeURIComponent(id)}`));

    return response.data;
}

export async function createReseller(input: ResellerInput): Promise<ResellerItem> {
    const response = await http.post<ResellerItem>(resellerBillingUrl('/resellers'), input);

    return response.data;
}

export async function updateReseller(id: number | string, input: ResellerInput): Promise<ResellerItem> {
    const response = await http.put<ResellerItem>(resellerBillingUrl(`/resellers/${encodeURIComponent(id)}`), input);

    return response.data;
}

export async function suspendReseller(id: number | string, reason?: string): Promise<ResellerItem> {
    const response = await http.post<ResellerItem>(resellerBillingUrl(`/resellers/${encodeURIComponent(id)}/suspend`), {
        reason: reason || null,
    });

    return response.data;
}

export async function unsuspendReseller(id: number | string): Promise<ResellerItem> {
    const response = await http.post<ResellerItem>(resellerBillingUrl(`/resellers/${encodeURIComponent(id)}/unsuspend`), {});

    return response.data;
}

export async function deleteReseller(id: number | string): Promise<void> {
    await http.delete(resellerBillingUrl(`/resellers/${encodeURIComponent(id)}`));
}
