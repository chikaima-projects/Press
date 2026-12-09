import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot, hydrateRoot } from 'react-dom/client';
import { route as routeFn } from 'ziggy-js';
import { initializeTheme } from './hooks/use-appearance';
import { documentTitle } from './lib/document-title';
import type { SharedData } from './types';

declare global {
    const route: typeof routeFn;
}

createInertiaApp({
    title: documentTitle,
    resolve: (name) => resolvePageComponent(`./pages/${name}.tsx`, import.meta.glob('./pages/**/*.tsx')),
    setup({ el, App, props }) {
        const features = (props.initialPage.props as Partial<SharedData>).features;

        // Set light / dark mode on load, honouring the site-wide dark mode setting.
        initializeTheme(features?.dark_mode ?? true);

        // Hydrate server-rendered markup when SSR is running.
        if (el.hasChildNodes()) {
            hydrateRoot(el, <App {...props} />);
        } else {
            createRoot(el).render(<App {...props} />);
        }
    },
    progress: {
        color: '#4B5563',
    },
});
