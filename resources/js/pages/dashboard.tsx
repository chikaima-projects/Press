import { Fact, Panel } from '@/components/member/panel';
import { TONES, type Tone } from '@/components/member/tones';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { formatBillingDate, formatBillingPrice, formatShortDate } from '@/modules/billing/lib/format';
import { billingJsonRequest } from '@/modules/billing/lib/request';
import { type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Activity,
    CalendarDays,
    CreditCard,
    Gem,
    KeyRound,
    LifeBuoy,
    LogIn,
    type LucideIcon,
    MailCheck,
    MessageSquare,
    Monitor,
    ShieldAlert,
    ShieldCheck,
    ShieldOff,
    Smartphone,
    UserRound,
} from 'lucide-react';
import { type ReactNode, useState } from 'react';

interface SubscriptionSummary {
    id: number;
    plan: string | null;
    status: string;
    interval: 'monthly' | 'annually';
    amount: number;
    currency: string;
    provider: string;
    period_end: string | null;
    trial_ends_at: string | null;
    ends_at_period_end: boolean;
    can_cancel: boolean;
}

interface Stats {
    member_since: string | null;
    email_verified: boolean;
    /** Null when two-factor authentication is turned off for the site. */
    two_factor: boolean | null;
    sign_ins: number;
    failed_sign_ins: number;
    previous_sign_in: { at: string | null; device: string } | null;
    /** Null when billing is off. */
    payments: number | null;
    /** Null when the newsletter is off; "none" when this address never signed up. */
    newsletter: string | null;
}

interface ActivityItem {
    key: string;
    kind: string;
    title: string;
    tone: Tone;
    detail: string | null;
    ip: string | null;
    amount: { value: number; currency: string } | null;
    at: string | null;
}

interface Device {
    current: boolean;
    name: string;
    mobile: boolean;
    ip: string | null;
    last_active: string;
}

interface DashboardProps {
    subscription: SubscriptionSummary | null;
    paymentsAvailable: boolean;
    stats: Stats;
    activity: ActivityItem[];
    /** Null when sessions are not kept in the database. */
    devices: Device[] | null;
    /** Null while comments are off and the member has written none. */
    comments: MemberComments | null;
}

interface MemberComments {
    total: number;
    waiting: number;
    items: { id: number; body: string; status: 'pending' | 'approved' | 'spam'; at: string; post_title: string | null; url: string | null }[];
}

const COMMENT_STATUS: Record<string, { label: string; className: string }> = {
    approved: { label: 'Published', className: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' },
    pending: { label: 'Waiting for approval', className: 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' },
    spam: { label: 'Not published', className: 'bg-slate-100 text-slate-600 dark:bg-slate-500/15 dark:text-slate-300' },
};

function CommentsPanel({ comments }: { comments: MemberComments }) {
    const description =
        comments.total === 0
            ? 'Comments you leave on posts appear here'
            : `${comments.total} in all${comments.waiting > 0 ? `, ${comments.waiting} waiting for approval` : ''}`;

    return (
        <Panel icon={MessageSquare} tone="fuchsia" title="Your comments" description={description} bodyClassName="p-0">
            {comments.items.length === 0 ? (
                <p className="text-muted-foreground px-5 py-4 text-sm">
                    You have not commented yet.{' '}
                    <Link href="/blog" className="text-primary font-medium hover:underline">
                        Read the blog
                    </Link>
                </p>
            ) : (
                <ul className="divide-y">
                    {comments.items.map((comment) => {
                        const status = COMMENT_STATUS[comment.status] ?? COMMENT_STATUS.pending;

                        return (
                            <li key={comment.id} className="px-5 py-3">
                                <div className="flex items-center gap-2 text-xs">
                                    <span className={cn('rounded-full px-2 py-0.5 font-medium', status.className)}>{status.label}</span>
                                    <span className="text-muted-foreground" title={fullDate(comment.at)}>
                                        {timeAgo(comment.at)}
                                    </span>
                                </div>
                                <p className="mt-1 line-clamp-2 text-sm">{comment.body}</p>
                                {comment.post_title && (
                                    <p className="text-muted-foreground mt-0.5 truncate text-xs">
                                        On{' '}
                                        {comment.url ? (
                                            <a href={comment.url} className="text-primary font-medium hover:underline">
                                                {comment.post_title}
                                            </a>
                                        ) : (
                                            comment.post_title
                                        )}
                                    </p>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}
        </Panel>
    );
}

const ICONS: Record<string, LucideIcon> = {
    signed_in: LogIn,
    sign_in_failed: ShieldAlert,
    password_changed: KeyRound,
    password_reset: KeyRound,
    profile_updated: UserRound,
    email_verified: MailCheck,
    two_factor_on: ShieldCheck,
    two_factor_off: ShieldOff,
    recovery_codes_new: LifeBuoy,
    recovery_code_used: LifeBuoy,
    payment: CreditCard,
    subscription: Gem,
};

const STATUS: Record<string, { label: string; className: string }> = {
    active: { label: 'Active', className: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' },
    trialing: { label: 'Free trial', className: 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300' },
    past_due: { label: 'Payment due', className: 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' },
    incomplete: { label: 'Awaiting payment', className: 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' },
};

const NEWSLETTER: Record<string, string> = {
    subscribed: 'Subscribed',
    pending: 'Waiting for you to confirm',
    unsubscribed: 'Unsubscribed',
    none: 'Not subscribed',
};

const relative = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });

/** "5 minutes ago", "yesterday", then a date after a week. */
function timeAgo(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);
    const steps: [number, Intl.RelativeTimeFormatUnit][] = [
        [60, 'second'],
        [3600, 'minute'],
        [86400, 'hour'],
        [604800, 'day'],
    ];

    if (Math.abs(seconds) < 45) {
        return 'just now';
    }

    for (const [limit, unit] of steps) {
        if (Math.abs(seconds) < limit) {
            const size = unit === 'second' ? 1 : unit === 'minute' ? 60 : unit === 'hour' ? 3600 : 86400;

            return relative.format(Math.round(seconds / size), unit);
        }
    }

    return formatShortDate(iso);
}

function fullDate(iso: string | null): string | undefined {
    return iso ? new Date(iso).toLocaleString() : undefined;
}

function StatTile({
    icon: Icon,
    tone,
    label,
    value,
    note,
    href,
}: {
    icon: LucideIcon;
    tone: Tone;
    label: string;
    value: ReactNode;
    note?: ReactNode;
    href?: string;
}) {
    const body = (
        <>
            <span className={cn('flex size-9 shrink-0 items-center justify-center rounded-lg', TONES[tone])}>
                <Icon className="size-[18px]" aria-hidden="true" />
            </span>
            <div className="min-w-0">
                <p className="text-muted-foreground text-xs font-medium">{label}</p>
                <p className="text-lg leading-tight font-semibold">{value}</p>
                {note && <p className="text-muted-foreground truncate text-xs">{note}</p>}
            </div>
        </>
    );
    // Phones: icon above the text, so values such as dates have the full width.
    const className = 'bg-card flex flex-col items-start gap-2.5 rounded-xl border p-4 shadow-xs sm:flex-row sm:items-center sm:gap-3';

    return href ? (
        <Link href={href} className={cn(className, 'hover:border-primary/30 transition-colors')}>
            {body}
        </Link>
    ) : (
        <div className={className}>{body}</div>
    );
}

function ActivityList({ items }: { items: ActivityItem[] }) {
    if (items.length === 0) {
        return (
            <p className="text-muted-foreground px-5 py-8 text-center text-sm">
                Nothing yet. Sign-ins, changes to your account and payments will show here.
            </p>
        );
    }

    return (
        <ol className="divide-y">
            {items.map((item) => {
                const Icon = ICONS[item.kind] ?? Activity;
                const details = [
                    item.detail,
                    item.amount ? formatBillingPrice(item.amount.value, item.amount.currency || undefined) : null,
                    item.ip,
                ].filter(Boolean);

                return (
                    <li key={item.key} className="flex items-start gap-3 px-5 py-3">
                        <span className={cn('mt-0.5 flex size-7 shrink-0 items-center justify-center rounded-md', TONES[item.tone] ?? TONES.slate)}>
                            <Icon className="size-3.5" aria-hidden="true" />
                        </span>
                        <div className="min-w-0 flex-1">
                            <p className="text-sm font-medium">{item.title}</p>
                            {details.length > 0 && <p className="text-muted-foreground truncate text-xs">{details.join(' · ')}</p>}
                        </div>
                        <time
                            dateTime={item.at ?? undefined}
                            title={fullDate(item.at)}
                            className="text-muted-foreground shrink-0 pt-0.5 text-xs whitespace-nowrap"
                        >
                            {timeAgo(item.at)}
                        </time>
                    </li>
                );
            })}
        </ol>
    );
}

function PlanPanel({ subscription }: { subscription: SubscriptionSummary }) {
    const [confirming, setConfirming] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const status = subscription.ends_at_period_end
        ? { label: 'Ends soon', className: 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' }
        : (STATUS[subscription.status] ?? { label: subscription.status, className: '' });
    const free = subscription.provider === 'free' || subscription.amount === 0;

    const cancel = async () => {
        setBusy(true);
        setError(null);

        try {
            await billingJsonRequest(route('subscriptions.cancel', subscription.id), { method: 'POST', body: { immediately: false } });
            router.reload({ only: ['subscription', 'activity'] });
            setConfirming(false);
        } catch (e) {
            setError(e instanceof Error ? e.message : 'The subscription could not be cancelled.');
        } finally {
            setBusy(false);
        }
    };

    return (
        <Panel
            icon={Gem}
            tone="emerald"
            title={subscription.plan ?? 'Your plan'}
            actions={
                <Badge variant="outline" className={cn('border-transparent', status.className)}>
                    {status.label}
                </Badge>
            }
            bodyClassName="space-y-4"
        >
            <div className="grid grid-cols-2 gap-3">
                <Fact label="Price">
                    {free
                        ? 'Free'
                        : `${formatBillingPrice(subscription.amount, subscription.currency)} / ${subscription.interval === 'annually' ? 'year' : 'month'}`}
                </Fact>
                {subscription.period_end && !free && (
                    <Fact label={subscription.ends_at_period_end ? 'Access ends' : 'Renews'}>{formatShortDate(subscription.period_end)}</Fact>
                )}
            </div>

            {error && (
                <p role="alert" className="text-destructive text-sm">
                    {error}
                </p>
            )}

            {confirming ? (
                <div className="rounded-lg border border-red-200 bg-red-50/60 p-3 text-sm dark:border-red-500/30 dark:bg-red-500/10">
                    <p className="font-medium">Cancel your subscription?</p>
                    <p className="text-muted-foreground mt-0.5 text-xs">
                        You will not be charged again, and keep access until{' '}
                        {subscription.period_end ? formatBillingDate(subscription.period_end) : 'the end of the current period'}.
                    </p>
                    <div className="mt-2.5 flex gap-2">
                        <Button variant="destructive" size="sm" onClick={cancel} disabled={busy}>
                            {busy ? 'Cancelling…' : 'Yes, cancel'}
                        </Button>
                        <Button variant="outline" size="sm" onClick={() => setConfirming(false)} disabled={busy}>
                            Keep it
                        </Button>
                    </div>
                </div>
            ) : (
                <div className="flex flex-wrap items-center gap-2">
                    <Button asChild size="sm">
                        <Link href={route('subscriptions.show', subscription.id)}>Manage</Link>
                    </Button>
                    <Button asChild size="sm" variant="outline">
                        <Link href={route('pricing.show')}>Change plan</Link>
                    </Button>
                    {subscription.can_cancel && (
                        <Button
                            size="sm"
                            variant="ghost"
                            className="text-destructive hover:text-destructive ml-auto"
                            onClick={() => setConfirming(true)}
                        >
                            Cancel
                        </Button>
                    )}
                </div>
            )}
        </Panel>
    );
}

function DevicesPanel({ devices, previous }: { devices: Device[]; previous: Stats['previous_sign_in'] }) {
    return (
        <Panel icon={Monitor} tone="sky" title="Signed-in devices" bodyClassName="p-0">
            <ul className="divide-y">
                {devices.map((device, index) => {
                    const Icon = device.mobile ? Smartphone : Monitor;

                    return (
                        <li key={index} className="flex items-center gap-3 px-5 py-3">
                            <Icon className="text-muted-foreground size-4 shrink-0" aria-hidden="true" />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">{device.name}</p>
                                <p className="text-muted-foreground truncate text-xs">
                                    {[device.ip, device.current ? null : `active ${timeAgo(device.last_active)}`].filter(Boolean).join(' · ')}
                                </p>
                            </div>
                            {device.current && (
                                <Badge
                                    variant="outline"
                                    className="border-transparent bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                                >
                                    This device
                                </Badge>
                            )}
                        </li>
                    );
                })}
            </ul>
            {previous && (
                <p className="text-muted-foreground border-t px-5 py-2.5 text-xs">
                    Previous sign-in: <span title={fullDate(previous.at)}>{timeAgo(previous.at)}</span> on {previous.device}
                </p>
            )}
            <p className="text-muted-foreground border-t px-5 py-2.5 text-xs">
                Don&apos;t recognise one?{' '}
                <Link href={route('settings.password.edit')} className="text-primary font-medium hover:underline">
                    Change your password
                </Link>{' '}
                to sign out everywhere else.
            </p>
        </Panel>
    );
}

export default function Dashboard({ subscription, paymentsAvailable, stats, activity, devices, comments }: DashboardProps) {
    const { auth, modules, status } = usePage<SharedData & { status?: string }>().props;
    const billingEnabled = modules.billing.enabled;
    const firstName = auth.user?.name?.split(' ')[0];
    const memberDays = stats.member_since ? Math.max(1, Math.round((Date.now() - new Date(stats.member_since).getTime()) / 86400000)) : null;

    return (
        <AppLayout
            title={`Welcome back${firstName ? `, ${firstName}` : ''}`}
            description="A summary of your account and what has happened on it lately."
        >
            <Head title="Dashboard" />

            {status && (
                <div
                    role="status"
                    className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200"
                >
                    {status}
                </div>
            )}

            <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
                {billingEnabled && (
                    <StatTile
                        icon={Gem}
                        tone="emerald"
                        label="Plan"
                        value={subscription?.plan ?? 'No plan'}
                        note={
                            stats.payments
                                ? `${stats.payments} payment${stats.payments === 1 ? '' : 's'}`
                                : subscription
                                  ? 'No payments yet'
                                  : 'See plans'
                        }
                        href={subscription ? route('subscriptions.index') : route('pricing.show')}
                    />
                )}
                <StatTile
                    icon={LogIn}
                    tone="sky"
                    label="Sign-ins (30 days)"
                    value={stats.sign_ins}
                    note={
                        stats.failed_sign_ins > 0 ? (
                            <span className="text-rose-600 dark:text-rose-400">{stats.failed_sign_ins} failed</span>
                        ) : (
                            'None failed'
                        )
                    }
                />
                {stats.two_factor !== null ? (
                    <StatTile
                        icon={stats.two_factor ? ShieldCheck : ShieldOff}
                        tone={stats.two_factor ? 'emerald' : 'rose'}
                        label="Two-factor"
                        value={stats.two_factor ? 'On' : 'Off'}
                        note={stats.two_factor ? 'Your account is protected' : 'Recommended'}
                        href={route('settings.security.edit')}
                    />
                ) : (
                    <StatTile
                        icon={MailCheck}
                        tone={stats.email_verified ? 'emerald' : 'amber'}
                        label="Email address"
                        value={stats.email_verified ? 'Verified' : 'Not verified'}
                        note={auth.user.email}
                        href={route('settings.profile.edit')}
                    />
                )}
                <StatTile
                    icon={CalendarDays}
                    tone="violet"
                    label="Member since"
                    value={stats.member_since ? formatShortDate(stats.member_since) : '—'}
                    note={memberDays ? `${memberDays.toLocaleString()} day${memberDays === 1 ? '' : 's'}` : undefined}
                />
            </div>

            <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div className="space-y-5">
                    <Panel
                        icon={Activity}
                        tone="indigo"
                        title="Recent activity"
                        description="Sign-ins, account changes and payments"
                        bodyClassName="p-0"
                    >
                        <ActivityList items={activity} />
                    </Panel>
                    {comments && <CommentsPanel comments={comments} />}
                </div>

                <div className="space-y-5">
                    {billingEnabled &&
                        (subscription ? (
                            <PlanPanel subscription={subscription} />
                        ) : (
                            <Panel icon={Gem} tone="emerald" title="Choose a plan">
                                <p className="text-muted-foreground text-sm">
                                    {paymentsAvailable
                                        ? 'Pick the plan that fits you. You can cancel any time.'
                                        : 'Plans are listed on the pricing page.'}
                                </p>
                                <Button asChild size="sm" className="mt-3">
                                    <Link href={route('pricing.show')}>See plans</Link>
                                </Button>
                            </Panel>
                        ))}

                    {devices && devices.length > 0 && <DevicesPanel devices={devices} previous={stats.previous_sign_in} />}

                    <Panel icon={UserRound} tone="slate" title="Account" bodyClassName="space-y-3">
                        <Fact label="Email address">
                            <span className="break-all">{auth.user.email}</span>{' '}
                            {stats.email_verified ? (
                                <span className="text-xs font-medium text-emerald-600 dark:text-emerald-400">Verified</span>
                            ) : (
                                <span className="text-xs font-medium text-amber-600 dark:text-amber-400">Not verified</span>
                            )}
                        </Fact>
                        {stats.newsletter !== null && <Fact label="Newsletter">{NEWSLETTER[stats.newsletter] ?? stats.newsletter}</Fact>}
                    </Panel>
                </div>
            </div>
        </AppLayout>
    );
}
