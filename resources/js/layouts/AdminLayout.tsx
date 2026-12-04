import { type ReactNode } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { AdminSearch } from '@/components/AdminSearch';
import { AppSidebar } from '@/components/AppSidebar';
import { AppUserMenu } from '@/components/AppUserMenu';
import { LanguageButton } from '@/components/LanguageButton';
import { Note } from '@/components/Note';
import { PageHeader, type Crumb } from '@/components/PageHeader';
import { PageSkeleton } from '@/components/PageSkeleton';
import { Bell } from '@/components/ops/Bell';
import { Toasts } from '@/components/Toasts';
import { SyncDocument } from '@/components/SyncDocument';
import { ViewStoreButton } from '@/components/ViewStoreButton';
import { Separator } from '@/components/ui/separator';
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar';
import { entryHere, pathOf } from '@/lib/menu-here';
import { useTranslator } from '@/lib/t';
import { usePageVisit } from '@/lib/use-page-visit';
import type { SharedProps } from '@/types/page';

/*
| The admin panel's frame: the sidebar, a top bar with the sidebar toggle at the start and the tools, the alerts and
| the profile menu at the end, then the page, whose first row is its PageHeader. Arabic mirrors the whole frame,
| because the page's dir is set on <html> by the server and every offset is written as start/end.
*/

export type { Crumb };

type Props = {
    title: string;
    subtitle?: string;
    /** The one main action of the page, at the top end of the frame. */
    action?: ReactNode;
    /**
     * The way back, nearest last: [{ Staff, /admin/staff }, { Noura, /admin/staff/01... }].
     *
     * The page itself is added as the final step, so a screen never repeats its own title here.
     * Left out, the trail is worked out from the menu: the area this page belongs to, then the
     * page. That is right for a screen that sits directly under a menu entry and wrong for nothing,
     * which is why it is only a default.
     */
    breadcrumbs?: Crumb[];
    /**
     * On a phone the trail shows the page only; `lastTwo` keeps the step above it too and folds the
     * rest into shadcn's ellipsis menu - for a deep trail, the places' (platform.md §4.3).
     */
    phoneTrail?: 'page' | 'lastTwo';
    children: ReactNode;
};

export function AdminLayout({ title, subtitle, action, breadcrumbs, phoneTrail = 'page', children }: Props) {
    const page = usePage<SharedProps>();
    const { menu, sidebarOpen, banners, panelFrame } = page.props;
    const bell = panelFrame?.ops;
    const here = pathOf(page.url);
    const shownBanners = (banners ?? []).filter((banner) => banner.everywhere || here === '/admin');
    const t = useTranslator();
    const opening = usePageVisit();

    const trail: Crumb[] = [...(breadcrumbs ?? defaultTrail(menu, here)), { label: title }];

    return (
        <>
            <Head title={title} />

            {/* Open or shut is remembered in a cookie the server reads back, so the first paint is already right and
                the server's HTML and React's first render agree. */}
            <SidebarProvider defaultOpen={sidebarOpen}>
                <AppSidebar />

                <SidebarInset>
                    <header className="sticky top-0 z-20 flex h-topbar shrink-0 items-center gap-2 border-b bg-background px-3 print:hidden">
                        <SidebarTrigger className="size-9 [&_svg:not([class*=size-])]:size-5" aria-label={t('admin.sidebar_toggle')} data-test="menu-button" />

                        <div className="ms-auto flex items-center">
                            <div className="flex items-center gap-1.5">
                                <AdminSearch />
                                <ViewStoreButton />
                                <LanguageButton />
                            </div>
                            {bell ? (
                                <>
                                    <Separator orientation="vertical" className="mx-3 data-[orientation=vertical]:h-5" />
                                    <div className="flex items-center gap-1.5">
                                        <Bell base="/admin/notifications" unread={bell.unread} words={bell.words} manyStores={bell.manyStores} recheck />
                                    </div>
                                </>
                            ) : null}
                            <Separator orientation="vertical" className="mx-3 data-[orientation=vertical]:h-5" />
                            <AppUserMenu />
                        </div>
                    </header>

                    {/* A div, not a main: SidebarInset is the main landmark already. */}
                    <div className="flex min-w-0 flex-1 flex-col gap-5 p-4 md:p-5" aria-busy={opening !== null}>
                        {/* Another page opening: its skeleton in place of this one's header and content (shop-design.md §19). */}
                        {opening !== null ? (
                            <PageSkeleton path={opening} />
                        ) : (
                            <>
                                <div className="flex flex-col gap-1">
                                    <PageHeader items={trail} phoneTrail={phoneTrail} actions={action} />
                                    {subtitle ? <p className="text-copy-13 text-muted-foreground">{subtitle}</p> : null}
                                </div>

                                {/* Over every page, or Home only (payments.md §4.2). Never on paper. */}
                                {shownBanners.length > 0 ? (
                                    <div className="grid gap-2 print:hidden" data-test="admin-banners">
                                        {shownBanners.map((banner) => (
                                            <Note key={banner.text} variant={banner.error ? 'error' : 'warning'} label={banner.label} data-test="admin-banner">
                                                {banner.text}
                                                {banner.href === null ? null : (
                                                    <>
                                                        {' '}
                                                        <Link href={banner.href} className="link">
                                                            {banner.linkText}
                                                        </Link>
                                                    </>
                                                )}
                                            </Note>
                                        ))}
                                    </div>
                                ) : null}
                                {children}
                            </>
                        )}
                    </div>
                </SidebarInset>
            </SidebarProvider>

            <SyncDocument />
            <Toasts />
        </>
    );
}

/**
 * The area this page belongs to, taken from the menu the person was actually offered.
 *
 * A screen sitting on its own menu entry needs nothing in front of its own title, so it gets
 * nothing: a trail that reads "Staff / Staff" tells somebody less than no trail at all.
 */
function defaultTrail(menu: SharedProps['menu'], here: string): Crumb[] {
    // The entry holding the path most closely, as the sidebar lights it (lib/menu-here.ts): /admin/sync/provider
    // is the Provider's own entry, not a page under the Sync Report's.
    const lit = entryHere(menu, here);

    return lit === null || lit.entry.href === here ? [] : [{ label: lit.entry.label, href: lit.entry.href }];
}
