import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { SharedData, type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { CreditCard, LayoutGrid, ReceiptText } from 'lucide-react';
import AppLogo from './app-logo';

export function AppSidebar() {
    const { modules } = usePage<SharedData>().props;
    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            url: '/dashboard',
            icon: LayoutGrid,
        },
        ...(modules.billing.enabled && modules.billing.navigation.enabled && modules.billing.navigation.show_pricing
            ? [
                  {
                      title: 'Pricing',
                      url: '/billing/pricing',
                      icon: CreditCard,
                  },
              ]
            : []),
        ...(modules.billing.enabled && modules.billing.navigation.enabled && modules.billing.navigation.show_subscriptions
            ? [
                  {
                      title: 'Subscriptions',
                      url: '/subscriptions',
                      icon: ReceiptText,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
