import { useEffect, useState } from 'react';

/**
 * The value, settling only after it stops changing for `delay` ms — so the formula preview hits
 * the server once the author pauses, not on every keystroke (Arch §11.3 debounce discipline).
 */
export function useDebouncedValue<T>(value: T, delay = 300): T {
    const [debounced, setDebounced] = useState(value);

    useEffect(() => {
        const handle = setTimeout(() => setDebounced(value), delay);
        return () => clearTimeout(handle);
    }, [value, delay]);

    return debounced;
}
