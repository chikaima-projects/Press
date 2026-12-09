import { cn } from '@/lib/utils';
import { FOCUS_RING } from '@/website/links';
import PublicLayout from '@/website/public-layout';
import { router } from '@inertiajs/react';
import { useState } from 'react';

export default function WebsiteNewsletter({
    title,
    message,
    unsubscribe_url,
    document_title,
}: {
    title: string;
    message: string;
    unsubscribe_url: string | null;
    document_title: string;
}) {
    const [processing, setProcessing] = useState(false);

    return (
        <PublicLayout title={document_title}>
            <div className="max-w-site-content py-site-section mx-auto px-6 text-center">
                <h1 className="font-site-heading text-4xl font-bold tracking-tight">{title}</h1>
                <p className="text-site-text-muted mt-4 text-lg">{message}</p>
                {unsubscribe_url && (
                    <button
                        type="button"
                        disabled={processing}
                        onClick={() => router.post(unsubscribe_url, {}, { onStart: () => setProcessing(true), onFinish: () => setProcessing(false) })}
                        className={cn(
                            'bg-site-primary text-site-primary-contrast mt-8 inline-flex items-center rounded-[var(--site-button-radius)] px-5 py-3 text-sm font-semibold shadow-sm hover:opacity-90 disabled:opacity-60',
                            FOCUS_RING,
                        )}
                    >
                        Unsubscribe
                    </button>
                )}
            </div>
        </PublicLayout>
    );
}
