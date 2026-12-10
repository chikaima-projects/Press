import { cn } from '@/lib/utils';
import { Mail, MapPin, Phone, type LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { BlockShell } from '../block-shell';
import { FOCUS_RING } from '../links';
import { BlockIntro } from './intro';
import type { BlockProps } from './types';

function Row({ icon: Icon, label, children }: { icon: LucideIcon; label: string; children: ReactNode }) {
    // A <dl> group may only hold <dt> and <dd>, so the icon sits inside the <dt>, positioned beside both.
    return (
        <div className="relative min-h-11 ps-15">
            <dt className="text-site-text-muted text-sm">
                <span className="rounded-site bg-site-primary/10 text-site-primary absolute start-0 top-0 inline-flex size-11 items-center justify-center">
                    <Icon className="size-5" aria-hidden="true" />
                </span>
                {label}
            </dt>
            <dd className="mt-0.5 font-medium">{children}</dd>
        </div>
    );
}

const LINK = cn('hover:text-site-primary rounded-sm hover:underline', FOCUS_RING);

export default function ContactDetailsBlock({ block, nested }: BlockProps<'contact_details'>) {
    const { heading, intro, email, phone, address, map_url } = block.data;

    return (
        <BlockShell settings={block.settings} nested={nested}>
            <BlockIntro heading={heading} intro={intro} centered={block.settings.alignment === 'center'} />
            <dl className="grid gap-6 text-left sm:grid-cols-2 lg:grid-cols-3">
                {email && (
                    <Row icon={Mail} label="E-mail">
                        <a href={`mailto:${email}`} className={LINK}>
                            {email}
                        </a>
                    </Row>
                )}
                {phone && (
                    <Row icon={Phone} label="Phone">
                        <a href={`tel:${phone.replace(/[^0-9+]/g, '')}`} className={LINK}>
                            {phone}
                        </a>
                    </Row>
                )}
                {address && (
                    <Row icon={MapPin} label="Address">
                        <address className="whitespace-pre-line not-italic">{address}</address>
                    </Row>
                )}
            </dl>
            {map_url && (
                <a
                    href={map_url}
                    target="_blank"
                    rel="noopener"
                    className={cn('text-site-primary mt-6 inline-flex items-center gap-1 text-sm font-semibold hover:underline', FOCUS_RING)}
                >
                    <MapPin className="size-4" aria-hidden="true" />
                    View on a map<span className="sr-only"> (opens in a new tab)</span>
                </a>
            )}
        </BlockShell>
    );
}
