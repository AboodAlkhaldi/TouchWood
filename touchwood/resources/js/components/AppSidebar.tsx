import { Link, usePage } from '@inertiajs/react';
import { IconChevronRight, IconHome } from '@tabler/icons-react';
import { useState } from 'react';
import { MenuIcon } from '@/components/MenuIcon';
import { PanelHomeLink } from '@/components/PanelHomeLink';
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/components/ui/collapsible';
import {
    Sidebar,
    SidebarContent,
    SidebarGroup,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    SidebarRail,
} from '@/components/ui/sidebar';
import { cn } from '@/lib/cn';
import { figure } from '@/lib/digits';
import { entryHere, pathOf } from '@/lib/menu-here';
import { useTranslator } from '@/lib/t';
import type { MenuEntry, MenuGroup, SharedProps } from '@/types/page';

/*
| The panel's sidebar: the link to Home in the header, the menu in the content. Each business area is one row with
| its icon and a chevron, its screens under it; one area open at a time, the one holding the page opening by itself.
| Only the current page is navy, with a navy bar at its start edge; the area holding it is set in semibold.
| It holds only what this person may do (Platform's menu registry asked Access first); every screen still checks its
| own permission. It collapses to hidden, never to a rail of icons.
*/

/**
 * Whether this is the entry being read (lib/menu-here.ts): the person is on its screen, or on one underneath it
 * (/admin/staff/{id}) - and no other entry's address holds the path more closely, so /admin/sync/provider
 * lights the Provider alone, not the Sync Report at /admin/sync too.
 */
function isHere(lit: MenuEntry | null, entry: MenuEntry): boolean {
    return lit !== null && lit.module === entry.module && lit.key === entry.key;
}

/** How many wait behind an area's screens, together - failed jobs, say (frontend.md E7). */
function waitingIn(group: MenuGroup): number {
    return group.entries.reduce((sum, entry) => sum + (entry.count ?? 0), 0);
}

export function AppSidebar() {
    const page = usePage<SharedProps>();
    const { menu } = page.props;
    const t = useTranslator();

    // The path only, so a search or a filter in the query string does not un-light the entry the
    // person is standing on.
    const here = pathOf(page.url);
    const lit = entryHere(menu, here);
    const current = lit?.group;

    // The one open area: the page's own, unless the person opened or folded one on this page. The
    // choice belongs to the page it was made on, so the next page starts from its own area again.
    const [choice, setChoice] = useState<{ page: string; key: string | null } | null>(null);
    const openKey = choice !== null && choice.page === here ? choice.key : (current ?? null);

    const toggle = (key: string, opened: boolean) => setChoice({ page: here, key: opened ? key : null });

    return (
        <Sidebar collapsible="offcanvas">
            <SidebarHeader>
                <PanelHomeLink />
            </SidebarHeader>

            <SidebarContent>
                <SidebarGroup>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton asChild isActive={here === '/admin'} tooltip={t('admin.home.title')} data-test="menu-home">
                                <Link href="/admin">
                                    <IconHome aria-hidden="true" />
                                    <span>{t('admin.home.title')}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                        {menu.map((group) => (
                            <MenuArea
                                key={group.key}
                                group={group}
                                lit={lit?.entry ?? null}
                                open={openKey === group.key}
                                onOpenChange={(opened) => toggle(group.key, opened)}
                            />
                        ))}
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            {/* shadcn writes its name in English; the page's language reads it (owner, 2026-10-03). */}
            <SidebarRail aria-label={t('admin.sidebar_toggle')} title={t('admin.sidebar_toggle')} />
        </Sidebar>
    );
}

type AreaProps = {
    group: MenuGroup;
    lit: MenuEntry | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

/**
 * One business area: a row that unfolds its screens. An area with a single screen is that screen's link instead,
 * named for where it goes; it folds once a second screen joins it.
 */
function MenuArea({ group, lit, open, onOpenChange }: AreaProps) {
    const page = usePage<SharedProps>();
    const t = useTranslator();
    const { locale } = page.props;
    const holdsHere = group.entries.some((entry) => isHere(lit, entry));
    const waiting = waitingIn(group);
    // Said aloud whether or not a number shows; after a pause, so it is not read as the name.
    const waitingWords = waiting > 0 ? <span className="sr-only">{t('admin.menu_waiting', { count: String(waiting) })}</span> : null;

    const entry = group.entries.length === 1 ? group.entries[0] : undefined;

    if (entry !== undefined) {
        return (
            <SidebarMenuItem>
                <SidebarMenuButton asChild isActive={holdsHere} tooltip={entry.label} data-test={`area-${group.key}`}>
                    <Link href={entry.href}>
                        <MenuIcon name={group.key} />
                        <span>
                            {entry.label}
                            {waitingWords}
                        </span>
                    </Link>
                </SidebarMenuButton>

                {entry.comingSoon ? <SidebarMenuBadge>{t('admin.coming_soon')}</SidebarMenuBadge> : null}

                {waiting > 0 ? (
                    <SidebarMenuBadge aria-hidden="true" data-test={`count-${entry.module}.${entry.key}`}>
                        {figure(locale, waiting)}
                    </SidebarMenuBadge>
                ) : null}
            </SidebarMenuItem>
        );
    }

    return (
        <Collapsible asChild open={open} onOpenChange={onOpenChange} className="group/collapsible">
            <SidebarMenuItem>
                <CollapsibleTrigger asChild>
                    <SidebarMenuButton tooltip={group.label} className={holdsHere ? 'font-semibold text-gray-1000' : undefined} data-here={holdsHere ? 'true' : undefined} data-test={`area-${group.key}`}>
                        <MenuIcon name={group.key} />
                        <span>
                            {group.label}
                            {open ? null : waitingWords}
                        </span>
                        {/* Folded, the area carries what waits in it, so nothing waiting is hidden. */}
                        {!open && waiting > 0 ? (
                            <span aria-hidden="true" data-test={`area-waiting-${group.key}`} className="ms-auto flex h-5 min-w-5 items-center justify-center rounded-full bg-red-100 px-1.5 text-label-11 font-semibold text-red-900 tabular-nums">
                                {figure(locale, waiting)}
                            </span>
                        ) : null}
                        <IconChevronRight
                            aria-hidden="true"
                            className={cn(
                                'transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90 motion-reduce:transition-none',
                                !open && waiting > 0 ? null : 'ms-auto',
                                // Pointing the way the page reads; open, down in both languages.
                                page.props.direction === 'rtl' ? 'rotate-180' : null,
                            )}
                        />
                    </SidebarMenuButton>
                </CollapsibleTrigger>

                <CollapsibleContent>
                    <SidebarMenuSub>
                        {group.entries.map((entry) => (
                            <SidebarMenuSubItem key={`${entry.module}.${entry.key}`}>
                                <SidebarMenuSubButton asChild isActive={isHere(lit, entry)}>
                                    <Link href={entry.href}>
                                        <span>
                                            {entry.label}
                                            {entry.count !== null && entry.count > 0 ? (
                                                <span className="sr-only">{t('admin.menu_waiting', { count: String(entry.count) })}</span>
                                            ) : null}
                                        </span>
                                    </Link>
                                </SidebarMenuSubButton>

                                {/* Placed by hand: shadcn's badge takes its height from a menu button beside it, which a
                                    screen under an area does not have, and would drop below its row. */}
                                {entry.comingSoon ? <SidebarMenuBadge className="top-1">{t('admin.coming_soon')}</SidebarMenuBadge> : null}

                                {/* The number waiting behind it, when there is any (frontend.md E7). */}
                                {entry.count !== null && entry.count > 0 ? (
                                    <SidebarMenuBadge aria-hidden="true" className="top-1" data-test={`count-${entry.module}.${entry.key}`}>
                                        {figure(locale, entry.count)}
                                    </SidebarMenuBadge>
                                ) : null}
                            </SidebarMenuSubItem>
                        ))}
                    </SidebarMenuSub>
                </CollapsibleContent>
            </SidebarMenuItem>
        </Collapsible>
    );
}
