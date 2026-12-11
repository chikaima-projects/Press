import { TONES, type Tone } from '@/components/member/tones';
import { cn } from '@/lib/utils';
import { type LucideIcon } from 'lucide-react';
import { type ReactNode } from 'react';

interface PanelProps {
    title?: string;
    description?: string;
    icon?: LucideIcon;
    tone?: Tone;
    /** Buttons or links shown on the right of the title. */
    actions?: ReactNode;
    /** "danger" outlines the panel in red, for actions that cannot be undone. */
    variant?: 'default' | 'danger';
    className?: string;
    bodyClassName?: string;
    children?: ReactNode;
}

/** A white card with a one-line header: the building block of every member page. */
export function Panel({
    title,
    description,
    icon: Icon,
    tone = 'indigo',
    actions,
    variant = 'default',
    className,
    bodyClassName,
    children,
}: PanelProps) {
    return (
        <section
            className={cn(
                'bg-card overflow-hidden rounded-2xl border shadow-sm shadow-black/[0.03]',
                variant === 'danger' ? 'border-red-200 dark:border-red-500/30' : 'border-border/80',
                className,
            )}
        >
            {(title || actions) && (
                <header
                    className={cn(
                        'flex items-center gap-3 border-b px-5 py-4',
                        variant === 'danger' ? 'bg-red-50/50 dark:bg-red-500/[0.06]' : 'from-muted/50 bg-gradient-to-b to-transparent',
                    )}
                >
                    {Icon && (
                        <span
                            className={cn(
                                'flex size-9 shrink-0 items-center justify-center rounded-xl ring-1 ring-black/[0.04] ring-inset dark:ring-white/10',
                                variant === 'danger' ? TONES.rose : TONES[tone],
                            )}
                        >
                            <Icon className="size-4" aria-hidden="true" />
                        </span>
                    )}
                    <div className="min-w-0 flex-1">
                        {title && <h2 className="truncate text-[15px] font-semibold tracking-tight">{title}</h2>}
                        {description && <p className="text-muted-foreground truncate text-sm">{description}</p>}
                    </div>
                    {actions && <div className="flex shrink-0 items-center gap-2">{actions}</div>}
                </header>
            )}
            {children !== undefined && <div className={cn('p-5', bodyClassName)}>{children}</div>}
        </section>
    );
}

/** A label above a value, for short facts inside panels. */
export function Fact({ label, children, className }: { label: string; children: ReactNode; className?: string }) {
    return (
        <div className={className}>
            <p className="text-muted-foreground text-xs font-medium">{label}</p>
            <div className="mt-0.5 text-sm font-medium">{children}</div>
        </div>
    );
}

/** A friendly "nothing here yet" block, with an optional next step. */
export function EmptyState({
    icon: Icon,
    tone = 'indigo',
    title,
    children,
    action,
    className,
}: {
    icon: LucideIcon;
    tone?: Tone;
    title: string;
    children?: ReactNode;
    action?: ReactNode;
    className?: string;
}) {
    return (
        <div className={cn('bg-card relative overflow-hidden rounded-2xl border border-dashed px-6 py-12 text-center', className)}>
            <div
                aria-hidden="true"
                className="from-primary/[0.06] pointer-events-none absolute inset-x-0 top-0 h-32 bg-gradient-to-b to-transparent"
            />
            <span className={cn('relative mx-auto flex size-12 items-center justify-center rounded-2xl ring-8 ring-current/5', TONES[tone])}>
                <Icon className="size-6" aria-hidden="true" />
            </span>
            <h3 className="relative mt-4 text-base font-semibold tracking-tight">{title}</h3>
            {children && <div className="text-muted-foreground relative mx-auto mt-1.5 max-w-sm text-sm">{children}</div>}
            {action && <div className="relative mt-5 flex justify-center gap-2">{action}</div>}
        </div>
    );
}
