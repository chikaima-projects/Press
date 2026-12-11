import AppLogoIcon from '@/components/app-logo-icon';
import ImpersonatorNotice from '@/components/impersonator-notice';
import { MaintenanceBar } from '@/components/maintenance-bar';
import { isActive, useMemberNav } from '@/components/member/member-nav';
import { TONES } from '@/components/member/tones';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { UserInfo } from '@/components/user-info';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowUpRight, ChevronDown, LayoutDashboard, LogOut } from 'lucide-react';
import { type ReactNode } from 'react';

export interface MemberLayoutProps {
    children: ReactNode;
    /** Page title, shown above the content. */
    title?: string;
    /** One line under the title. */
    description?: string;
    /** Buttons on the right of the title. */
    actions?: ReactNode;
    /** Used for the "back" link on detail pages (three levels or more). */
    breadcrumbs?: BreadcrumbItem[];
}

/**
 * The member area: the site's own name and logo, one grouped menu (a row of
 * pills on phones) and the page. Replaces the starter kit's sidebar.
 */
export default function MemberLayout({ children, title, description, actions, breadcrumbs = [] }: MemberLayoutProps) {
    const page = usePage<SharedData>();
    const { auth, site } = page.props;
    const path = page.url.split('?')[0];
    const groups = useMemberNav();
    const back = breadcrumbs.length >= 3 ? breadcrumbs[breadcrumbs.length - 2] : null;

    return (
        <div className="bg-muted/40 min-h-screen dark:bg-neutral-950">
            <MaintenanceBar />
            <a
                href="#member-content"
                className="bg-primary text-primary-foreground sr-only z-50 rounded-md px-3 py-2 text-sm focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
            >
                Skip to content
            </a>

            <header className="bg-background/90 sticky top-0 z-40 border-b backdrop-blur">
                <div className="mx-auto flex h-14 max-w-6xl items-center gap-3 px-4 sm:px-6">
                    <Link href="/dashboard" className="flex min-w-0 items-center gap-2.5 rounded-md" prefetch>
                        <span className="flex size-8 shrink-0 items-center justify-center">
                            <AppLogoIcon alt="" />
                        </span>
                        <span className="font-site-heading truncate text-[15px] font-bold tracking-tight">{site.name}</span>
                    </Link>
                    <span className="text-muted-foreground hidden border-l pl-3 text-sm sm:inline">Your account</span>

                    <div className="ml-auto flex items-center gap-1 sm:gap-2">
                        {auth.can_access_admin && (
                            // The admin panel is not an Inertia page: a full page load.
                            <a
                                href="/admin"
                                className="text-muted-foreground hover:text-foreground hover:bg-muted hidden items-center gap-1.5 rounded-md px-2.5 py-1.5 text-sm font-medium md:inline-flex"
                            >
                                <LayoutDashboard className="size-4" aria-hidden="true" />
                                Admin
                            </a>
                        )}
                        <a
                            href="/"
                            className="text-muted-foreground hover:text-foreground hover:bg-muted inline-flex items-center gap-1 rounded-md px-2.5 py-1.5 text-sm font-medium"
                        >
                            <span className="hidden sm:inline">View website</span>
                            <span className="sm:hidden">Website</span>
                            <ArrowUpRight className="size-3.5" aria-hidden="true" />
                        </a>
                        <UserMenu />
                    </div>
                </div>

                {/* Phones and tablets: the menu as a row of pills. */}
                <nav aria-label="Account" className="border-t lg:hidden">
                    <ul className="mx-auto flex max-w-6xl gap-1.5 overflow-x-auto px-4 py-2 sm:px-6 [&::-webkit-scrollbar]:hidden">
                        {groups
                            .flatMap((group) => group.items)
                            .map((item) => {
                                const active = isActive(item, path);

                                return (
                                    <li key={item.url} className="shrink-0">
                                        <Link
                                            href={item.url}
                                            prefetch
                                            aria-current={active ? 'page' : undefined}
                                            className={cn(
                                                'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm font-medium whitespace-nowrap',
                                                active
                                                    ? 'border-primary/30 bg-primary/10 text-primary'
                                                    : 'bg-background text-muted-foreground hover:text-foreground',
                                            )}
                                        >
                                            <item.icon className="size-3.5" aria-hidden="true" />
                                            {item.title}
                                        </Link>
                                    </li>
                                );
                            })}
                    </ul>
                </nav>
            </header>

            <div className="mx-auto grid max-w-6xl gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[220px_minmax(0,1fr)] lg:gap-8 lg:py-8">
                <nav aria-label="Account" className="hidden lg:block">
                    <div className="sticky top-20 space-y-5">
                        {groups.map((group, index) => (
                            <div key={group.title ?? index}>
                                {group.title && (
                                    <p className="text-muted-foreground mb-1.5 px-2.5 text-[11px] font-semibold tracking-wider uppercase">
                                        {group.title}
                                    </p>
                                )}
                                <ul className="space-y-0.5">
                                    {group.items.map((item) => {
                                        const active = isActive(item, path);

                                        return (
                                            <li key={item.url}>
                                                <Link
                                                    href={item.url}
                                                    prefetch
                                                    aria-current={active ? 'page' : undefined}
                                                    className={cn(
                                                        'flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm font-medium transition-colors',
                                                        active
                                                            ? 'bg-background text-foreground shadow-xs ring-1 ring-black/5 dark:ring-white/10'
                                                            : 'text-muted-foreground hover:bg-background/70 hover:text-foreground',
                                                    )}
                                                >
                                                    <span className={cn('flex size-7 items-center justify-center rounded-md', TONES[item.tone])}>
                                                        <item.icon className="size-4" aria-hidden="true" />
                                                    </span>
                                                    {item.title}
                                                </Link>
                                            </li>
                                        );
                                    })}
                                </ul>
                            </div>
                        ))}
                    </div>
                </nav>

                <main id="member-content" tabIndex={-1} className="min-w-0 outline-none">
                    <ImpersonatorNotice />

                    {back && (
                        <Link
                            href={back.href}
                            className="text-muted-foreground hover:text-foreground mb-3 inline-flex items-center gap-1.5 text-sm font-medium"
                        >
                            <ArrowLeft className="size-4" aria-hidden="true" />
                            {back.title}
                        </Link>
                    )}

                    {(title || actions) && (
                        <div className="mb-5 flex flex-wrap items-end justify-between gap-3">
                            <div className="min-w-0">
                                {title && <h1 className="font-site-heading text-2xl font-bold tracking-tight">{title}</h1>}
                                {description && <p className="text-muted-foreground mt-1 text-sm">{description}</p>}
                            </div>
                            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
                        </div>
                    )}

                    <div className="space-y-5">{children}</div>
                </main>
            </div>
        </div>
    );
}

function UserMenu() {
    const { auth } = usePage<SharedData>().props;
    const getInitials = useInitials();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger className="hover:bg-muted data-[state=open]:bg-muted flex items-center gap-2 rounded-full py-1 pr-2 pl-1 outline-none focus-visible:ring-2 focus-visible:ring-[color:var(--ring)]">
                <Avatar className="size-8">
                    <AvatarImage src={auth.user.avatar} alt="" />
                    <AvatarFallback className="bg-primary/10 text-primary text-xs font-semibold">{getInitials(auth.user.name)}</AvatarFallback>
                </Avatar>
                <span className="hidden max-w-32 truncate text-sm font-medium md:inline">{auth.user.name}</span>
                <ChevronDown className="text-muted-foreground size-4" aria-hidden="true" />
                <span className="sr-only">Open the account menu</span>
            </DropdownMenuTrigger>
            <DropdownMenuContent className="w-60 rounded-lg" align="end">
                {/* Everything else lives in the side menu: only who is signed in, and a way out. */}
                <DropdownMenuLabel className="p-0 font-normal">
                    <div className="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                        <UserInfo user={auth.user} showEmail={true} />
                    </div>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link className="block w-full" method="post" href={route('logout')} as="button">
                        <LogOut className="mr-2" />
                        Log out
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
