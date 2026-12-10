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
                'bg-card rounded-xl border shadow-xs',
                variant === 'danger' ? 'border-red-200 dark:border-red-500/30' : 'border-border',
                className,
            )}
        >
            {(title || actions) && (
                <header className="flex items-center gap-3 border-b px-5 py-3.5">
                    {Icon && (
                        <span
                            className={cn(
                                'flex size-8 shrink-0 items-center justify-center rounded-lg',
                                variant === 'danger' ? TONES.rose : TONES[tone],
                            )}
                        >
                            <Icon className="size-4" aria-hidden="true" />
                        </span>
                    )}
                    <div className="min-w-0 flex-1">
                        {title && <h2 className="truncate text-[15px] font-semibold">{title}</h2>}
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
