import { cn } from '@/lib/utils';
import type { SharedData } from '@/types';
import type { Weekday } from '@/types/website';
import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { BlockHeading, BlockShell } from '../block-shell';
import type { BlockProps } from './types';

const DAY_NAMES: Record<Weekday, string> = {
    monday: 'Monday',
    tuesday: 'Tuesday',
    wednesday: 'Wednesday',
    thursday: 'Thursday',
    friday: 'Friday',
    saturday: 'Saturday',
    sunday: 'Sunday',
};

/** Today's weekday and the time as HH:MM in the site's time zone. */
function now(timeZone: string): { day: Weekday; time: string } {
    const parts = (zone: string) =>
        new Intl.DateTimeFormat('en-GB', { timeZone: zone, weekday: 'long', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(
            new Date(),
        );

    let found;
    try {
        found = parts(timeZone);
    } catch {
        found = parts('UTC');
    }

    const get = (type: string) => found.find((part) => part.type === type)?.value ?? '';

    return { day: get('weekday').toLowerCase() as Weekday, time: `${get('hour')}:${get('minute')}` };
}

export default function OpeningHoursBlock({ block, nested }: BlockProps<'opening_hours'>) {
    const { heading, note, days } = block.data;
    const { site } = usePage<SharedData>().props;
    const timeZone = site?.timezone || 'UTC';
    // Worked out after loading, so the server-rendered page never guesses the day.
    const [today, setToday] = useState<{ day: Weekday; time: string } | null>(null);

    useEffect(() => setToday(now(timeZone)), [timeZone]);

    const current = today ? days.find((day) => day.day === today.day) : null;
    const open = !!(
        today &&
        current &&
        !current.closed &&
        current.opens &&
        current.closes &&
        today.time >= current.opens &&
        today.time < current.closes
    );

    return (
        <BlockShell settings={block.settings} nested={nested} defaultWidth="narrow">
            <div className="flex flex-wrap items-baseline justify-between gap-3">
                {heading && <BlockHeading className="mb-6">{heading}</BlockHeading>}
                {today && current && (
                    <p
                        className={cn(
                            'mb-6 inline-flex items-center gap-2 rounded-full px-3 py-1 text-sm font-semibold',
                            open ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'bg-site-muted text-site-text-muted',
                        )}
                    >
                        <span className={cn('size-2 rounded-full', open ? 'bg-emerald-500' : 'bg-current')} aria-hidden="true" />
                        {open ? 'Open now' : 'Closed now'}
                    </p>
                )}
            </div>
            <table className="w-full text-left">
                <caption className="sr-only">{heading || 'Opening hours'}</caption>
                <tbody>
                    {days.map((day) => {
                        const isToday = today?.day === day.day;

                        return (
                            <tr
                                key={day.day}
                                className={cn('border-site-border border-b last:border-0', isToday && 'bg-site-primary/5 font-semibold')}
                                aria-current={isToday ? 'date' : undefined}
                            >
                                <th scope="row" className="py-3 pr-4 pl-2 font-medium">
                                    {DAY_NAMES[day.day]}
                                    {isToday && <span className="text-site-primary ml-2 text-xs font-semibold uppercase">Today</span>}
                                </th>
                                <td className={cn('py-3 pr-2 text-right tabular-nums', day.closed && 'text-site-text-muted')}>
                                    {day.closed ? 'Closed' : `${day.opens} – ${day.closes}`}
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
            </table>
            {note && <p className="text-site-text-muted mt-4 text-sm">{note}</p>}
        </BlockShell>
    );
}
