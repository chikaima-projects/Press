import { SmartLink } from '@/website/links';
import PublicLayout from '@/website/public-layout';

type ErrorContent = {
    heading: string;
    message: string;
    button_label: string | null;
    button_url: string | null;
};

/** Used only if the server sends no text. The real words are edited under Components › Error pages. */
const FALLBACK: ErrorContent = {
    heading: 'Something went wrong',
    message: 'An unexpected error occurred on our side. Please try again shortly.',
    button_label: 'Back to the homepage',
    button_url: '/',
};

/** Branded error page. Never shows exception details. */
export default function ErrorPage({ status, content, document_title }: { status: number; content?: ErrorContent; document_title?: string }) {
    const page = content ?? FALLBACK;

    return (
        <PublicLayout title={document_title ?? page.heading}>
            <div className="mx-auto flex max-w-xl flex-col items-center px-6 py-28 text-center">
                <p className="text-site-primary text-sm font-semibold">{status}</p>
                <h1 className="font-site-heading mt-3 text-4xl font-bold tracking-tight">{page.heading}</h1>
                <p className="text-site-text-muted mt-4 text-lg whitespace-pre-line">{page.message}</p>
                {page.button_label && page.button_url && (
                    <SmartLink
                        href={page.button_url}
                        className="rounded-site bg-site-primary text-site-primary-contrast mt-10 inline-flex min-h-11 items-center px-5 text-sm font-semibold hover:opacity-90"
                    >
                        {page.button_label}
                    </SmartLink>
                )}
            </div>
        </PublicLayout>
    );
}
