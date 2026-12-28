import { httpErrorToHuman } from '@aegisone/sdk/api';

export default function QueryError({ error, onRetry }: { error: unknown; onRetry: () => void }) {
    return (
        <div className='minecraft-tools__card' role='alert'>
            <p className='minecraft-tools__error'>{httpErrorToHuman(error)}</p>
            <button type='button' className='minecraft-tools__button' onClick={onRetry}>
                Retry
            </button>
        </div>
    );
}
