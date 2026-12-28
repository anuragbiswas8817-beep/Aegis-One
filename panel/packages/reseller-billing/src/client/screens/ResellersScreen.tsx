import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Alert, Button, Card, PageHeading, Spinner, usePanelNavigate } from '@aegisone/sdk';
import { httpErrorToHuman } from '@aegisone/sdk/api';
import { deleteReseller, listResellers, suspendReseller, unsuspendReseller } from '../api';
import UsageBars from '../components/UsageBars';
import type { ResellerAttributes } from '../types';

export default function ResellersScreen() {
    const [page, setPage] = useState(1);
    const navigate = usePanelNavigate();
    const queryClient = useQueryClient();
    const query = useQuery({
        queryKey: ['reseller-billing', 'resellers', page],
        queryFn: () => listResellers({ page, per_page: 20 }),
        retry: false,
    });
    const refresh = () => queryClient.invalidateQueries({ queryKey: ['reseller-billing', 'resellers'] });
    const toggle = useMutation({
        mutationFn: (reseller: ResellerAttributes) =>
            reseller.status === 'active' ? suspendReseller(reseller.id) : unsuspendReseller(reseller.id),
        onSuccess: refresh,
    });
    const remove = useMutation({
        mutationFn: (reseller: ResellerAttributes) => deleteReseller(reseller.id),
        onSuccess: refresh,
    });
    const error = query.error ?? toggle.error ?? remove.error;
    const pagination = query.data?.meta?.pagination;

    const openCreate = () => void navigate({ extension: 'reseller-billing', screen: 'resellers-create' });
    const openEdit = (id: number) =>
        void navigate({ extension: 'reseller-billing', screen: 'resellers-edit', params: { resellerId: String(id) } });

    return (
        <div className='rb-page'>
            <PageHeading
                title='Resellers'
                description='Manage reseller accounts, deployment pools, and suspension from the panel.'
                actions={<Button onClick={openCreate}>Create reseller</Button>}
            />

            {error ? <Alert type='danger' title='Reseller request failed'>{httpErrorToHuman(error)}</Alert> : null}
            {query.isLoading ? <Spinner centered /> : null}
            {query.isError && !query.data ? (
                <Button isSecondary onClick={() => void query.refetch()}>Try again</Button>
            ) : null}
            {query.data?.data.length === 0 ? (
                <Card title='No resellers yet'>Create a reseller to start assigning a pool and clients.</Card>
            ) : null}

            <div className='rb-reseller-list'>
                {query.data?.data.map((item) => {
                    const reseller = item.attributes;
                    const busy = toggle.isPending || remove.isPending;
                    return (
                        <Card
                            key={reseller.id}
                            title={
                                <span className='rb-reseller-title'>
                                    {reseller.name}
                                    <span className={`rb-status rb-status--${reseller.status}`}>{reseller.status}</span>
                                </span>
                            }
                            actions={<Button size='small' isSecondary onClick={() => openEdit(reseller.id)}>Edit</Button>}
                        >
                            <div className='rb-reseller-meta'>
                                {reseller.user ? <span>@{reseller.user.username} · {reseller.user.email}</span> : null}
                                <span>{reseller.clients_count} clients · {reseller.servers_count} servers</span>
                            </div>
                            {reseller.suspension_reason ? <p className='rb-reason'>Suspension reason: {reseller.suspension_reason}</p> : null}
                            <UsageBars usage={reseller.usage} limits={reseller.limits} />
                            <div className='rb-actions'>
                                <Button
                                    size='small'
                                    isSecondary
                                    disabled={busy}
                                    onClick={() => toggle.mutate(reseller)}
                                >
                                    {reseller.status === 'active' ? 'Suspend' : 'Unsuspend'}
                                </Button>
                                <Button
                                    size='small'
                                    color='red'
                                    isSecondary
                                    disabled={busy}
                                    onClick={() => {
                                        if (window.confirm(`Delete ${reseller.name}? Clients and servers must already be moved or removed.`)) {
                                            remove.mutate(reseller);
                                        }
                                    }}
                                >
                                    Delete
                                </Button>
                            </div>
                        </Card>
                    );
                })}
            </div>

            {pagination && pagination.total_pages > 1 ? (
                <div className='rb-pagination'>
                    <Button size='small' isSecondary disabled={page <= 1} onClick={() => setPage((value) => value - 1)}>Previous</Button>
                    <span>Page {pagination.current_page} of {pagination.total_pages}</span>
                    <Button size='small' isSecondary disabled={page >= pagination.total_pages} onClick={() => setPage((value) => value + 1)}>Next</Button>
                </div>
            ) : null}
        </div>
    );
}
