import { Button } from '@/components/ui/button';
import PublicLayout from '@/website/public-layout';
import { Link } from '@inertiajs/react';
import { Crown } from 'lucide-react';

interface Props {
    title: string;
    summary: string | null;
    plans: { id: number; name: string; description: string | null }[];
    any_plan: boolean;
    signed_in: boolean;
    login_url: string | null;
    pricing_url: string | null;
    document_title: string;
}

/** Shown instead of a page or post locked to subscription plans. */
export default function WebsiteLocked({ title, summary, plans, any_plan, signed_in, login_url, pricing_url, document_title }: Props) {
    const planNames = plans.map((plan) => plan.name);
    const needs = any_plan
        ? 'an active subscription'
        : planNames.length === 1
          ? `the ${planNames[0]} plan`
          : `one of these plans: ${planNames.slice(0, -1).join(', ')} or ${planNames[planNames.length - 1]}`;

    return (
        <PublicLayout title={document_title}>
            <div className="max-w-site-content mx-auto flex flex-col items-center px-6 py-24 text-center">
                <span className="bg-site-muted text-site-primary mb-6 inline-flex size-14 items-center justify-center rounded-full">
                    <Crown className="size-6" aria-hidden="true" />
                </span>
                <p className="text-site-primary text-sm font-semibold tracking-wide uppercase">Members only</p>
                <h1 className="font-site-heading mt-2 text-3xl font-bold tracking-tight text-balance">{title}</h1>
                {summary && <p className="text-site-text-muted mt-4 text-lg">{summary}</p>}
                <p className="text-site-text-muted mt-6">
                    {signed_in ? `Your account does not include this yet. It needs ${needs}.` : `This is available with ${needs}.`}
                </p>

                {!any_plan && plans.length > 0 && (
                    <ul className="mt-8 grid w-full gap-3 text-left sm:grid-cols-2">
                        {plans.map((plan) => (
                            <li key={plan.id} className="site-card">
                                <p className="font-semibold">{plan.name}</p>
                                {plan.description && <p className="text-site-text-muted mt-1 text-sm">{plan.description}</p>}
                            </li>
                        ))}
                    </ul>
                )}

                <div className="mt-8 flex flex-wrap justify-center gap-3">
                    {pricing_url && (
                        <Button asChild size="lg" className="rounded-site-button">
                            <a href={pricing_url}>{signed_in ? 'Upgrade your plan' : 'See plans'}</a>
                        </Button>
                    )}
                    {!signed_in && login_url && (
                        <Button asChild size="lg" variant="outline" className="rounded-site-button">
                            <Link href={login_url}>Log in</Link>
                        </Button>
                    )}
                </div>
            </div>
        </PublicLayout>
    );
}
