import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import AppLogoIcon from './app-logo-icon';

export default function AppLogo() {
    const { site } = usePage<SharedData>().props;
    return (
        <>
            <div className="flex aspect-square size-8 items-center justify-center">
                <AppLogoIcon alt="" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="font-site-heading mb-0.5 truncate leading-none font-bold tracking-tight">{site.name}</span>
            </div>
        </>
    );
}
