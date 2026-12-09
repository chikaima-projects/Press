import ImpersonatorNotice from '@/components/impersonator-notice';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { formatBillingDate, formatBillingPrice } from '@/modules/billing/lib/format';
import { billingJsonRequest } from '@/modules/billing/lib/request';
import { SharedData, type BreadcrumbItem } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { CalendarClock, CreditCard, Gem, KeyRound, UserRound } from 'lucide-react';
import { useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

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

const STATUS: Record<string, { label: string; variant: 'default' | 'secondary' | 'destructive' | 'outline' }> = {
    active: { label: 'Active', variant: 'default' },
    trialing: { label: 'Free trial', variant: 'secondary' },
    past_due: { label: 'Payment due', variant: 'destructive' },
    incomplete: { label: 'Awaiting payment', variant: 'outline' },
};

function SubscriptionCard({ subscription }: { subscription: SubscriptionSummary }) {
    const [confirming, setConfirming] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const status = subscription.ends_at_period_end
        ? { label: 'Ends soon', variant: 'outline' as const }
        : (STATUS[subscription.status] ?? { label: subscription.status, variant: 'outline' as const });
    const free = subscription.provider === 'free' || subscription.amount === 0;

    const cancel = async () => {
        setBusy(true);
        setError(null);

        try {
            await billingJsonRequest(route('subscriptions.cancel', subscription.id), { method: 'POST', body: { immediately: false } });
            router.reload({ only: ['subscription'] });
            setConfirming(false);
        } catch (e) {
            setError(e instanceof Error ? e.message : 'The subscription could not be cancelled.');
        } finally {
            setBusy(false);
        }
    };

    return (
        <Card className="lg:col-span-2">
            <CardHeader>
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardDescription>Your plan</CardDescription>
                        <CardTitle className="font-site-heading mt-1 text-2xl">{subscription.plan ?? 'Subscription'}</CardTitle>
                    </div>
                    <Badge variant={status.variant}>{status.label}</Badge>
                </div>
            </CardHeader>
            <CardContent className="grid gap-4 sm:grid-cols-2">
                <div className="flex items-start gap-3">
                    <CreditCard className="text-muted-foreground mt-0.5 size-5" aria-hidden="true" />
                    <div>
                        <p className="text-muted-foreground text-xs">Price</p>
                        <p className="font-medium">
                            {free
                                ? 'Free'
                                : `${formatBillingPrice(subscription.amount, subscription.currency)} / ${subscription.interval === 'annually' ? 'year' : 'month'}`}
                        </p>
                        {!free && (
                            <p className="text-muted-foreground text-xs">
                                Paid with {subscription.provider === 'paystack' ? 'Paystack' : 'card (Stripe)'}
                            </p>
                        )}
                    </div>
                </div>
                {subscription.period_end && !free && (
                    <div className="flex items-start gap-3">
                        <CalendarClock className="text-muted-foreground mt-0.5 size-5" aria-hidden="true" />
                        <div>
                            <p className="text-muted-foreground text-xs">{subscription.ends_at_period_end ? 'Access ends' : 'Renews'}</p>
                            <p className="font-medium">{formatBillingDate(subscription.period_end)}</p>
                        </div>
                    </div>
                )}
                {error && (
                    <p role="alert" className="text-destructive text-sm sm:col-span-2">
                        {error}
                    </p>
                )}
                {confirming && (
                    <div className="border-destructive/30 bg-destructive/5 rounded-lg border p-4 text-sm sm:col-span-2">
                        <p className="font-medium">Cancel your subscription?</p>
                        <p className="text-muted-foreground mt-1">
                            You will not be charged again. You keep access until{' '}
                            {subscription.period_end ? formatBillingDate(subscription.period_end) : 'the end of the current period'}.
                        </p>
                        <div className="mt-3 flex gap-2">
                            <Button variant="destructive" size="sm" onClick={cancel} disabled={busy}>
                                {busy ? 'Cancelling…' : 'Yes, cancel'}
                            </Button>
                            <Button variant="outline" size="sm" onClick={() => setConfirming(false)} disabled={busy}>
                                Keep my plan
                            </Button>
                        </div>
                    </div>
                )}
            </CardContent>
            <CardFooter className="flex flex-wrap gap-2">
                <Button asChild>
                    <Link href={route('subscriptions.show', subscription.id)}>Manage subscription</Link>
                </Button>
                <Button asChild variant="outline">
                    <Link href={route('pricing.show')}>See plans</Link>
                </Button>
                {subscription.can_cancel && !confirming && (
                    <Button variant="ghost" className="text-destructive hover:text-destructive" onClick={() => setConfirming(true)}>
                        Cancel subscription
                    </Button>
                )}
            </CardFooter>
        </Card>
    );
}

export default function Dashboard({ subscription, paymentsAvailable }: { subscription: SubscriptionSummary | null; paymentsAvailable: boolean }) {
    const { auth, modules, status } = usePage<SharedData & { status?: string }>().props;
    const billingEnabled = modules.billing.enabled;
    const firstName = auth.user?.name?.split(' ')[0];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <ImpersonatorNotice />
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="font-site-heading text-2xl font-bold tracking-tight">Welcome back{firstName ? `, ${firstName}` : ''}</h1>
                    <p className="text-muted-foreground mt-1 text-sm">Your account{billingEnabled ? ' and subscription' : ''} at a glance.</p>
                </div>

                {status && (
                    <div role="status" className="border-primary/20 bg-primary/5 rounded-lg border p-4 text-sm">
                        {status}
                    </div>
                )}

                <div className="grid gap-4 lg:grid-cols-3">
                    {billingEnabled &&
                        (subscription ? (
                            <SubscriptionCard subscription={subscription} />
                        ) : (
                            <Card className="lg:col-span-2">
                                <CardHeader>
                                    <Gem className="text-primary size-6" aria-hidden="true" />
                                    <CardTitle className="font-site-heading text-xl">Choose a plan</CardTitle>
                                    <CardDescription>
                                        {paymentsAvailable
                                            ? 'Pick the plan that fits you. You can cancel any time.'
                                            : 'Plans are listed on the pricing page.'}
                                    </CardDescription>
                                </CardHeader>
                                <CardFooter>
                                    <Button asChild>
                                        <Link href={route('pricing.show')}>See plans and pricing</Link>
                                    </Button>
                                </CardFooter>
                            </Card>
                        ))}

                    <Card className={billingEnabled ? '' : 'lg:col-span-3'}>
                        <CardHeader>
                            <CardDescription>Your account</CardDescription>
                            <CardTitle className="text-lg">{auth.user?.name}</CardTitle>
                            <p className="text-muted-foreground text-sm">{auth.user?.email}</p>
                        </CardHeader>
                        <CardContent className="grid gap-2">
                            <Button asChild variant="outline" className="justify-start">
                                <Link href={route('settings.profile.edit')}>
                                    <UserRound className="size-4" aria-hidden="true" /> Profile
                                </Link>
                            </Button>
                            <Button asChild variant="outline" className="justify-start">
                                <Link href={route('settings.password.edit')}>
                                    <KeyRound className="size-4" aria-hidden="true" /> Password and security
                                </Link>
                            </Button>
                            {billingEnabled && (
                                <Button asChild variant="outline" className="justify-start">
                                    <Link href={route('subscriptions.index')}>
                                        <CreditCard className="size-4" aria-hidden="true" /> Billing history
                                    </Link>
                                </Button>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
