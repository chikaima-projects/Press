import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatBillingDate, formatBillingPrice } from '@/modules/billing/lib/format';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { Check, CheckCircle2, Clock, Copy, XCircle } from 'lucide-react';
import { useState } from 'react';

interface BankInstructions {
    method: 'bank';
    fields: { label: string; value: string; copy?: boolean }[];
    other_details: string | null;
    instructions: string | null;
}

interface CryptoInstructions {
    method: 'crypto';
    wallets: { asset: string; network: string; address: string }[];
    instructions: string | null;
}

interface Payment {
    id: number;
    reference: string;
    method: 'bank' | 'crypto';
    method_label: string;
    status: 'awaiting' | 'submitted' | 'confirmed' | 'rejected' | 'canceled' | 'expired';
    status_label: string;
    amount: number;
    currency: string;
    plan: string | null;
    interval: string | null;
    renewal: boolean;
    instructions: BankInstructions | CryptoInstructions | null;
    payer_reference: string | null;
    payer_note: string | null;
    expires_at: string | null;
    submitted_at: string | null;
    review_note: string | null;
    subscription_url: string | null;
}

function CopyValue({ value, mono = true }: { value: string; mono?: boolean }) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(value);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 1500);
        } catch {
            // Clipboard blocked: the value is still selectable.
        }
    };

    return (
        <span className="flex min-w-0 items-center gap-2">
            <span className={`min-w-0 break-all select-all ${mono ? 'font-mono' : ''}`}>{value}</span>
            <button
                type="button"
                onClick={copy}
                className="text-muted-foreground hover:text-foreground shrink-0 rounded p-1"
                aria-label={copied ? 'Copied' : `Copy ${value}`}
            >
                {copied ? <Check className="size-4 text-emerald-600" /> : <Copy className="size-4" />}
            </button>
        </span>
    );
}

function Row({ label, children }: { label: string; children: React.ReactNode }) {
    return (
        <div className="grid gap-1 py-2.5 sm:grid-cols-[10rem_1fr] sm:gap-4">
            <dt className="text-muted-foreground text-sm">{label}</dt>
            <dd className="min-w-0 text-sm font-medium">{children}</dd>
        </div>
    );
}

const STATUS_STYLES: Record<Payment['status'], { icon: typeof Clock; className: string }> = {
    awaiting: { icon: Clock, className: 'border-amber-200 bg-amber-50 text-amber-900' },
    submitted: { icon: Clock, className: 'border-sky-200 bg-sky-50 text-sky-900' },
    confirmed: { icon: CheckCircle2, className: 'border-emerald-200 bg-emerald-50 text-emerald-900' },
    rejected: { icon: XCircle, className: 'border-rose-200 bg-rose-50 text-rose-900' },
    canceled: { icon: XCircle, className: 'border-slate-200 bg-slate-50 text-slate-700' },
    expired: { icon: XCircle, className: 'border-slate-200 bg-slate-50 text-slate-700' },
};

export default function ManualPaymentPage({ payment }: { payment: Payment }) {
    const { status, error } = usePage<SharedData>().props;
    const open = payment.status === 'awaiting' || payment.status === 'submitted';
    const amount = formatBillingPrice(payment.amount, payment.currency);
    const form = useForm({ payer_reference: payment.payer_reference ?? '', payer_note: payment.payer_note ?? '' });
    const cancelForm = useForm({});
    const style = STATUS_STYLES[payment.status];
    const StatusIcon = style.icon;
    const isCrypto = payment.method === 'crypto';

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Overview', href: route('dashboard') },
        { title: 'Subscription', href: route('subscriptions.index') },
        { title: `Payment ${payment.reference}`, href: '#' },
    ];

    const statusText: Record<Payment['status'], string> = {
        awaiting: `Send ${amount} using the details below${payment.expires_at ? ` by ${formatBillingDate(payment.expires_at)}` : ''}, then tell us you have paid.`,
        submitted: 'Thanks. We are checking your payment and will email you when your plan is active.',
        confirmed: 'Payment confirmed. Your plan is active.',
        rejected: 'We could not confirm this payment.',
        canceled: 'This payment request was canceled.',
        expired: 'This payment request expired before it was paid.',
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Payment ${payment.reference}`} />

            <div className="grid w-full gap-6 lg:grid-cols-5">
                <div className="space-y-6 lg:col-span-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Pay by {payment.method_label.toLowerCase()}</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            {payment.renewal ? 'Renewal' : 'New subscription'} · {payment.plan}
                        </p>
                    </div>

                    {(status || error) && (
                        <div
                            role="status"
                            className={`rounded-lg border p-3 text-sm ${error ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'}`}
                        >
                            {error ?? status}
                        </div>
                    )}

                    <div className={`flex items-start gap-3 rounded-lg border p-4 text-sm ${style.className}`}>
                        <StatusIcon className="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                        <div>
                            <p className="font-semibold">{payment.status_label}</p>
                            <p className="mt-0.5">{statusText[payment.status]}</p>
                            {payment.review_note && <p className="mt-1">Note from us: {payment.review_note}</p>}
                        </div>
                    </div>

                    {open && payment.instructions && (
                        <Card>
                            <CardHeader>
                                <CardTitle>{isCrypto ? 'Wallet details' : 'Bank details'}</CardTitle>
                                <CardDescription>Quote the reference so we can match your payment.</CardDescription>
                            </CardHeader>
                            <CardContent>
                                <dl className="divide-y">
                                    <Row label="Amount">
                                        <CopyValue value={amount} mono={false} />
                                    </Row>
                                    <Row label="Reference">
                                        <CopyValue value={payment.reference} />
                                    </Row>
                                    {payment.instructions.method === 'bank' &&
                                        payment.instructions.fields.map((field) => (
                                            <Row key={field.label} label={field.label}>
                                                {field.copy ? <CopyValue value={field.value} /> : field.value}
                                            </Row>
                                        ))}
                                    {payment.instructions.method === 'bank' && payment.instructions.other_details && (
                                        <Row label="Other details">
                                            <span className="whitespace-pre-line">{payment.instructions.other_details}</span>
                                        </Row>
                                    )}
                                    {payment.instructions.method === 'crypto' &&
                                        payment.instructions.wallets.map((wallet) => (
                                            <Row key={wallet.address} label={`${wallet.asset} · ${wallet.network}`}>
                                                <CopyValue value={wallet.address} />
                                            </Row>
                                        ))}
                                </dl>
                                {isCrypto && (
                                    <p className="mt-3 rounded-md bg-amber-50 p-3 text-xs text-amber-900">
                                        Send on the network shown. Payments sent on another network can be lost. Send the equivalent of {amount} after
                                        any network fee.
                                    </p>
                                )}
                                {payment.instructions.instructions && (
                                    <p className="text-muted-foreground mt-3 text-sm whitespace-pre-line">{payment.instructions.instructions}</p>
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {open && (
                        <Card>
                            <CardHeader>
                                <CardTitle>{payment.status === 'submitted' ? 'Update your payment details' : 'I have paid'}</CardTitle>
                                <CardDescription>
                                    {isCrypto ? 'Paste the transaction hash.' : 'Add the reference from your bank receipt.'}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form
                                    className="space-y-4"
                                    onSubmit={(event) => {
                                        event.preventDefault();
                                        form.post(route('billing.payments.sent', payment.id), { preserveScroll: true });
                                    }}
                                >
                                    <div className="space-y-1.5">
                                        <Label htmlFor="payer_reference">{isCrypto ? 'Transaction hash' : 'Transfer reference'}</Label>
                                        <Input
                                            id="payer_reference"
                                            value={form.data.payer_reference}
                                            onChange={(event) => form.setData('payer_reference', event.target.value)}
                                            maxLength={200}
                                            required
                                        />
                                        {form.errors.payer_reference && <p className="text-sm text-rose-600">{form.errors.payer_reference}</p>}
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="payer_note">Note (optional)</Label>
                                        <textarea
                                            id="payer_note"
                                            value={form.data.payer_note}
                                            onChange={(event) => form.setData('payer_note', event.target.value)}
                                            maxLength={1000}
                                            rows={2}
                                            className="border-input w-full rounded-md border bg-transparent px-3 py-2 text-sm"
                                        />
                                    </div>
                                    <div className="flex flex-wrap gap-3">
                                        <Button type="submit" disabled={form.processing}>
                                            {form.processing ? 'Sending…' : payment.status === 'submitted' ? 'Update' : 'I have sent the payment'}
                                        </Button>
                                        {payment.status === 'awaiting' && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                disabled={cancelForm.processing}
                                                onClick={() => {
                                                    if (confirm('Cancel this payment request?')) {
                                                        cancelForm.post(route('billing.payments.cancel', payment.id));
                                                    }
                                                }}
                                            >
                                                Cancel request
                                            </Button>
                                        )}
                                    </div>
                                </form>
                            </CardContent>
                        </Card>
                    )}
                </div>

                <Card className="h-fit lg:col-span-2">
                    <CardHeader>
                        <CardTitle>Summary</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm">
                        <dl className="space-y-2">
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">Plan</dt>
                                <dd className="text-right font-medium">{payment.plan}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">Covers</dt>
                                <dd>{payment.interval === 'annually' ? 'One year' : 'One month'}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">Reference</dt>
                                <dd className="font-mono">{payment.reference}</dd>
                            </div>
                            <div className="flex justify-between border-t pt-3 text-base font-semibold">
                                <dt>Total</dt>
                                <dd>{amount}</dd>
                            </div>
                        </dl>
                        <p className="text-muted-foreground text-xs">Nothing renews automatically. We will remind you before this period ends.</p>
                        {payment.subscription_url && (
                            <Button asChild className="w-full">
                                <Link href={payment.subscription_url}>View subscription</Link>
                            </Button>
                        )}
                        {!open && !payment.subscription_url && (
                            <Button asChild variant="outline" className="w-full">
                                <Link href={route('pricing.show')}>Back to plans</Link>
                            </Button>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
