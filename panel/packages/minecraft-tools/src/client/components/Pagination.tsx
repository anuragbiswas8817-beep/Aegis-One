interface Props {
    page: number;
    hasMore: boolean;
    onPage: (page: number) => void;
}

export default function Pagination({ page, hasMore, onPage }: Props) {
    return (
        <div className='minecraft-tools__actions'>
            <button
                type='button'
                className='minecraft-tools__button'
                disabled={page <= 1}
                onClick={() => onPage(page - 1)}
            >
                Previous
            </button>
            <span className='minecraft-tools__muted'>Page {page}</span>
            <button
                type='button'
                className='minecraft-tools__button'
                disabled={!hasMore}
                onClick={() => onPage(page + 1)}
            >
                Next
            </button>
        </div>
    );
}
