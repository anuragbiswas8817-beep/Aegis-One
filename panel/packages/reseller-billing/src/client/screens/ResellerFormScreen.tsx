import { useEffect, useState, type FormEvent, type ReactNode } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Alert, Button, Card, PageHeading, Spinner, usePanelNavigate, type ScreenComponentProps } from '@aegisone/sdk';
import { httpErrorToHuman } from '@aegisone/sdk/api';
import { createReseller, getReseller, updateReseller } from '../api';
import { formValues, parseList, parseNodeList } from '../format';
import UsageBars from '../components/UsageBars';
import type { ResellerInput } from '../types';

type FormState = Record<string, string | boolean>;

const emptyForm: FormState = {
    user_id: '',
    email: '',
    username: '',
    name_first: '',
    name_last: '',
    password: '',
    name: '',
    memory_limit: '0',
    disk_limit: '0',
    cpu_limit: '0',
    server_limit: '0',
    database_limit: '0',
    backup_limit: '0',
    allocation_limit: '0',
    allowed_node_ids: '',
    allowed_egg_tags: '',
    allow_console: false,
    allow_files: false,
    allow_sftp: false,
};

function Field({ label, name, value, onChange, type = 'text', required = false, min }: {
    label: string;
    name: string;
    value: string;
    onChange: (value: string) => void;
    type?: string;
    required?: boolean;
    min?: number;
}) {
    return (
        <label className='rb-field'>
            <span>{label}</span>
            <input
                name={name}
                type={type}
                value={value}
                required={required}
                min={min}
                onChange={(event) => onChange(event.currentTarget.value)}
            />
        </label>
    );
}

function Check({ label, name, value, onChange }: { label: string; name: string; value: boolean; onChange: (value: boolean) => void }) {
    return (
        <label className='rb-check'>
            <input type='checkbox' name={name} checked={value} onChange={(event) => onChange(event.currentTarget.checked)} />
            <span>{label}</span>
        </label>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return <Card title={title}><div className='rb-form-grid'>{children}</div></Card>;
}

export default function ResellerFormScreen({ data }: ScreenComponentProps) {
    const id = data.params.resellerId;
    const editing = Boolean(id);
    const [form, setForm] = useState<FormState>(emptyForm);
    const navigate = usePanelNavigate();
    const queryClient = useQueryClient();
    const query = useQuery({
        queryKey: ['reseller-billing', 'reseller', id],
        queryFn: () => getReseller(id!),
        enabled: editing,
        retry: false,
    });

    useEffect(() => {
        if (query.data) {
            setForm({ ...emptyForm, ...formValues(query.data.attributes) });
        }
    }, [query.data]);

    const mutation = useMutation({
        mutationFn: (input: ResellerInput) => editing ? updateReseller(id!, input) : createReseller(input),
        onSuccess: async () => {
            await queryClient.invalidateQueries({ queryKey: ['reseller-billing', 'resellers'] });
            await navigate({ extension: 'reseller-billing', screen: 'resellers' });
        },
    });
    const set = (name: string, value: string | boolean) => setForm((current) => ({ ...current, [name]: value }));
    const error = query.error ?? mutation.error;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const pool = {
            name: String(form.name),
            memory_limit: Number(form.memory_limit),
            disk_limit: Number(form.disk_limit),
            cpu_limit: Number(form.cpu_limit),
            server_limit: Number(form.server_limit),
            database_limit: Number(form.database_limit),
            backup_limit: Number(form.backup_limit),
            allocation_limit: Number(form.allocation_limit),
            allowed_node_ids: parseNodeList(String(form.allowed_node_ids)),
            allowed_egg_tags: parseList(String(form.allowed_egg_tags)),
            allow_console: Boolean(form.allow_console),
            allow_files: Boolean(form.allow_files),
            allow_sftp: Boolean(form.allow_sftp),
        };
        if (editing) {
            mutation.mutate(pool);
            return;
        }
        const input: ResellerInput = { ...pool };
        if (String(form.user_id).trim() !== '') {
            input.user_id = Number(form.user_id);
        }
        if (!input.user_id) {
            input.email = String(form.email);
            input.username = String(form.username);
            input.name_first = String(form.name_first);
            input.name_last = String(form.name_last);
            if (String(form.password) !== '') {
                input.password = String(form.password);
            }
        }
        mutation.mutate(input);
    };

    const close = () => void navigate({ extension: 'reseller-billing', screen: 'resellers' });

    return (
        <div className='rb-page'>
            <PageHeading title={editing ? 'Edit reseller' : 'Create reseller'} description='Pool quotas use 0 for unlimited. Per-server feature limits are handled separately.' />
            {error ? <Alert type='danger' title='Unable to save reseller'>{httpErrorToHuman(error)}</Alert> : null}
            {editing && query.isLoading ? <Spinner centered /> : null}
            {editing && query.isError && !query.data ? <Alert type='danger'>The reseller could not be loaded.</Alert> : null}
            {!editing || query.data ? (
                <form className='rb-form' onSubmit={submit}>
                    <Section title='Account'>
                        {editing && query.data?.attributes.user ? (
                            <p className='rb-form__wide'>Linked account: @{query.data.attributes.user.username} ({query.data.attributes.user.email})</p>
                        ) : null}
                        {!editing ? (
                            <Field label='Existing user ID (optional)' name='user_id' value={String(form.user_id)} onChange={(value) => set('user_id', value)} />
                        ) : null}
                        {!editing && String(form.user_id).trim() === '' ? (
                            <>
                                <Field label='Email' name='email' type='email' required value={String(form.email)} onChange={(value) => set('email', value)} />
                                <Field label='Username' name='username' required value={String(form.username)} onChange={(value) => set('username', value)} />
                                <Field label='First name' name='name_first' required value={String(form.name_first)} onChange={(value) => set('name_first', value)} />
                                <Field label='Last name' name='name_last' required value={String(form.name_last)} onChange={(value) => set('name_last', value)} />
                                <Field label='Password (optional)' name='password' type='password' value={String(form.password)} onChange={(value) => set('password', value)} />
                            </>
                        ) : null}
                        <Field label='Display name' name='name' required value={String(form.name)} onChange={(value) => set('name', value)} />
                    </Section>

                    <Section title='Pool limits'>
                        {(['memory_limit', 'disk_limit', 'cpu_limit', 'server_limit', 'database_limit', 'backup_limit', 'allocation_limit'] as const).map((name) => (
                            <Field key={name} label={name.replaceAll('_', ' ')} name={name} type='number' min={0} required value={String(form[name])} onChange={(value) => set(name, value)} />
                        ))}
                    </Section>

                    <Section title='Deployment and access'>
                        <Field label='Allowed node IDs (comma separated; blank = all)' name='allowed_node_ids' value={String(form.allowed_node_ids)} onChange={(value) => set('allowed_node_ids', value)} />
                        <Field label='Allowed egg tags (comma separated; blank = all)' name='allowed_egg_tags' value={String(form.allowed_egg_tags)} onChange={(value) => set('allowed_egg_tags', value)} />
                        <Check label='Allow client console access (future portal phase)' name='allow_console' value={Boolean(form.allow_console)} onChange={(value) => set('allow_console', value)} />
                        <Check label='Allow client file access (future portal phase)' name='allow_files' value={Boolean(form.allow_files)} onChange={(value) => set('allow_files', value)} />
                        <Check label='Allow client SFTP access (future portal phase)' name='allow_sftp' value={Boolean(form.allow_sftp)} onChange={(value) => set('allow_sftp', value)} />
                    </Section>

                    {editing && query.data ? <Card title='Current usage'><UsageBars usage={query.data.attributes.usage} limits={query.data.attributes.limits} /></Card> : null}
                    <div className='rb-actions'>
                        <Button type='submit' isLoading={mutation.isPending}>{editing ? 'Save changes' : 'Create reseller'}</Button>
                        <Button type='button' isSecondary onClick={close}>Cancel</Button>
                    </div>
                </form>
            ) : null}
        </div>
    );
}
