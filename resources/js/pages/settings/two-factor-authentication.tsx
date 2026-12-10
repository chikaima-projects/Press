import InputError from '@/components/input-error';
import { Panel } from '@/components/member/panel';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Copy, LifeBuoy, ShieldCheck } from 'lucide-react';
import { FormEventHandler } from 'react';

interface TwoFactorAuthenticationProps extends Record<string, unknown> {
    twoFactorQRCode?: string;
    twoFactorSecret?: string;
    twoFactorRecoveryCodes?: string[];
    twoFactorConfirmation?: boolean;
    [key: string]: unknown;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Two-factor sign-in',
        href: '/settings/security',
    },
];

export default function TwoFactorAuthentication() {
    const { data, setData, post, delete: del, processing, reset } = useForm({ code: '' });
    const { errors: { confirmTwoFactorAuthentication = {} } = {} } = usePage().props as {
        errors?: {
            confirmTwoFactorAuthentication?: {
                code?: string;
            };
        };
    };

    const { twoFactorSecret, twoFactorQRCode, twoFactorRecoveryCodes, twoFactorConfirmation } = usePage<TwoFactorAuthenticationProps>().props;
    const twoFactorQRCodeSource =
        typeof twoFactorQRCode === 'string' && twoFactorQRCode.length > 0 ? `data:image/svg+xml;utf8,${encodeURIComponent(twoFactorQRCode)}` : null;

    const twoFactorEnable: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('two-factor.enable'), {
            preserveScroll: true,
            onFinish: () => reset('code'),
        });
    };

    const twoFactorConfirm: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('two-factor.confirm'), {
            preserveScroll: true,
            onFinish: () => reset('code'),
        });
    };

    const twoFactorDisable: FormEventHandler = (e) => {
        e.preventDefault();

        del(route('two-factor.disable'), {
            preserveScroll: true,
        });
    };

    const enabled = Boolean(twoFactorSecret) && Boolean(twoFactorConfirmation);
    const settingUp = Boolean(twoFactorSecret) && !twoFactorConfirmation;

    return (
        <AppLayout
            breadcrumbs={breadcrumbs}
            title="Two-factor sign-in"
            description="A code from your phone as well as your password when you sign in."
        >
            <Head title="Two-factor sign-in" />
            <SettingsLayout>
                <Panel
                    icon={ShieldCheck}
                    tone="rose"
                    title="Authenticator app"
                    description="Works with Google Authenticator, 1Password, Authy and others."
                    actions={
                        <span
                            className={
                                enabled
                                    ? 'rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                    : 'bg-muted text-muted-foreground rounded-full px-2.5 py-1 text-xs font-semibold'
                            }
                        >
                            {enabled ? 'On' : settingUp ? 'Setting up' : 'Off'}
                        </span>
                    }
                >
                    {enabled && (
                        <form onSubmit={twoFactorDisable} className="flex flex-wrap items-center justify-between gap-3">
                            <p className="text-muted-foreground text-sm">Your account asks for a code each time you sign in.</p>
                            <Button variant="outline" className="text-destructive hover:text-destructive" disabled={processing}>
                                Turn off
                            </Button>
                        </form>
                    )}

                    {!twoFactorSecret && (
                        <form onSubmit={twoFactorEnable} className="flex flex-wrap items-center justify-between gap-3">
                            <p className="text-muted-foreground text-sm">Even with your password, nobody can sign in without your phone.</p>
                            <Button disabled={processing}>Turn on</Button>
                            <InputError message={confirmTwoFactorAuthentication.code} />
                        </form>
                    )}

                    {settingUp && (
                        <div className="grid gap-6 md:grid-cols-[auto_minmax(0,1fr)]">
                            {twoFactorQRCodeSource && (
                                <div>
                                    <p className="mb-2 text-sm font-medium">1. Scan this code</p>
                                    <img
                                        src={twoFactorQRCodeSource}
                                        alt="QR code for your authenticator app"
                                        className="size-44 rounded-lg border bg-white p-2"
                                    />
                                </div>
                            )}
                            <form onSubmit={twoFactorConfirm} className="space-y-3">
                                <Label htmlFor="code" className="text-sm font-medium">
                                    2. Enter the 6-digit code it shows
                                </Label>
                                <Input
                                    id="code"
                                    inputMode="numeric"
                                    autoComplete="one-time-code"
                                    value={data.code}
                                    onChange={(e) => setData('code', e.target.value)}
                                    placeholder="123456"
                                    maxLength={6}
                                    className="max-w-40 font-mono tracking-widest"
                                />
                                <InputError message={confirmTwoFactorAuthentication.code} />
                                <Button type="submit" disabled={processing}>
                                    Confirm and turn on
                                </Button>
                            </form>
                        </div>
                    )}
                </Panel>

                {settingUp && twoFactorRecoveryCodes && twoFactorRecoveryCodes.length > 0 && (
                    <Panel
                        icon={LifeBuoy}
                        tone="amber"
                        title="Recovery codes"
                        description="Each works once if you lose your phone. Save them now."
                        actions={
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => navigator.clipboard.writeText(twoFactorRecoveryCodes.join('\n')).catch(() => {})}
                            >
                                <Copy className="size-3.5" aria-hidden="true" /> Copy
                            </Button>
                        }
                    >
                        <ul className="bg-muted/60 grid grid-cols-2 gap-x-6 gap-y-1 rounded-lg p-4 font-mono text-sm sm:grid-cols-4">
                            {twoFactorRecoveryCodes.map((code) => (
                                <li key={code}>{code}</li>
                            ))}
                        </ul>
                    </Panel>
                )}
            </SettingsLayout>
        </AppLayout>
    );
}
