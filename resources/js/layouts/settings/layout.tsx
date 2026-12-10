import { type ReactNode } from 'react';

/** Account settings pages: the menu lives in the member layout, so this only spaces the panels. */
export default function SettingsLayout({ children }: { children: ReactNode }) {
    return <div className="max-w-3xl space-y-5">{children}</div>;
}
