import { useState } from 'react';
import StatusBadge from './StatusBadge';
import { formatBytes, formatDate, titleCase } from '../format';
import type { MinecraftOperation } from '../types';

interface Props {
    operation: MinecraftOperation;
    canCancel: boolean;
    cancelling: boolean;
    onCancel: (operation: MinecraftOperation) => void;
}

export default function OperationCard({ operation, canCancel, cancelling, onCancel }: Props) {
    const [expanded, setExpanded] = useState(false);
    const active = operation.status === 'pending' || operation.status === 'starting' || operation.status === 'running';
    const progress = Math.max(0, Math.min(100, operation.progress));
    let statusDetail = `${progress.toFixed(0)}% · `;

    if (operation.status === 'pending') {
        statusDetail = 'Queued — waiting for a download slot. ';
    } else if (operation.status === 'starting') {
        statusDetail = 'Starting the Wings pull. ';
    }

    return (
        <article className='minecraft-tools__card minecraft-tools__operation'>
            <div className='minecraft-tools__operation-header'>
                <div>
                    <h3>{operation.project_name}</h3>
                    <p className='minecraft-tools__muted'>
                        {titleCase(operation.provider)} · {operation.version_name}
                    </p>
                </div>
                <StatusBadge status={operation.status} />
            </div>
            <p>{operation.file_name}</p>
            <div
                className='minecraft-tools__progress'
                role='progressbar'
                aria-valuemin={0}
                aria-valuemax={100}
                aria-valuenow={progress}
            >
                <span style={{ width: `${progress}%` }} />
            </div>
            <p className='minecraft-tools__muted'>
                {statusDetail}
                {formatBytes(operation.expected_size)} · Destination {operation.directory}
            </p>
            <p className='minecraft-tools__muted'>
                Compatibility:{' '}
                {operation.compatibility === 'compatible' ? 'checked against detected context' : 'not fully verifiable'}{' '}
                · {operation.verification === 'size_verified' ? 'size verified' : 'not verified'}
            </p>
            {operation.error && <p className='minecraft-tools__error'>{operation.error}</p>}
            <div className='minecraft-tools__actions'>
                <button
                    type='button'
                    className='minecraft-tools__button'
                    onClick={() => setExpanded((value) => !value)}
                >
                    {expanded ? 'Hide details' : 'Details'}
                </button>
                {active && canCancel && (
                    <button
                        type='button'
                        className='minecraft-tools__button'
                        disabled={cancelling}
                        onClick={() => onCancel(operation)}
                    >
                        {cancelling ? 'Cancelling…' : 'Cancel download'}
                    </button>
                )}
            </div>
            {expanded && (
                <dl className='minecraft-tools__card'>
                    <dt>Staging path</dt>
                    <dd className='minecraft-tools__path'>
                        {operation.staging_path}/{operation.file_name}
                    </dd>
                    <dt>Created</dt>
                    <dd>{formatDate(operation.created_at)}</dd>
                    <dt>Updated</dt>
                    <dd>{formatDate(operation.updated_at)}</dd>
                    {operation.hash && (
                        <>
                            <dt>Provider checksum</dt>
                            <dd className='minecraft-tools__path'>
                                {operation.hash.algorithm}: {operation.hash.value}
                            </dd>
                            <dd className='minecraft-tools__muted'>
                                Recorded from provider metadata; not independently verified in this phase.
                            </dd>
                        </>
                    )}
                </dl>
            )}
        </article>
    );
}
