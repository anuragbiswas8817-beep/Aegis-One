import { useCallback, useEffect, useMemo, useRef } from 'react';

export type DebouncedCallback<TArgs extends unknown[]> = ((...args: TArgs) => void) & {
    cancel: () => void;
    flush: () => void;
};

/** A pending call still runs when the component unmounts. */
export const useDebouncedCallback = <TArgs extends unknown[]>(
    callback: (...args: TArgs) => void,
    delay: number
): DebouncedCallback<TArgs> => {
    const callbackRef = useRef(callback);
    const timeoutRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const pendingRef = useRef<TArgs | null>(null);

    useEffect(() => {
        callbackRef.current = callback;
    }, [callback]);

    const cancel = useCallback(() => {
        if (timeoutRef.current) {
            clearTimeout(timeoutRef.current);
            timeoutRef.current = null;
        }

        pendingRef.current = null;
    }, []);

    const flush = useCallback(() => {
        const args = pendingRef.current;

        cancel();
        if (args) {
            callbackRef.current(...args);
        }
    }, [cancel]);

    const call = useCallback(
        (...args: TArgs) => {
            cancel();
            pendingRef.current = args;
            timeoutRef.current = setTimeout(flush, delay);
        },
        [cancel, delay, flush]
    );

    // These functions only read refs when invoked as event/timer callbacks, never during render.
    // oxlint-disable-next-line react/refs
    const debounced = useMemo(() => Object.assign(call, { cancel, flush }), [call, cancel, flush]);

    useEffect(() => debounced.flush, [debounced]);

    return debounced;
};
