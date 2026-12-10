import { type Tone } from '@/components/member/tones';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { CreditCard, KeyRound, LayoutGrid, type LucideIcon, Palette, ReceiptText, ShieldCheck, UserRound } from 'lucide-react';

export interface MemberNavItem {
    title: string;
    url: string;
    icon: LucideIcon;
    tone: Tone;
    /** Other addresses that belong to this item (detail pages). */
    also?: string[];
}

export interface MemberNavGroup {
    title: string | null;
    items: MemberNavItem[];
}

/** The member area's navigation: only what this member can use on this site. */
export function useMemberNav(): MemberNavGroup[] {
    const { modules, features, twoFactorEnabled } = usePage<SharedData & { twoFactorEnabled?: boolean }>().props;
    const billing = modules.billing;
    const showBilling = billing.enabled && billing.navigation.enabled;

    const groups: MemberNavGroup[] = [{ title: null, items: [{ title: 'Overview', url: '/dashboard', icon: LayoutGrid, tone: 'indigo' }] }];

    const billingItems: MemberNavItem[] = [
        ...(showBilling && billing.navigation.show_subscriptions
            ? [
                  {
                      title: 'Subscription',
                      url: '/subscriptions',
                      icon: ReceiptText,
                      tone: 'emerald' as const,
                      also: ['/billing/payments', '/billing/checkout'],
                  },
              ]
            : []),
        ...(showBilling && billing.navigation.show_pricing
            ? [{ title: 'Plans', url: '/billing/pricing', icon: CreditCard, tone: 'amber' as const }]
            : []),
    ];

    if (billingItems.length > 0) {
        groups.push({ title: 'Billing', items: billingItems });
    }

    groups.push({
        title: 'Account',
        items: [
            { title: 'Profile', url: '/settings/profile', icon: UserRound, tone: 'sky' },
            { title: 'Password', url: '/settings/password', icon: KeyRound, tone: 'violet' },
            ...(twoFactorEnabled ? [{ title: 'Two-factor', url: '/settings/security', icon: ShieldCheck, tone: 'rose' as const }] : []),
            ...(features.dark_mode ? [{ title: 'Appearance', url: '/settings/appearance', icon: Palette, tone: 'fuchsia' as const }] : []),
        ],
    });

    return groups;
}

export function isActive(item: MemberNavItem, path: string): boolean {
    return [item.url, ...(item.also ?? [])].some((url) => path === url || path.startsWith(`${url}/`));
}
