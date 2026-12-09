import PublicLayout from '@/website/public-layout';
import { Link } from '@inertiajs/react';

const MESSAGES: Record<number, { title: string; body: string }> = {
    403: { title: 'Access denied', body: 'You do not have permission to view this page.' },
    404: { title: 'Page not found', body: 'The page you are looking for does not exist or has moved.' },
    429: { title: 'Too many requests', body: 'Please wait a moment and try again.' },
    500: { title: 'Something went wrong', body: 'An unexpected error occurred on our side. Please try again shortly.' },
    503: { title: 'Down for maintenance', body: 'We are making some improvements and will be back soon.' },
};

/** Branded error page. Never shows exception details. */
export default function ErrorPage({ status, document_title }: { status: number; document_title?: string }) {
    const message = MESSAGES[status] ?? MESSAGES[500];

    return (
        <PublicLayout title={document_title ?? message.title}>
            <div className="mx-auto flex max-w-xl flex-col items-center px-6 py-28 text-center">
                <p className="text-site-primary text-sm font-semibold">{status}</p>
                <h1 className="font-site-heading mt-3 text-4xl font-bold tracking-tight">{message.title}</h1>
                <p className="text-site-text-muted mt-4 text-lg">{message.body}</p>
                {status !== 503 && (
                    <Link
                        href="/"
                        className="rounded-site bg-site-primary text-site-primary-contrast mt-10 inline-flex min-h-11 items-center px-5 text-sm font-semibold hover:opacity-90"
                    >
                        Back to the homepage
                    </Link>
                )}
            </div>
        </PublicLayout>
    );
}
