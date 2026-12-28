import { useState, type FormEvent, type ReactNode } from 'react';
import { useQuery } from '@tanstack/react-query';
import { http, httpErrorToHuman } from '@aegisone/sdk/api';
import { minecraftToolsUrl } from '../api';

type Section = 'versions' | 'plugins' | 'mods' | 'players' | 'worlds' | 'modpacks' | 'recycle' | 'drive';
type Values = Record<string, unknown>;
type Envelope<T> = { data: T };

const sections: { id: Section; label: string }[] = [
    { id: 'versions', label: 'Version Manager' },
    { id: 'plugins', label: 'Plugins' },
    { id: 'mods', label: 'Mods' },
    { id: 'players', label: 'Players' },
    { id: 'worlds', label: 'Worlds' },
    { id: 'modpacks', label: 'Modpacks' },
    { id: 'recycle', label: 'Recycle Bin' },
    { id: 'drive', label: 'Drive Backups' },
];

function Field({ name, label, placeholder = '', value, onChange }: { name: string; label: string; placeholder?: string; value?: string; onChange?: (value: string) => void }) {
    return (
        <label>
            {label}
            <input name={name} placeholder={placeholder} value={value} onChange={(event) => onChange?.(event.currentTarget.value)} />
        </label>
    );
}

function JsonField({ name, label, placeholder = '{}' }: { name: string; label: string; placeholder?: string }) {
    return (
        <label>
            {label}
            <textarea name={name} placeholder={placeholder} rows={3} />
        </label>
    );
}

function Select({ name, label, options }: { name: string; label: string; options: [string, string][] }) {
    return (
        <label>
            {label}
            <select name={name} defaultValue={options[0][0]}>
                {options.map(([value, text]) => <option key={value} value={value}>{text}</option>)}
            </select>
        </label>
    );
}

function values(form: HTMLFormElement): Values {
    const data = new FormData(form);
    const result: Values = {};
    data.forEach((value, key) => {
        if (typeof value === 'string' && value !== '') {
            result[key] = value;
        }
    });
    form.querySelectorAll<HTMLInputElement>('input[type="checkbox"][name]').forEach((input) => {
        if (input.name !== '') {
            result[input.name] = input.checked;
        }
    });
    for (const key of ['item', 'options', 'stats', 'advancements']) {
        if (typeof result[key] !== 'string') {
            continue;
        }
        const source = (result[key] as string).trim();
        if (source === '') {
            delete result[key];
            continue;
        }
        try {
            result[key] = JSON.parse(source);
        } catch {
            throw new Error(`${key} must contain valid JSON.`);
        }
    }

    return result;
}

async function load(serverUuid: string, section: Section): Promise<unknown> {
    const get = async <T,>(path: string): Promise<T> => {
        const response = await http.get<Envelope<T>>(minecraftToolsUrl(serverUuid, path));
        return response.data.data;
    };
    switch (section) {
        case 'versions':
            return { types: await get('/versions/types'), tasks: await get('/versions/tasks') };
        case 'plugins':
        case 'mods':
            return { artifacts: await get(`/${section}`), tasks: await get(`/${section}/tasks`) };
        case 'players':
            return { players: await get('/players'), tasks: await get('/players/tasks') };
        case 'worlds':
            return { worlds: await get('/worlds'), tasks: await get('/worlds/tasks') };
        case 'modpacks':
            return get('/modpacks');
        case 'recycle':
            return get('/recycle-bin');
        case 'drive':
            return get('/drive-backups');
    }
}

export default function ManagementPanel({ serverUuid }: { serverUuid: string }) {
    const [section, setSection] = useState<Section>('versions');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [notice, setNotice] = useState<string | null>(null);
    const [confirmation, setConfirmation] = useState('');
    const query = useQuery({
        queryKey: ['minecraft-tools', serverUuid, 'management', section],
        queryFn: () => load(serverUuid, section),
        retry: false,
        refetchInterval: 5000,
        refetchIntervalInBackground: false,
    });

    const call = async (method: 'get' | 'post' | 'delete', path: string, input: Values = {}): Promise<unknown> => {
        const url = minecraftToolsUrl(serverUuid, path);
        const response = method === 'get'
            ? await http.get<Envelope<unknown>>(url, { params: input })
            : method === 'post'
                ? await http.post<Envelope<unknown>>(url, input)
                : await http.delete<Envelope<unknown>>(url, { data: input });
        return response.data.data;
    };

    const run = async (form: HTMLFormElement | null, intent: string) => {
        let input: Values = {};
        setBusy(true);
        setError(null);
        setNotice(null);
        try {
            input = form ? values(form) : {};
            let result: unknown;
            if (section === 'versions') {
                result = intent === 'preview'
                    ? await call('get', '/versions/preview', input)
                    : await call('post', '/versions', input);
            } else if (section === 'plugins' || section === 'mods') {
                result = await call('post', `/${section}/actions`, input);
            } else if (section === 'players') {
                if (intent === 'view') {
                    result = await call('get', `/players/${encodeURIComponent(String(input.player ?? input.target ?? ''))}`);
                } else if (intent === 'online') {
                    result = await call('post', '/players/online/command', input);
                } else {
                    result = await call('post', '/players', input);
                }
            } else if (section === 'worlds') {
                result = await call('post', '/worlds', input);
            } else if (section === 'modpacks') {
                result = await call('post', intent === 'review' ? '/modpacks/review' : '/modpacks', input);
                if (intent === 'review') {
                    const reviewed = result as { confirmation?: string };
                    if (reviewed.confirmation) {
                        setConfirmation(reviewed.confirmation);
                    }
                }
            } else if (section === 'recycle') {
                if (intent === 'trash') {
                    result = await call('post', '/recycle-bin', input);
                } else if (intent === 'download') {
                    result = await call('get', `/recycle-bin/${encodeURIComponent(String(input.id))}/download`);
                    if (typeof result === 'object' && result && 'url' in result && typeof result.url === 'string') {
                        window.location.assign(result.url);
                    }
                } else {
                    result = await call(intent === 'restore' ? 'post' : 'delete', `/recycle-bin/${encodeURIComponent(String(input.id))}${intent === 'restore' ? '/restore' : ''}`, input);
                }
            } else {
                if (intent === 'create') {
                    result = await call('post', '/drive-backups', input);
                } else if (intent === 'download') {
                    window.location.assign(minecraftToolsUrl(serverUuid, `/drive-backups/${encodeURIComponent(String(input.id))}/download`));
                    result = { message: 'Download requested.' };
                } else {
                    result = await call(intent === 'restore' ? 'post' : 'delete', `/drive-backups/${encodeURIComponent(String(input.id))}${intent === 'restore' ? '/restore' : ''}`, input);
                }
            }
            setNotice(typeof result === 'string' ? result : JSON.stringify(result, null, 2));
            await query.refetch();
        } catch (cause) {
            setError(httpErrorToHuman(cause));
        } finally {
            setBusy(false);
        }
    };

    const submit = (event: FormEvent<HTMLFormElement>, intent: string) => {
        event.preventDefault();
        void run(event.currentTarget, intent);
    };
    const button = (_form: HTMLFormElement | null, intent: string, label: string) => (
        <button type='button' className='minecraft-tools__button' disabled={busy} onClick={(event) => void run(event.currentTarget.form, intent)}>{label}</button>
    );

    const form = (intent: string, fields: ReactNode, extra?: ReactNode) => (
        <form className='minecraft-tools__management-form' onSubmit={(event) => submit(event, intent)}>
            <div className='minecraft-tools__management-fields'>{fields}</div>
            <div className='minecraft-tools__actions'>
                <button type='submit' className='minecraft-tools__button' disabled={busy}>{sections.find((item) => item.id === section)?.label} action</button>
                {extra}
            </div>
        </form>
    );

    const content = () => {
        if (section === 'versions') {
            return form('install', <>
                <Select name='action' label='Action' options={[['install', 'Install'], ['wipe', 'Wipe'], ['rollback', 'Rollback']]} />
                <Field name='type' label='Server type' placeholder='paper' />
                <Field name='version' label='Build' placeholder='1.21.4-…' />
                <Field name='minecraft_version' label='Minecraft version' />
                <Field name='path' label='Rollback archive path' />
                <Field name='confirmation' label='WIPE/RESTORE confirmation' />
            </>, <>{button(null, 'preview', 'Preview')}</>);
        }
        if (section === 'plugins' || section === 'mods') {
            return form('lifecycle', <>
                <Select name='action' label='Action' options={[['disable', 'Disable'], ['enable', 'Enable'], ['delete', 'Delete to rollback archive']]} />
                <Field name='file' label='JAR file name' placeholder='example.jar' />
                <Field name='confirmation' label='DELETE confirmation' />
            </>);
        }
        if (section === 'players') {
            return <form className='minecraft-tools__management-form' onSubmit={(event) => submit(event, 'offline')}>
                <div className='minecraft-tools__management-fields'>
                    <Select name='action' label='Action' options={[
                        ['op', 'Operator'], ['deop', 'Deoperator'], ['whitelist', 'Whitelist'], ['unwhitelist', 'Unwhitelist'],
                        ['ban', 'Ban'], ['unban', 'Unban'], ['ban_ip', 'Ban IP (online target)'], ['unban_ip', 'Unban IP (online target)'],
                        ['list', 'Online player list'], ['kick', 'Online kick'], ['message', 'Online message'],
                        ['teleport', 'Online teleport'], ['gamemode', 'Online gamemode'], ['kill', 'Online kill'], ['effects', 'Online effects'],
                        ['give', 'Offline give item'], ['remove', 'Offline remove item'], ['move', 'Offline move item'],
                        ['edit', 'Offline edit item'], ['stats', 'Offline statistics'], ['advancements', 'Offline advancements'],
                        ['wipe', 'Wipe player data (offline)'],
                    ]} />
                    <Field name='player' label='Player / UUID (offline)' />
                    <Field name='target' label='Online target / IP' />
                    <Field name='reason' label='Reason / message' />
                    <Field name='destination' label='Teleport destination' />
                    <Select name='mode' label='Gamemode' options={[['survival', 'Survival'], ['creative', 'Creative'], ['adventure', 'Adventure'], ['spectator', 'Spectator']]} />
                    <Field name='effect' label='Effect' />
                    <Field name='duration' label='Effect duration' placeholder='60' />
                    <Field name='amplifier' label='Effect amplifier' placeholder='0' />
                    <Select name='container' label='Inventory container' options={[['inventory', 'Inventory'], ['ender_chest', 'Ender chest']]} />
                    <Select name='to_container' label='Destination container' options={[['inventory', 'Inventory'], ['ender_chest', 'Ender chest']]} />
                    <Field name='slot' label='Slot' />
                    <Field name='from_slot' label='Source slot (move)' />
                    <Field name='to_slot' label='Destination slot (move)' />
                    <JsonField name='item' label='Item JSON (give)' placeholder='{"id":"minecraft:diamond","count":1}' />
                    <JsonField name='options' label='Item options JSON' />
                    <JsonField name='stats' label='Statistics JSON' placeholder='{"health":20,"hunger":20}' />
                    <JsonField name='advancements' label='Advancements JSON' placeholder='{"minecraft:story/mine_stone":true}' />
                    <Field name='confirmation' label='WIPE UUID confirmation' />
                </div>
                <div className='minecraft-tools__actions'>
                    {button(null, 'online', 'Send online command')}
                    {button(null, 'offline', 'Queue offline action')}
                    {button(null, 'view', 'View offline player')}
                </div>
            </form>;
        }
        if (section === 'worlds') {
            return form('world', <>
                <Select name='action' label='Action' options={[['create', 'Create'], ['set_active', 'Set active'], ['duplicate', 'Duplicate'], ['rename', 'Rename'], ['delete', 'Delete'], ['reset', 'Reset'], ['upload', 'Upload archive'], ['download', 'Export archive']]} />
                <Field name='name' label='New world / archive name' />
                <Field name='path' label='World path' />
                <Field name='new_name' label='Duplicate/rename destination' />
                <Field name='url' label='Archive URL (upload)' />
                <Field name='file_name' label='Archive file name' />
                <Field name='confirmation' label='DELETE/RESET confirmation' />
                <label>Make active on create<input type='checkbox' name='active' /></label>
                <label>Make destination active<input type='checkbox' name='set_active' /></label>
                <label>Overwrite<input type='checkbox' name='overwrite' /></label>
            </>);
        }
        if (section === 'modpacks') {
            return <form className='minecraft-tools__management-form' onSubmit={(event) => submit(event, 'review')}>
                <div className='minecraft-tools__management-fields'>
                    <Field name='url' label='Modpack archive URL' />
                    <Field name='provider' label='Provider (modrinth/curseforge)' />
                    <Field name='project' label='Provider project' />
                    <Field name='version' label='Provider version' />
                    <Field name='file' label='Provider file (optional)' />
                    <Field name='platform' label='Provider platform (optional)' />
                    <Select name='dependency_directory' label='Dependency destination' options={[['mods', 'mods'], ['plugins', 'plugins']]} />
                    <Field name='confirmation' label='Review confirmation hash' placeholder='Review first' value={confirmation} onChange={setConfirmation} />
                    <label>Overwrite<input type='checkbox' name='overwrite' /></label>
                    <Field name='overwrite_confirmation' label='OVERWRITE confirmation' />
                </div>
                <div className='minecraft-tools__actions'>
                    {button(null, 'review', 'Review archive')}
                    {button(null, 'install', 'Install reviewed archive')}
                </div>
                {confirmation && <p className='minecraft-tools__path'>Review hash: {confirmation}</p>}
            </form>;
        }
        if (section === 'recycle') {
            return <form className='minecraft-tools__management-form' onSubmit={(event) => submit(event, 'trash')}>
                <div className='minecraft-tools__management-fields'>
                    <Field name='path' label='Server file/folder to recycle' />
                    <Field name='id' label='Recycle-bin item ID' />
                    <Field name='confirmation' label='DELETE <id> confirmation' />
                </div>
                <div className='minecraft-tools__actions'>
                    {button(null, 'trash', 'Move to Recycle Bin')}
                    {button(null, 'restore', 'Restore')}
                    {button(null, 'download', 'Download file')}
                    {button(null, 'delete', 'Permanently delete')}
                </div>
            </form>;
        }
        return <form className='minecraft-tools__management-form' onSubmit={(event) => submit(event, 'create')}>
            <div className='minecraft-tools__management-fields'>
                <Field name='name' label='Backup name' />
                <Field name='id' label='Backup ID or UUID' />
                <Field name='confirmation' label='RESTORE/DELETE confirmation' />
            </div>
            <div className='minecraft-tools__actions'>
                {button(null, 'create', 'Create Drive backup')}
                {button(null, 'download', 'Download')}
                {button(null, 'restore', 'Restore')}
                {button(null, 'delete', 'Delete')}
            </div>
        </form>;
    };

    return (
        <TitledManagement title='Server management'>
            <div className='minecraft-tools__actions' role='tablist' aria-label='Minecraft management phases'>
                {sections.map((item) => <button key={item.id} type='button' className='minecraft-tools__button' aria-pressed={section === item.id} onClick={() => { setSection(item.id); setError(null); setNotice(null); }}>{item.label}</button>)}
            </div>
            <p className='minecraft-tools__muted'>Server permissions and confirmed offline state are enforced by the API. Destructive actions require explicit confirmation.</p>
            {error && <p className='minecraft-tools__error' role='alert'>{error}</p>}
            {notice && <pre className='minecraft-tools__output'>{notice}</pre>}
            {content()}
            {section === 'worlds' && <WorldDownloads data={query.data} />}
            <div className='minecraft-tools__actions'>
                <button type='button' className='minecraft-tools__button' onClick={() => void query.refetch()}>Refresh</button>
                {query.isLoading && <span className='minecraft-tools__muted'>Loading…</span>}
            </div>
            {query.isError && <p className='minecraft-tools__error'>{httpErrorToHuman(query.error)}</p>}
            <details><summary className='minecraft-tools__muted'>Current response and queued tasks</summary><pre className='minecraft-tools__output'>{JSON.stringify(query.data ?? null, null, 2)}</pre></details>
        </TitledManagement>
    );
}

function WorldDownloads({ data }: { data: unknown }) {
    const tasks = data && typeof data === 'object' ? (data as { tasks?: unknown }).tasks : null;
    if (!Array.isArray(tasks)) {
        return null;
    }
    const exports = tasks.filter((task): task is { id: string; download_url: string } => {
        if (!task || typeof task !== 'object') {
            return false;
        }
        const candidate = task as { id?: unknown; status?: unknown; download_url?: unknown };

        return candidate.status === 'completed' && typeof candidate.id === 'string'
            && typeof candidate.download_url === 'string' && candidate.download_url !== '';
    });
    if (exports.length === 0) {
        return null;
    }

    return (
        <div className='minecraft-tools__card'>
            <h4>Completed world exports</h4>
            {exports.map((task) => <p key={task.id}><a href={task.download_url} target='_blank' rel='noopener noreferrer'>Download world export {task.id}</a></p>)}
        </div>
    );
}

function TitledManagement({ title, children }: { title: string; children: ReactNode }) {
    return <section className='minecraft-tools__card'><h3>{title}</h3>{children}</section>;
}
