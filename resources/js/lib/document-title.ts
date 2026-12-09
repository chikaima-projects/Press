const appName = import.meta.env.VITE_APP_NAME || 'Press by C';

/**
 * Marks a title that is already complete, so the app name is not added
 * again. Public pages receive their full title from the server (SEO title
 * or "Title – Site name").
 */
const EXACT = '⁣';

export function exactTitle(title: string): string {
    return EXACT + title;
}

export function documentTitle(title: string): string {
    if (title.startsWith(EXACT)) {
        return title.slice(EXACT.length);
    }

    return title ? `${title} - ${appName}` : appName;
}
