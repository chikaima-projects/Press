import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { Wrench } from 'lucide-react';

/**
 * The maintenance notice from Site Settings, at the top of every page while
 * maintenance mode is on. Staff who can still get in see it too, as a
 * reminder that visitors are paused.
 */
export function MaintenanceBar() {
    const { maintenanceMessage } = usePage<SharedData>().props;

    if (!maintenanceMessage) {
        return null;
    }

    return (
        <div
            role="status"
            data-maintenance-bar
            className="relative z-50 flex w-full items-center justify-center gap-2 bg-amber-400 px-4 py-2 text-center text-sm font-medium text-amber-950"
        >
            <Wrench className="size-4 shrink-0" aria-hidden="true" />
            <span>{maintenanceMessage}</span>
        </div>
    );
}
