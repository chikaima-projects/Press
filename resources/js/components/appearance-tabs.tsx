import { TONES, type Tone } from '@/components/member/tones';
import { Appearance, useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import { Check, LucideIcon, Monitor, Moon, Sun } from 'lucide-react';
import { HTMLAttributes } from 'react';

const OPTIONS: { value: Appearance; icon: LucideIcon; label: string; help: string; tone: Tone }[] = [
    { value: 'light', icon: Sun, label: 'Light', help: 'Always light', tone: 'amber' },
    { value: 'dark', icon: Moon, label: 'Dark', help: 'Always dark', tone: 'indigo' },
    { value: 'system', icon: Monitor, label: 'System', help: 'Follows your device', tone: 'sky' },
];

/** Light, dark or system theme, as three coloured choices. */
export default function AppearanceToggleTab({ className = '', ...props }: HTMLAttributes<HTMLDivElement>) {
    const { appearance, updateAppearance } = useAppearance();

    return (
        <div role="group" aria-label="Theme" className={cn('grid gap-3 sm:grid-cols-3', className)} {...props}>
            {OPTIONS.map(({ value, icon: Icon, label, help, tone }) => {
                const selected = appearance === value;

                return (
                    <button
                        key={value}
                        type="button"
                        aria-pressed={selected}
                        onClick={() => updateAppearance(value)}
                        className={cn(
                            'relative flex items-center gap-3 rounded-lg border p-3 text-left transition-colors',
                            selected
                                ? 'border-fuchsia-300 bg-fuchsia-50/60 ring-1 ring-fuchsia-300 dark:border-fuchsia-500/50 dark:bg-fuchsia-500/10 dark:ring-fuchsia-500/50'
                                : 'hover:bg-muted/60',
                        )}
                    >
                        <span className={cn('flex size-9 shrink-0 items-center justify-center rounded-lg', TONES[tone])}>
                            <Icon className="size-[18px]" aria-hidden="true" />
                        </span>
                        <span className="min-w-0">
                            <span className="block text-sm font-semibold">{label}</span>
                            <span className="text-muted-foreground block text-xs">{help}</span>
                        </span>
                        {selected && <Check className="ml-auto size-4 text-fuchsia-600 dark:text-fuchsia-300" aria-hidden="true" />}
                    </button>
                );
            })}
        </div>
    );
}
