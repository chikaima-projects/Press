import { Head } from '@inertiajs/react';
import { Palette } from 'lucide-react';

import AppearanceTabs from '@/components/appearance-tabs';
import { Panel } from '@/components/member/panel';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Appearance', href: '/settings/appearance' }];

export default function Appearance() {
    return (
        <AppLayout breadcrumbs={breadcrumbs} title="Appearance" description="How your account pages look on this device.">
            <Head title="Appearance" />
            <SettingsLayout>
                <Panel icon={Palette} tone="fuchsia" title="Theme" description="System follows your device's light or dark setting.">
                    <AppearanceTabs />
                </Panel>
            </SettingsLayout>
        </AppLayout>
    );
}
