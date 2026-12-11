import { EmptyState } from '@/components/member/panel';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { BillingStatusBadge } from '@/modules/billing/components/BillingStatusBadge';
import { formatBillingDate, formatBillingPrice } from '@/modules/billing/lib/format';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight, ReceiptText } from 'lucide-react';

interface Subscription {
    id: number;
    plan_id: number;
    stripe_subscription_id: string;
    status: string;
    interval: string;
    amount: number;
    current_period_start: string;
    current_period_end: string;
    trial_ends_at: string | null;
    canceled_at: string | null;
    ended_at?: string | null;
    metadata?: {
        provider?: string;
        free_tier?: boolean;
    };
    plan: {
        name: string;
        description: string;
    };
}

interface Props {
    subscriptions: {
        data: Subscription[];
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Subscriptions', href: '/subscriptions' },
];

export default function SubscriptionsPage({ subscriptions }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs} title="Subscription" description="Your plan, renewals and payments.">
            <Head title="Subscription" />
            <div className="space-y-5">
                {subscriptions.data.length === 0 ? (
                    <EmptyState
                        icon={ReceiptText}
                        tone="emerald"
                        title="No subscriptions yet"
                        action={
                            <Button asChild className="rounded-full">
                                <Link href={route('pricing.show')}>
                                    Browse plans
                                    <ArrowRight className="size-4" aria-hidden="true" />
                                </Link>
                            </Button>
                        }
                    >
                        Get started by choosing a plan that fits your needs.
                    </EmptyState>
                ) : (
                    <div className="space-y-6">
                        {subscriptions.data.map((subscription) => (
                            <Card key={subscription.id} className="rounded-2xl shadow-sm shadow-black/[0.03]">
                                <CardHeader className="pb-3">
                                    <div className="flex items-start justify-between">
                                        <div>
                                            <CardTitle className="text-xl">{subscription.plan.name}</CardTitle>
                                            <CardDescription>{subscription.plan.description}</CardDescription>
                                        </div>
                                        <BillingStatusBadge status={subscription.status} />
                                    </div>
                                </CardHeader>
                                <CardContent>
                                    <div className="mb-6 grid gap-6 md:grid-cols-4">
                                        <div>
                                            <p className="text-muted-foreground mb-1 text-sm font-medium">Price</p>
                                            <p className="text-foreground text-lg font-semibold">
                                                {subscription.metadata?.provider === 'free' ? (
                                                    'Free'
                                                ) : (
                                                    <>
                                                        {formatBillingPrice(subscription.amount)}
                                                        <span className="text-muted-foreground text-sm font-normal">
                                                            /{subscription.interval === 'monthly' ? 'mo' : 'yr'}
                                                        </span>
                                                    </>
                                                )}
                                            </p>
                                        </div>
                                        {subscription.metadata?.provider === 'free' ? (
                                            <div>
                                                <p className="text-muted-foreground mb-1 text-sm font-medium">Access</p>
                                                <p className="text-foreground text-sm">Active free tier</p>
                                            </div>
                                        ) : (
                                            <div>
                                                <p className="text-muted-foreground mb-1 text-sm font-medium">Current Period</p>
                                                <p className="text-foreground text-sm">
                                                    {formatBillingDate(subscription.current_period_start)} -{' '}
                                                    {formatBillingDate(subscription.current_period_end)}
                                                </p>
                                            </div>
                                        )}
                                        {subscription.trial_ends_at && (
                                            <div>
                                                <p className="text-muted-foreground mb-1 text-sm font-medium">Trial Ends</p>
                                                <p className="text-sm font-medium text-green-600">{formatBillingDate(subscription.trial_ends_at)}</p>
                                            </div>
                                        )}
                                        {subscription.canceled_at && (
                                            <div>
                                                <p className="text-muted-foreground mb-1 text-sm font-medium">Canceled At</p>
                                                <p className="text-sm font-medium text-red-600">{formatBillingDate(subscription.canceled_at)}</p>
                                            </div>
                                        )}
                                        <div>
                                            <p className="text-muted-foreground mb-1 text-sm font-medium">Subscription Reference</p>
                                            <p className="text-muted-foreground font-mono text-xs">
                                                {subscription.stripe_subscription_id.slice(-8)}...
                                            </p>
                                        </div>
                                    </div>

                                    <div className="flex gap-3 border-t pt-4">
                                        <Button asChild variant="outline">
                                            <Link href={route('subscriptions.show', subscription.id)}>View Details</Link>
                                        </Button>
                                        <Button asChild variant="outline">
                                            <Link href={route('subscriptions.invoices', subscription.id)}>Invoices</Link>
                                        </Button>
                                        {(subscription.status === 'active' || subscription.status === 'trialing') && !subscription.canceled_at && (
                                            <Button asChild variant="destructive">
                                                <Link href={route('subscriptions.cancel', subscription.id)} method="post">
                                                    Cancel
                                                </Link>
                                            </Button>
                                        )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
