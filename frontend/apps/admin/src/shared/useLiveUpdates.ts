import { useQueryClient } from '@tanstack/react-query';
import { useEffect, useState } from 'react';

const RECONNECT_MS = 5000;

/** The server only says that something has changed, the pages then ask the API again. */
export function useLiveUpdates(): boolean {
    const client = useQueryClient();
    const [connected, setConnected] = useState(false);

    useEffect(() => {
        let source: EventSource | null = null;
        let timer: ReturnType<typeof setTimeout> | undefined;
        const refresh = (): void => {
            for (const key of ['overview', 'map', 'timesheets', 'payroll']) void client.invalidateQueries({ queryKey: [key] });
        };
        const connect = (first: boolean): void => {
            source = new EventSource('/.well-known/mercure?match=shifts', { withCredentials: true });
            source.onopen = () => {
                setConnected(true);
                // Something could have changed while there was no connection.
                if (!first) refresh();
            };
            source.onmessage = refresh;
            source.onerror = () => {
                setConnected(false);
                if (source?.readyState !== EventSource.CLOSED) return;
                // The browser gives up after a refusal: take a fresh cookie and start again.
                void client.refetchQueries({ queryKey: ['me'] });
                timer = setTimeout(() => { connect(false); }, RECONNECT_MS);
            };
        };
        connect(true);
        return () => {
            clearTimeout(timer);
            source?.close();
        };
    }, [client]);

    return connected;
}
