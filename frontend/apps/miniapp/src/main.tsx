import '@fontsource-variable/golos-text';
import '@fontsource-variable/unbounded';
import './styles.css';
import { ApiError } from '@crew/api';
import { createSyncStoragePersister } from '@tanstack/query-sync-storage-persister';
import { QueryClient } from '@tanstack/react-query';
import { PersistQueryClientProvider } from '@tanstack/react-query-persist-client';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { App } from './App';
import { accountKey, startTelegram } from './shared';

const DAY_MS = 24 * 3600 * 1000;

startTelegram();
if ('serviceWorker' in navigator && import.meta.env.PROD) void navigator.serviceWorker.register('/app/sw.js');

const client = new QueryClient({
    defaultOptions: {
        queries: {
            gcTime: 7 * DAY_MS,
            staleTime: 10_000,
            // A refusal will not change by itself, only a lost connection is worth another try.
            retry: (count, error) => !(error instanceof ApiError) && count < 2,
        },
    },
});

// The last known answers stay in the phone, so the screens are not empty without a connection.
const persister = createSyncStoragePersister({ storage: localStorage, key: `cache:${accountKey}` });

const root = document.getElementById('root');
if (root) {
    createRoot(root).render(
        <StrictMode>
            <PersistQueryClientProvider
                client={client}
                persistOptions={{
                    persister,
                    maxAge: 7 * DAY_MS,
                    dehydrateOptions: { shouldDehydrateQuery: (query) => query.state.status === 'success' && query.meta?.['persist'] !== false },
                }}
            >
                <App />
            </PersistQueryClientProvider>
        </StrictMode>,
    );
}
