import { ApiError } from '@crew/api';
import { createRootRoute, createRoute, createRouter, lazyRouteComponent, Link, type ErrorComponentProps } from '@tanstack/react-router';
import { Compass } from 'lucide-react';
import { LoginPage } from './auth';
import { Layout } from './shell';
import { useMe } from './shared';
import { Empty, Failure, Page } from './ui';

function Root() {
    const me = useMe();
    if (me.error instanceof ApiError && me.error.status === 401) return <LoginPage />;
    if (me.data) return <Layout me={me.data} />;
    return me.isError ? <div className="p-6"><Failure error={me.error} retry={() => void me.refetch()} /></div> : null;
}

/** A broken page must not take the whole panel down: the menu stays and the page can be tried again. */
function PageError({ error, reset }: ErrorComponentProps) {
    return <Page title="Сторінка не відкрилася"><Failure error={error} retry={reset} /></Page>;
}

const root = createRootRoute({
    component: Root,
    notFoundComponent: () => <Page title="Такої сторінки немає"><Empty icon={Compass} title="Можливо, посилання застаріло" action={<Link to="/" className="font-medium underline underline-offset-4">До огляду</Link>} /></Page>,
});

// Every section is a separate file, so the first page opens fast and the heavy map loads only when needed.
const routeTree = root.addChildren([
    createRoute({ getParentRoute: () => root, path: '/', component: lazyRouteComponent(() => import('./overview'), 'OverviewPage') }),
    createRoute({ getParentRoute: () => root, path: '/map', component: lazyRouteComponent(() => import('./map'), 'MapPage') }),
    createRoute({ getParentRoute: () => root, path: '/timesheets', component: lazyRouteComponent(() => import('./timesheets'), 'TimesheetsPage') }),
    createRoute({ getParentRoute: () => root, path: '/timesheets/$month/$personId', component: lazyRouteComponent(() => import('./timesheets'), 'PersonSheetPage') }),
    createRoute({ getParentRoute: () => root, path: '/payroll', component: lazyRouteComponent(() => import('./payroll'), 'PayrollPage') }),
    createRoute({ getParentRoute: () => root, path: '/absences', component: lazyRouteComponent(() => import('./absences'), 'AbsencesPage') }),
    createRoute({ getParentRoute: () => root, path: '/sites', component: lazyRouteComponent(() => import('./sites'), 'SitesPage') }),
    createRoute({ getParentRoute: () => root, path: '/people', component: lazyRouteComponent(() => import('./people'), 'PeoplePage') }),
    createRoute({ getParentRoute: () => root, path: '/audit', component: lazyRouteComponent(() => import('./audit'), 'AuditPage') }),
]);

export const router = createRouter({ routeTree, basepath: '/admin', defaultPreload: 'intent', defaultErrorComponent: PageError });

declare module '@tanstack/react-router' {
    interface Register {
        router: typeof router;
    }
}
