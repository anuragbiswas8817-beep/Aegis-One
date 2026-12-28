import { useEffect, useState } from 'react';

/** A URL for previewing a picked file, revoked once the file changes or the component unmounts. */
export function useObjectUrl(file: File | null): string | null {
    const [url, setUrl] = useState<string | null>(null);

    useEffect(() => {
        if (!file) {
            // The effect owns the external object-URL lifecycle and clears stale state.
            // oxlint-disable-next-line react/set-state-in-effect
            setUrl(null);

            return;
        }

        const created = URL.createObjectURL(file);

        setUrl(created);

        return () => URL.revokeObjectURL(created);
    }, [file]);

    return url;
}
