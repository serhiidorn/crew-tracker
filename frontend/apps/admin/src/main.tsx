import '@fontsource-variable/golos-text';
import '@fontsource-variable/unbounded';
import './styles.css';
import { ApiError } from '@crew/api';
import { QueryCache, QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { RouterProvider } from '@tanstack/react-router';
import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { Toaster } from 'sonner';
import { router } from './router';
import { applyTheme, useUiStore } from './shared';
import { TooltipProvider } from './ui';

applyTheme(useUiStore.getState().theme);

const client = new QueryClient({
    queryCache: new QueryCache({
        // The session has ended: ask who we are again, which shows the login page.
        onError: (error, query) => {
            if (error instanceof ApiError && error.status === 401 && query.queryKey[0] !== 'me') void client.resetQueries({ queryKey: ['me'] });
        },
    }),
    defaultOptions: { queries: { staleTime: 15_000, retry: (count, error) => !(error instanceof ApiError) && count < 2 } },
});

const root = document.getElementById('root');
if (root) {
    createRoot(root).render(
        <StrictMode>
            <QueryClientProvider client={client}>
                <TooltipProvider delayDuration={250}><RouterProvider router={router} /></TooltipProvider>
                <Toaster position="bottom-right" toastOptions={{ style: { fontFamily: 'var(--font-text)', background: 'var(--surface)', color: 'var(--ink)', borderColor: 'var(--line)' } }} />
            </QueryClientProvider>
        </StrictMode>,
    );
}
