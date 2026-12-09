import AppLogoIcon from '@/components/app-logo-icon';
import { useAppearance } from '@/hooks/use-appearance';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ArrowUpRight,
    Check,
    Copy,
    CreditCard,
    GripVertical,
    type LucideIcon,
    MessageSquareText,
    Moon,
    Newspaper,
    Pencil,
    Search,
    ShieldCheck,
    Sun,
    Zap,
} from 'lucide-react';
import { type ReactNode, useEffect, useState } from 'react';

/**
 * Starter homepage shown by every fresh install until an administrator
 * chooses a published page as the homepage. The copy is deliberately
 * neutral so it suits any kind of site.
 */

const FOCUS_RING =
    'focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 focus-visible:outline-none dark:focus-visible:ring-offset-slate-950';

function PrimaryButton({ href, children }: { href: string; children: ReactNode }) {
    return (
        <Link
            href={href}
            className={`inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 ${FOCUS_RING}`}
        >
            {children}
            <ArrowRight className="size-4" aria-hidden="true" />
        </Link>
    );
}

function SecondaryButton({ href, children }: { href: string; children: ReactNode }) {
    return (
        <a
            href={href}
            className={`inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-800 transition hover:border-slate-400 hover:bg-slate-50 dark:border-white/15 dark:bg-white/5 dark:text-white dark:hover:bg-white/10 ${FOCUS_RING}`}
        >
            {children}
        </a>
    );
}

function Eyebrow({ children }: { children: ReactNode }) {
    return (
        <p className="inline-flex items-center gap-2 text-sm font-semibold text-indigo-600 dark:text-indigo-400">
            <span className="size-1.5 rounded-full bg-lime-500" aria-hidden="true" />
            {children}
        </p>
    );
}

function ThemeToggle() {
    const { appearance, updateAppearance } = useAppearance();
    const [isDark, setIsDark] = useState(false);

    useEffect(() => {
        setIsDark(document.documentElement.classList.contains('dark'));
    }, [appearance]);

    return (
        <button
            type="button"
            onClick={() => updateAppearance(isDark ? 'light' : 'dark')}
            className={`inline-flex size-10 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white ${FOCUS_RING}`}
            aria-label={isDark ? 'Switch to light mode' : 'Switch to dark mode'}
        >
            {isDark ? <Sun className="size-5" /> : <Moon className="size-5" />}
        </button>
    );
}

/** Small label pinned to the edge of a block in the hero illustration. */
function BlockTag({ children }: { children: ReactNode }) {
    return (
        <span className="absolute -top-2.5 left-3 rounded bg-slate-900 px-1.5 py-0.5 font-mono text-[10px] font-medium text-white dark:bg-white dark:text-slate-900">
            {children}
        </span>
    );
}

/** Illustration: a page assembled from blocks, one of them selected for editing. */
function BlockCanvas({ url }: { url: string }) {
    return (
        <div aria-hidden="true" className="relative">
            <div className="absolute -inset-4 -z-10 rounded-3xl bg-indigo-100/70 blur-2xl dark:bg-indigo-500/10" />
            <div className="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/10 dark:border-white/10 dark:bg-slate-900">
                <div className="flex items-center gap-3 border-b border-slate-200 bg-slate-50 px-4 py-3 dark:border-white/10 dark:bg-slate-800/60">
                    <div className="flex gap-1.5">
                        <span className="size-2.5 rounded-full bg-slate-300 dark:bg-white/20" />
                        <span className="size-2.5 rounded-full bg-slate-300 dark:bg-white/20" />
                        <span className="size-2.5 rounded-full bg-slate-300 dark:bg-white/20" />
                    </div>
                    <div className="flex-1 truncate rounded-md bg-white px-3 py-1 text-center text-xs text-slate-500 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-400 dark:ring-white/10">
                        {url}
                    </div>
                </div>

                <div className="space-y-5 p-5">
                    <div className="relative rounded-lg bg-indigo-50 p-5 dark:bg-indigo-500/10">
                        <BlockTag>Hero</BlockTag>
                        <div className="h-3 w-2/3 rounded-full bg-indigo-600 dark:bg-indigo-400" />
                        <div className="mt-2.5 h-2 w-1/2 rounded-full bg-indigo-200 dark:bg-indigo-400/30" />
                        <div className="mt-4 h-6 w-20 rounded-md bg-indigo-600 dark:bg-indigo-400" />
                    </div>

                    <div className="relative rounded-lg p-1 ring-2 ring-indigo-500 ring-offset-4 ring-offset-white dark:ring-offset-slate-900">
                        <BlockTag>Columns</BlockTag>
                        <div className="absolute -top-4 right-2 flex items-center gap-0.5 rounded-md bg-slate-900 p-1 text-white shadow-lg dark:bg-white dark:text-slate-900">
                            <GripVertical className="size-3.5" />
                            <Pencil className="size-3.5" />
                            <Copy className="size-3.5" />
                        </div>
                        <div className="grid grid-cols-3 gap-3">
                            {[0, 1, 2].map((column) => (
                                <div key={column} className="rounded-lg border border-slate-200 p-3 dark:border-white/10">
                                    <div className="size-5 rounded bg-lime-300 dark:bg-lime-400/70" />
                                    <div className="mt-3 h-2 w-4/5 rounded-full bg-slate-300 dark:bg-white/20" />
                                    <div className="mt-1.5 h-2 w-3/5 rounded-full bg-slate-200 dark:bg-white/10" />
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="relative grid grid-cols-5 gap-4 rounded-lg border border-dashed border-slate-300 p-4 dark:border-white/15">
                        <BlockTag>Media</BlockTag>
                        <div className="col-span-2 h-20 rounded-md bg-[repeating-linear-gradient(45deg,var(--color-slate-100)_0_8px,var(--color-slate-200)_8px_16px)] dark:bg-[repeating-linear-gradient(45deg,rgb(255_255_255/0.04)_0_8px,rgb(255_255_255/0.08)_8px_16px)]" />
                        <div className="col-span-3 space-y-2 pt-1">
                            <div className="h-2.5 w-3/4 rounded-full bg-slate-300 dark:bg-white/20" />
                            <div className="h-2 w-full rounded-full bg-slate-200 dark:bg-white/10" />
                            <div className="h-2 w-5/6 rounded-full bg-slate-200 dark:bg-white/10" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}

type Capability = { icon: LucideIcon; title: string; body: string; enabled?: boolean };

export default function Welcome() {
    const { auth, features, site } = usePage<SharedData>().props;
    const siteName = site?.name || 'Chikaima Press';
    const description = site?.description || 'A flexible website for businesses, portfolios, products and personal brands.';
    const siteUrl = (site?.url || 'yoursite.com').replace(/^https?:\/\//, '');
    const year = new Date().getFullYear();

    // Glide to in-page sections (About, Services, ...) instead of jumping.
    // Scoped to this page so Inertia's scroll reset elsewhere stays instant,
    // and skipped for visitors who prefer reduced motion.
    useEffect(() => {
        const root = document.documentElement;
        root.classList.add('motion-safe:scroll-smooth');

        return () => root.classList.remove('motion-safe:scroll-smooth');
    }, []);

    const startHref = auth.user ? route('dashboard') : features.registration ? route('register') : route('login');
    const startLabel = auth.user ? 'Go to dashboard' : 'Get started';

    // Optional modules first, then always-true qualities to fill the grid.
    const capabilities: Capability[] = [
        { icon: Newspaper, title: 'News and stories', body: 'Updates, announcements and articles, organised by topic.', enabled: features.blog },
        {
            icon: MessageSquareText,
            title: 'Easy to reach',
            body: 'Contact forms that bring enquiries straight to you.',
            enabled: features.contact_forms,
        },
        { icon: CreditCard, title: 'Plans and memberships', body: 'Subscriptions and paid plans with secure checkout.', enabled: features.billing },
        { icon: Search, title: 'Easy to find', body: 'Site search and search-engine-friendly pages.', enabled: features.public_search },
        { icon: Zap, title: 'Quick to load', body: 'Lightweight pages that stay fast on any connection.' },
        { icon: ShieldCheck, title: 'Safe by default', body: 'Protected accounts and careful handling of every upload.' },
    ].filter((capability) => capability.enabled !== false);
    const [first, second, third] = capabilities;

    const uses = [
        { title: 'Businesses and services', body: 'Explain what you offer, introduce your team and take enquiries.' },
        { title: 'Studios and creatives', body: 'Show your portfolio with galleries and project stories.' },
        { title: 'Products and memberships', body: 'Launch something new and offer plans to your community.' },
        { title: 'Personal sites', body: 'Share your story, your writing and the work you care about.' },
    ];

    const navLinks = [
        { href: '#about', label: 'About' },
        { href: '#services', label: 'Services' },
        { href: '#uses', label: 'Who it is for' },
        { href: '#contact', label: 'Contact' },
    ];

    return (
        <>
            <Head title="Welcome">
                <meta name="description" content={description} />
            </Head>

            <div className="min-h-screen bg-white font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-white">
                <a
                    href="#main"
                    className="sr-only rounded-lg bg-slate-900 px-4 py-2 text-sm text-white focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50"
                >
                    Skip to content
                </a>

                <header className="sticky top-0 z-40 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-white/10 dark:bg-slate-950/90">
                    <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-6">
                        <Link href={route('home')} className={`flex items-center gap-2.5 rounded-lg ${FOCUS_RING}`}>
                            <AppLogoIcon className="size-8 rounded-lg object-contain" alt="" />
                            <span className="font-bold tracking-tight">{siteName}</span>
                        </Link>

                        <nav aria-label="Main" className="hidden items-center gap-7 text-sm font-medium text-slate-600 md:flex dark:text-slate-300">
                            {navLinks.map((link) => (
                                <a key={link.href} href={link.href} className="transition hover:text-slate-900 dark:hover:text-white">
                                    {link.label}
                                </a>
                            ))}
                        </nav>

                        <div className="flex items-center gap-1.5">
                            {features.dark_mode && <ThemeToggle />}
                            {auth.can_access_admin && (
                                <a
                                    href="/admin"
                                    className={`hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:text-slate-900 sm:inline-flex dark:text-slate-300 dark:hover:text-white ${FOCUS_RING}`}
                                >
                                    Admin
                                </a>
                            )}
                            {!auth.user && (
                                <Link
                                    href={route('login')}
                                    className={`hidden rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:text-slate-900 sm:inline-flex dark:text-slate-300 dark:hover:text-white ${FOCUS_RING}`}
                                >
                                    Log in
                                </Link>
                            )}
                            <Link
                                href={startHref}
                                className={`rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-700 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200 ${FOCUS_RING}`}
                            >
                                {auth.user ? 'Dashboard' : 'Get started'}
                            </Link>
                        </div>
                    </div>
                </header>

                <main id="main">
                    {/* Hero */}
                    <section className="relative overflow-hidden">
                        <div className="relative mx-auto grid max-w-6xl items-center gap-14 px-6 pt-16 pb-20 lg:grid-cols-2 lg:pt-24 lg:pb-28">
                            <div>
                                <Eyebrow>Welcome to {siteName}</Eyebrow>
                                <h1 className="isolate mt-5 text-4xl leading-[1.08] font-extrabold tracking-tight sm:text-5xl lg:text-6xl">
                                    A home for{' '}
                                    <span className="relative whitespace-nowrap">
                                        <span
                                            aria-hidden="true"
                                            className="absolute inset-x-0 bottom-1 -z-10 h-4 -rotate-1 rounded-sm bg-lime-300 sm:h-5 dark:bg-lime-400/40"
                                        />
                                        everything
                                    </span>{' '}
                                    you are building.
                                </h1>
                                <p className="mt-6 max-w-xl text-lg leading-relaxed text-slate-600 dark:text-slate-300">{description}</p>
                                <div className="mt-9 flex flex-wrap gap-3">
                                    <PrimaryButton href={startHref}>{startLabel}</PrimaryButton>
                                    <SecondaryButton href="#about">Learn more</SecondaryButton>
                                </div>
                            </div>
                            <BlockCanvas url={siteUrl} />
                        </div>
                    </section>

                    {/* Audience strip */}
                    <section aria-label="Made for" className="border-y border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-white/[0.03]">
                        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-center gap-x-8 gap-y-3 px-6 py-6 text-sm font-semibold text-slate-500 dark:text-slate-400">
                            <span className="text-slate-900 dark:text-white">Made for</span>
                            {['Businesses', 'Studios', 'Creators', 'Startups', 'Nonprofits', 'Professionals'].map((audience) => (
                                <span key={audience}>{audience}</span>
                            ))}
                        </div>
                    </section>

                    {/* About */}
                    <section id="about" className="scroll-mt-16 px-6 py-20 sm:py-28">
                        <div className="mx-auto grid max-w-6xl gap-12 lg:grid-cols-[1.1fr_1fr] lg:gap-20">
                            <div>
                                <Eyebrow>About</Eyebrow>
                                <h2 className="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Who we are</h2>
                                <p className="mt-5 text-lg leading-relaxed text-slate-600 dark:text-slate-300">
                                    We bring ideas to life with care and a clear focus on the people we serve. Whatever brought you here, we want your
                                    visit to be simple, useful and enjoyable.
                                </p>
                                <p className="mt-4 leading-relaxed text-slate-600 dark:text-slate-400">
                                    This is the starting point for {siteName}. Over time it will fill with our story, our work and the ways you can
                                    get involved.
                                </p>
                            </div>
                            <ul className="space-y-4 self-center">
                                {[
                                    { title: 'Clear and honest', body: 'Plain answers, no jargon and nothing hidden.' },
                                    { title: 'Built to last', body: 'Thoughtful work we are proud to stand behind.' },
                                    { title: 'People first', body: 'Every decision starts with the people it is for.' },
                                ].map((value) => (
                                    <li key={value.title} className="flex gap-4 rounded-xl border border-slate-200 p-5 dark:border-white/10">
                                        <span className="mt-0.5 inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-lime-300 text-slate-900">
                                            <Check className="size-4" aria-hidden="true" />
                                        </span>
                                        <span>
                                            <span className="block font-bold">{value.title}</span>
                                            <span className="text-slate-600 dark:text-slate-400">{value.body}</span>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </section>

                    {/* Services: bento grid */}
                    <section id="services" className="scroll-mt-16 bg-slate-50 px-6 py-20 sm:py-28 dark:bg-white/[0.03]">
                        <div className="mx-auto max-w-6xl">
                            <div className="max-w-2xl">
                                <Eyebrow>Services</Eyebrow>
                                <h2 className="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Everything in one place</h2>
                                <p className="mt-4 text-lg text-slate-600 dark:text-slate-300">
                                    What you offer, what you have made and how people can reach you, together on one site.
                                </p>
                            </div>

                            <div className="mt-12 grid gap-5 lg:grid-cols-3 lg:grid-rows-[auto_auto]">
                                <article className="rounded-2xl border border-slate-200 bg-white p-8 lg:col-span-2 dark:border-white/10 dark:bg-slate-900">
                                    <h3 className="text-xl font-bold">Pages that fit what you do</h3>
                                    <p className="mt-2 max-w-lg text-slate-600 dark:text-slate-400">
                                        Home, about, services and landing pages, each assembled from sections designed to work together.
                                    </p>
                                    <div aria-hidden="true" className="mt-8 flex flex-wrap gap-2">
                                        {['Hero', 'Text', 'Image', 'Columns', 'Gallery', 'Call to action', 'Contact'].map((block, index) => (
                                            <span
                                                key={block}
                                                className={`rounded-md border px-3 py-1.5 font-mono text-xs ${
                                                    index === 3
                                                        ? 'border-indigo-500 bg-indigo-600 text-white'
                                                        : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300'
                                                }`}
                                            >
                                                {block}
                                            </span>
                                        ))}
                                    </div>
                                </article>

                                <article className="flex flex-col overflow-hidden rounded-2xl bg-indigo-600 p-8 text-white lg:row-span-2">
                                    <h3 className="text-xl font-bold">Right on every screen</h3>
                                    <p className="mt-2 text-indigo-100">Phones, tablets and desktops all get a layout made for them.</p>
                                    <div
                                        aria-hidden="true"
                                        className="mx-auto mt-10 w-40 flex-1 rounded-t-[2rem] border-4 border-b-0 border-indigo-300/60 bg-indigo-500/40 p-3 pt-6"
                                    >
                                        <div className="h-2.5 w-3/4 rounded-full bg-white" />
                                        <div className="mt-2 h-2 w-1/2 rounded-full bg-indigo-200/70" />
                                        <div className="mt-4 h-16 rounded-lg bg-lime-300/90" />
                                        <div className="mt-3 space-y-1.5">
                                            <div className="h-2 rounded-full bg-indigo-200/60" />
                                            <div className="h-2 w-5/6 rounded-full bg-indigo-200/60" />
                                            <div className="h-2 w-4/6 rounded-full bg-indigo-200/60" />
                                        </div>
                                    </div>
                                </article>

                                {[first, second]
                                    .filter((capability): capability is Capability => capability !== undefined)
                                    .map(({ icon: Icon, title, body }) => (
                                        <article
                                            key={title}
                                            className="rounded-2xl border border-slate-200 bg-white p-7 dark:border-white/10 dark:bg-slate-900"
                                        >
                                            <Icon className="size-6 text-indigo-600 dark:text-indigo-400" aria-hidden="true" />
                                            <h3 className="mt-4 text-lg font-bold">{title}</h3>
                                            <p className="mt-1.5 text-slate-600 dark:text-slate-400">{body}</p>
                                        </article>
                                    ))}
                            </div>

                            {third && (
                                <article className="mt-5 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-7 sm:flex-row sm:items-center dark:border-white/10 dark:bg-slate-900">
                                    <third.icon className="size-6 shrink-0 text-indigo-600 dark:text-indigo-400" aria-hidden="true" />
                                    <div>
                                        <h3 className="text-lg font-bold">{third.title}</h3>
                                        <p className="text-slate-600 dark:text-slate-400">{third.body}</p>
                                    </div>
                                </article>
                            )}
                        </div>
                    </section>

                    {/* Who it is for */}
                    <section id="uses" className="scroll-mt-16 px-6 py-20 sm:py-28">
                        <div className="mx-auto grid max-w-6xl gap-12 lg:grid-cols-[1fr_1.3fr] lg:gap-20">
                            <div>
                                <Eyebrow>Who it is for</Eyebrow>
                                <h2 className="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">One site, many uses</h2>
                                <p className="mt-4 text-lg leading-relaxed text-slate-600 dark:text-slate-300">
                                    Start with what you need today and add more as you grow. Everything stays in one place.
                                </p>
                                <div className="mt-8">
                                    <PrimaryButton href={startHref}>{startLabel}</PrimaryButton>
                                </div>
                            </div>
                            <ol className="divide-y divide-slate-200 border-y border-slate-200 dark:divide-white/10 dark:border-white/10">
                                {uses.map((use, index) => (
                                    <li key={use.title} className="flex gap-6 py-6">
                                        <span className="font-mono text-sm font-semibold text-indigo-600 dark:text-indigo-400">
                                            {String(index + 1).padStart(2, '0')}
                                        </span>
                                        <span>
                                            <span className="block text-lg font-bold">{use.title}</span>
                                            <span className="text-slate-600 dark:text-slate-400">{use.body}</span>
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </section>

                    {/* Contact / call to action */}
                    <section id="contact" className="scroll-mt-16 px-6 pb-20 sm:pb-28">
                        <div className="relative mx-auto max-w-6xl overflow-hidden rounded-2xl bg-slate-900 px-8 py-14 text-white sm:px-14 dark:bg-slate-900 dark:ring-1 dark:ring-white/10">
                            <div
                                aria-hidden="true"
                                className="absolute inset-0 bg-[linear-gradient(to_right,rgb(255_255_255/0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgb(255_255_255/0.06)_1px,transparent_1px)] [mask-image:linear-gradient(to_left,black,transparent_70%)] bg-[size:44px_44px]"
                            />
                            <div className="relative flex flex-col gap-8 md:flex-row md:items-center md:justify-between">
                                <div className="max-w-xl">
                                    <h2 className="text-3xl font-extrabold tracking-tight sm:text-4xl">
                                        Ready when you are<span className="text-lime-400">.</span>
                                    </h2>
                                    <p className="mt-3 text-lg text-slate-300">
                                        Create an account in a minute, or sign in if you have been here before.
                                    </p>
                                </div>
                                <div className="flex flex-wrap gap-3">
                                    <Link
                                        href={startHref}
                                        className="inline-flex items-center gap-2 rounded-lg bg-lime-400 px-5 py-3 text-sm font-semibold text-slate-900 transition hover:bg-lime-300 focus-visible:ring-2 focus-visible:ring-lime-300 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-900 focus-visible:outline-none"
                                    >
                                        {startLabel}
                                        <ArrowRight className="size-4" aria-hidden="true" />
                                    </Link>
                                    {!auth.user && (
                                        <Link
                                            href={route('login')}
                                            className="inline-flex items-center rounded-lg border border-white/25 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10"
                                        >
                                            Log in
                                        </Link>
                                    )}
                                </div>
                            </div>
                        </div>
                    </section>
                </main>

                <footer className="border-t border-slate-200 px-6 py-10 dark:border-white/10">
                    <div className="mx-auto flex max-w-6xl flex-col gap-8 md:flex-row md:items-start md:justify-between">
                        <div className="max-w-sm">
                            <div className="flex items-center gap-2.5">
                                <AppLogoIcon className="size-7 rounded-md object-contain" alt="" />
                                <span className="font-bold">{siteName}</span>
                            </div>
                            <p className="mt-3 text-sm leading-relaxed text-slate-500 dark:text-slate-400">{description}</p>
                        </div>
                        <nav aria-label="Footer" className="flex flex-wrap gap-x-8 gap-y-2 text-sm font-medium text-slate-600 dark:text-slate-400">
                            {navLinks.map((link) => (
                                <a key={link.href} href={link.href} className="hover:text-slate-900 dark:hover:text-white">
                                    {link.label}
                                </a>
                            ))}
                        </nav>
                    </div>
                    <div className="mx-auto mt-8 flex max-w-6xl flex-col gap-2 border-t border-slate-200 pt-6 text-sm text-slate-500 sm:flex-row sm:justify-between dark:border-white/10 dark:text-slate-400">
                        <p>
                            © {year} {siteName}. All rights reserved.
                        </p>
                        <p>
                            Powered by{' '}
                            <a
                                href="https://press.chikaima.com"
                                target="_blank"
                                rel="noopener"
                                className="inline-flex items-center gap-0.5 font-semibold text-slate-700 underline decoration-slate-300 underline-offset-4 hover:text-indigo-600 hover:decoration-indigo-400 dark:text-slate-200 dark:decoration-white/20 dark:hover:text-indigo-300"
                            >
                                Chikaima Press
                                <ArrowUpRight className="size-3.5" aria-hidden="true" />
                            </a>
                        </p>
                    </div>
                </footer>
            </div>
        </>
    );
}
