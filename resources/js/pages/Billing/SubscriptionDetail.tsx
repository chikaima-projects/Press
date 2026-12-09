import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { BillingNav } from '@/modules/billing/components/BillingNav';
import { BillingPageHeader } from '@/modules/billing/components/BillingPageHeader';
import { BillingStatusBadge } from '@/modules/billing/components/BillingStatusBadge';
import { PlanFeatureList } from '@/modules/billing/components/PlanFeatureList';
import { annualSavingPercent, formatBillingDate, formatBillingPrice } from '@/modules/billing/lib/format';
import { billingJsonRequest } from '@/modules/billing/lib/request';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

interface Subscription {
    id: number;
    plan_id: number;
    status: string;
    interval: string;
    amount: number;
    current_period_start: string;
    current_period_end: string;
    canceled_at: string | null;
    ended_at?: string | null;
    trial_ends_at: string | null;
    metadata?: {
        provider?: string;
        free_tier?: boolean;
        renewal?: string;
        currency?: string;
    };
    plan: {
        id: number;
        name: string;
        description: string;
        features: Feature[];
    };
    billingEvents: BillingEvent[];
}

interface Feature {
    id: number;
    feature_key: string;
    feature_name: string;
    description: string | null;
}

interface BillingEvent {
    id: number;
    event_type: string;
    created_at: string;
}

interface Plan {
    id: number;
    name: string;
}

interface AvailablePlan extends Plan {
    prices: Price[];
    features: Feature[];
}

interface Price {
    id: number;
    amount: number;
    interval: string;
}

interface PrepaidPayment {
    id: number;
    reference: string;
    method: string;
    status: string;
    status_label: string;
    amount: number;
    currency: string;
    created_at: string | null;
    url: string | null;
}

interface Prepaid {
    can_renew: boolean;
    grace_days: number;
    payments: PrepaidPayment[];
}

interface Props {
    subscription: Subscription;
    availablePlans: AvailablePlan[];
    prepaid: Prepaid | null;
}

interface BillingActionResponse {
    success?: boolean;
    error?: string;
    message?: string;
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Subscriptions', href: '/subscriptions' },
];

function RenewCard({ subscription, plans, prepaid }: { subscription: Subscription; plans: AvailablePlan[]; prepaid: Prepaid }) {
    const [planId, setPlanId] = useState<number>(subscription.plan_id);
    const [interval, setInterval] = useState<'monthly' | 'annually'>(subscription.interval === 'annually' ? 'annually' : 'monthly');
    const plan = plans.find((candidate) => candidate.id === planId);
    const price = plan?.prices.find((candidate) => candidate.interval === interval);
    const saving = plan ? annualSavingPercent(plan.prices) : null;
    const ended = !prepaid.can_renew;

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-lg">{ended ? 'Subscription ended' : 'Renew or change plan'}</CardTitle>
                <CardDescription>
                    {ended
                        ? 'Choose a plan on the pricing page to subscribe again.'
                        : `This plan is paid one period at a time. Renew before ${formatBillingDate(subscription.current_period_end)}${
                              prepaid.grace_days > 0 ? ` (or within ${prepaid.grace_days} days after)` : ''
                          } to keep access.`}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-3">
                {ended ? (
                    <Button asChild className="w-full">
                        <Link href={route('pricing.show')}>See plans</Link>
                    </Button>
                ) : (
                    <>
                        <select
                            value={planId}
                            onChange={(e) => setPlanId(parseInt(e.target.value, 10))}
                            className="w-full rounded-lg border border-gray-300 px-3 py-2"
                            aria-label="Plan"
                        >
                            {plans.map((candidate) => (
                                <option key={candidate.id} value={candidate.id}>
                                    {candidate.name}
                                    {candidate.id === subscription.plan_id ? ' (current)' : ''}
                                </option>
                            ))}
                        </select>
                        <select
                            value={interval}
                            onChange={(e) => setInterval(e.target.value as 'monthly' | 'annually')}
                            className="w-full rounded-lg border border-gray-300 px-3 py-2"
                            aria-label="Billing period"
                        >
                            <option value="monthly">Monthly</option>
                            <option value="annually">{saving !== null ? `Annually (save ${saving}%)` : 'Annually'}</option>
                        </select>
                        <Button asChild={Boolean(price && price.amount > 0)} disabled={!price || price.amount === 0} className="w-full">
                            {price && price.amount > 0 ? (
                                <a href={route('checkout.show', { plan_id: planId, interval, renew: subscription.id })}>
                                    Renew for {formatBillingPrice(price.amount, subscription.metadata?.currency)}
                                </a>
                            ) : (
                                <span>Not available for this period</span>
                            )}
                        </Button>
                    </>
                )}

                {prepaid.payments.length > 0 && (
                    <div className="border-t pt-3">
                        <p className="mb-2 text-sm font-medium text-gray-600">Payments</p>
                        <ul className="space-y-1.5 text-sm">
                            {prepaid.payments.map((payment) => (
                                <li key={payment.id} className="flex items-center justify-between gap-2">
                                    <span className="min-w-0 truncate">
                                        {payment.url ? (
                                            <Link href={payment.url} className="font-mono hover:underline">
                                                {payment.reference}
                                            </Link>
                                        ) : (
                                            <span className="font-mono">{payment.reference}</span>
                                        )}{' '}
                                        <span className="text-muted-foreground">· {payment.method}</span>
                                    </span>
                                    <span className="text-muted-foreground shrink-0 text-xs">{payment.status_label}</span>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

export default function SubscriptionDetailPage({ subscription, availablePlans, prepaid }: Props) {
    const [selectedPlan, setSelectedPlan] = useState<number | null>(null);
    const [selectedInterval, setSelectedInterval] = useState<'monthly' | 'annually'>('monthly');
    const [isUpdating, setIsUpdating] = useState(false);
    const [actionError, setActionError] = useState<string | null>(null);
    const isFreeSubscription = subscription.metadata?.provider === 'free';
    // Paystack cannot move a subscription to another plan; members cancel and subscribe again.
    const isPaystack = subscription.metadata?.provider === 'paystack' && !prepaid;
    const selectedPlanRecord = availablePlans.find((plan) => plan.id === selectedPlan);
    const selectedPlanPrice = selectedPlanRecord?.prices.find((price) => price.interval === selectedInterval);
    const selectedSaving = selectedPlanRecord ? annualSavingPercent(selectedPlanRecord.prices) : null;
    const upgradingFromFreeToPaid = isFreeSubscription && (selectedPlanPrice?.amount ?? 0) > 0;

    const handleSwapPlan = async () => {
        if (!selectedPlan) return;

        setIsUpdating(true);
        setActionError(null);
        try {
            const data = await billingJsonRequest<BillingActionResponse>(route('subscriptions.swap-plan', subscription.id), {
                method: 'POST',
                body: {
                    plan_id: selectedPlan,
                    interval: selectedInterval,
                    prorate: true,
                },
            });

            if (data.success) {
                window.location.reload();
                return;
            }
            setActionError(data.error || data.message || 'Unable to update subscription plan.');
        } catch (error) {
            setActionError(error instanceof Error ? error.message : 'Unable to update subscription plan.');
        } finally {
            setIsUpdating(false);
        }
    };

    const handleCancel = async () => {
        if (!confirm('Are you sure you want to cancel this subscription?')) return;

        try {
            const data = await billingJsonRequest<BillingActionResponse>(route('subscriptions.cancel', subscription.id), {
                method: 'POST',
            });

            if (data.success) {
                window.location.href = route('subscriptions.index');
            }
        } catch (error) {
            console.error('Error canceling subscription:', error);
        }
    };

    return (
        <AppLayout breadcrumbs={[...breadcrumbs, { title: subscription.plan.name, href: route('subscriptions.show', subscription.id) }]}>
            <Head title={`Subscription - ${subscription.plan.name}`} />
            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <div className="flex items-center justify-between gap-4">
                    <BillingPageHeader
                        title={subscription.plan.name}
                        description="Review your plan details, billing cycle, and subscription actions."
                    />
                    <BillingStatusBadge status={subscription.status} />
                </div>
                <BillingNav />

                <div className="mb-8 grid gap-8 md:grid-cols-3">
                    <div className="md:col-span-2">
                        <Card className="mb-6">
                            <CardHeader>
                                <CardTitle>Subscription Details</CardTitle>
                                <CardDescription>{subscription.plan.description}</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <p className="mb-1 text-sm font-medium text-gray-600">Plan</p>
                                        <p className="text-lg font-semibold text-gray-900">{subscription.plan.name}</p>
                                    </div>
                                    <div>
                                        <p className="mb-1 text-sm font-medium text-gray-600">Price</p>
                                        <p className="text-lg font-semibold text-gray-900">
                                            {isFreeSubscription ? (
                                                'Free'
                                            ) : (
                                                <>
                                                    {formatBillingPrice(subscription.amount, subscription.metadata?.currency)}
                                                    <span className="text-sm font-normal text-gray-600">
                                                        /{subscription.interval === 'monthly' ? 'mo' : 'yr'}
                                                    </span>
                                                </>
                                            )}
                                        </p>
                                    </div>
                                    {isFreeSubscription ? (
                                        <div>
                                            <p className="mb-1 text-sm font-medium text-gray-600">Access</p>
                                            <p className="text-sm text-gray-900">Active free tier</p>
                                        </div>
                                    ) : (
                                        <div>
                                            <p className="mb-1 text-sm font-medium text-gray-600">Current Period</p>
                                            <p className="text-sm text-gray-900">
                                                {formatBillingDate(subscription.current_period_start)} -{' '}
                                                {formatBillingDate(subscription.current_period_end)}
                                            </p>
                                        </div>
                                    )}
                                    {subscription.trial_ends_at && (
                                        <div>
                                            <p className="mb-1 text-sm font-medium text-gray-600">Trial Ends</p>
                                            <p className="text-sm font-medium text-green-600">{formatBillingDate(subscription.trial_ends_at)}</p>
                                        </div>
                                    )}
                                    {subscription.canceled_at && (
                                        <div>
                                            <p className="mb-1 text-sm font-medium text-gray-600">Canceled At</p>
                                            <p className="text-sm font-medium text-red-600">{formatBillingDate(subscription.canceled_at)}</p>
                                        </div>
                                    )}
                                    {subscription.ended_at && (
                                        <div>
                                            <p className="mb-1 text-sm font-medium text-gray-600">Ended At</p>
                                            <p className="text-sm text-gray-900">{formatBillingDate(subscription.ended_at)}</p>
                                        </div>
                                    )}
                                </div>

                                <div className="flex gap-3 border-t pt-4">
                                    <Button asChild variant="outline">
                                        <Link href={route('subscriptions.invoices', subscription.id)}>View Invoices</Link>
                                    </Button>
                                    {(subscription.status === 'active' || subscription.status === 'trialing') && !subscription.canceled_at && (
                                        <Button variant="destructive" onClick={handleCancel}>
                                            Cancel Subscription
                                        </Button>
                                    )}
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Plan Features</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <PlanFeatureList features={subscription.plan.features} />
                            </CardContent>
                        </Card>
                    </div>

                    <div className="space-y-6">
                        {prepaid && <RenewCard subscription={subscription} plans={availablePlans} prepaid={prepaid} />}

                        {isPaystack && subscription.status !== 'canceled' && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-lg">Change plan</CardTitle>
                                    <CardDescription>
                                        Plans paid through Paystack cannot be switched in place. Cancel this subscription (you keep access until the
                                        end of the period), then subscribe to the new plan from the pricing page.
                                    </CardDescription>
                                </CardHeader>
                            </Card>
                        )}

                        {!prepaid && !isPaystack && availablePlans.length > 0 && subscription.status !== 'canceled' && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-lg">Change Plan</CardTitle>
                                    <CardDescription>Switch to a different plan</CardDescription>
                                </CardHeader>
                                <CardContent className="space-y-4">
                                    <select
                                        value={selectedPlan || ''}
                                        onChange={(e) => {
                                            const value = e.target.value;
                                            setSelectedPlan(value ? parseInt(value, 10) : null);
                                        }}
                                        className="w-full rounded-lg border border-gray-300 px-3 py-2"
                                    >
                                        <option value="">Select a plan</option>
                                        {availablePlans.map((plan) => (
                                            <option key={plan.id} value={plan.id}>
                                                {plan.name}
                                            </option>
                                        ))}
                                    </select>

                                    {selectedPlan && (
                                        <>
                                            <select
                                                value={selectedInterval}
                                                onChange={(e) => setSelectedInterval(e.target.value as 'monthly' | 'annually')}
                                                className="w-full rounded-lg border border-gray-300 px-3 py-2"
                                            >
                                                <option value="monthly">Monthly</option>
                                                <option value="annually">
                                                    {selectedSaving !== null ? `Annually (save ${selectedSaving}%)` : 'Annually'}
                                                </option>
                                            </select>

                                            <Button onClick={handleSwapPlan} disabled={isUpdating || upgradingFromFreeToPaid} className="w-full">
                                                {isUpdating ? 'Updating...' : upgradingFromFreeToPaid ? 'Use Pricing Page to Upgrade' : 'Update Plan'}
                                            </Button>

                                            {upgradingFromFreeToPaid && (
                                                <p className="text-muted-foreground text-sm">
                                                    Paid upgrades from a free plan require checkout so a payment method can be collected.
                                                </p>
                                            )}

                                            {actionError && <p className="text-sm text-red-600">{actionError}</p>}
                                        </>
                                    )}
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
