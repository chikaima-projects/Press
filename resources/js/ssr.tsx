import { createInertiaApp } from '@inertiajs/react';
import createServer from '@inertiajs/react/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import ReactDOMServer from 'react-dom/server';
import { type RouteName, route } from 'ziggy-js';
import { documentTitle } from './lib/document-title';

/*
 * Server-side rendering entry point, built with `npm run build:ssr` and run
 * with `php artisan inertia:start-ssr`. See README "Server-side rendering"
 * for deployment and what happens when the SSR process is unavailable.
 */
createServer((page) =>
    createInertiaApp({
        page,
        render: ReactDOMServer.renderToString,
        title: documentTitle,
        resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
        setup: ({ App, props }) => {
            const ziggy = props.initialPage.props.ziggy as (Record<string, unknown> & { location: string }) | undefined;

            /* eslint-disable @typescript-eslint/no-explicit-any */
            if (ziggy) {
                (global as any).route = (name: RouteName, params?: any, absolute?: boolean) =>
                    route(name, params, absolute, {
                        ...(ziggy as any),
                        location: new URL(ziggy.location),
                    });
            }
            /* eslint-enable @typescript-eslint/no-explicit-any */

            return <App {...props} />;
        },
    }),
);
