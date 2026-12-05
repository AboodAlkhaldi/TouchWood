import { Link, router, usePage } from '@inertiajs/react';
import { IconLayoutDashboard, IconLogout, IconUser } from '@tabler/icons-react';
import { ThemeToggle } from '@/components/Preferences';
import { StaticSelect } from '@/components/StaticSelect';
import { CategoryTree } from '@/components/shop/CategoryTree';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useLink } from '@/lib/routes';
import { useTranslator } from '@/lib/t';
import type { SharedProps } from '@/types/page';

/*
| The phone's drawer (content.md §1.5; the owner's option C3 of the design's Mobile Options, 2026-11-10/11): a Sheet from
| the page's start side. **A segmented control at the top** (shadcn Tabs) swaps **Categories** - Catalog's menu as a
| folding tree - and **Account & settings**: the staff view's menu first, for staff only; the greeting (or the way
| in); the verify-email badge; My Orders, Track a Shipment, Company Account; **the country switch**. **Language and
| theme are quick toggles at the bottom**, each showing what it switches to. Loaded only when the menu button is
| pressed, so no page carries it on its first paint.
|
| Must-keep items the design leaves out are here on a phone (design-compare): the staff view's menu, the shopper's
| name and the badge, the country and the language switches.
*/

type Props = {
    /** The same page in the other language, where the page knows it (a catalogue page's slug is its language's). */
    alternate: string | null;
};

/** What the drawer holds, under its head; the Sheet itself is the layout's (its parts are every page's already). */
export default function ShopDrawer({ alternate }: Props) {
    const page = usePage<SharedProps>();
    const { shop, shopper, staffView, locale, frame } = page.props;
    const t = useTranslator();
    const link = useLink();
    const words = frame?.content?.words ?? {};
    const catalog = frame?.catalog;

    if (shop === null || shop === undefined) {
        return null;
    }

    const other = locale === 'ar' ? 'en' : 'ar';
    const rows = [
        { key: 'orders', text: words.my_orders, href: link('storefront.sales.orders') },
        { key: 'track', text: words.track, href: link('storefront.sales.orders') },
        { key: 'company', text: words.company, href: link('storefront.company') },
    ];

    return (
        <>
                <Tabs defaultValue="categories" className="min-h-0 flex-1 gap-0">
                    <TabsList className="mx-4 mt-3 mb-1 grid h-10 grid-cols-2" data-test="drawer-switch">
                        <TabsTrigger value="categories" data-test="drawer-categories">
                            {words.categories}
                        </TabsTrigger>
                        <TabsTrigger value="account" data-test="drawer-account">
                            {words.account_settings}
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="categories" className="min-h-0 overflow-y-auto px-4 py-2">
                        {catalog ? <CategoryTree menu={catalog.menu} words={catalog.words} /> : null}
                    </TabsContent>

                    <TabsContent value="account" className="min-h-0 overflow-y-auto py-2" data-test="drawer-account-view">
                        {/* The staff view's menu at the top, for staff only (the owner's fill-in, 2026-11-10). */}
                        {staffView ? (
                            <div className="grid gap-1 border-b border-border px-4 pb-3" data-test="drawer-staff">
                                <span className="truncate text-label-14 text-foreground">{staffView.name}</span>
                                <a href="/admin" className="flex min-h-11 items-center gap-3 text-copy-14 text-foreground" data-test="drawer-staff-panel">
                                    <IconLayoutDashboard aria-hidden="true" className="size-5 text-primary" />
                                    {t('admin.panel')}
                                </a>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="xs"
                                    className="flex h-auto min-h-11 justify-start gap-3 rounded-none px-0 text-start text-copy-14 whitespace-normal text-foreground hover:bg-transparent"
                                    data-test="drawer-staff-leave"
                                    onClick={() => router.post(link('storefront.staff-view.leave'), { store: shop.code })}
                                >
                                    <IconLogout aria-hidden="true" className="size-5 text-primary" />
                                    {t('admin.staff_view.leave')}
                                </Button>
                            </div>
                        ) : (
                            <div className="flex items-center gap-3 bg-gray-100 px-4 py-4">
                                <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-card">
                                    <IconUser aria-hidden="true" className="size-5 text-primary" />
                                </span>
                                <span className="grid min-w-0 gap-1">
                                    <span className="truncate text-label-14 text-foreground">
                                        {shopper ? (words.hello ?? ':name').replace(':name', shopper.name) : words.hello_guest}
                                    </span>
                                    {shopper ? (
                                        shopper.emailVerified ? null : (
                                            <Badge asChild variant="outline" className="border-transparent bg-orange-100 text-orange-900">
                                                <Link href={link('storefront.verify-email')}>{t('access::auth.verify_pending')}</Link>
                                            </Badge>
                                        )
                                    ) : (
                                        <Button variant="outline" size="sm" asChild className="justify-self-start">
                                            <Link href={link('storefront.sign-in')} data-test="drawer-sign-in">
                                                {t('access::auth.sign_in')}
                                            </Link>
                                        </Button>
                                    )}
                                </span>
                            </div>
                        )}

                        {staffView ? null : (
                            <ul className="grid py-1">
                                {rows.map((row) => (
                                    <li key={row.key}>
                                        <Link href={row.href} className="flex min-h-12 items-center gap-3 px-4 text-copy-14 text-foreground hover:bg-gray-alpha-200 hover:text-primary" data-test={`drawer-${row.key}`}>
                                            <span className="flex-1">{row.text}</span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}

                        {/* The country (the owner's fill-in): another country is another shop, so it goes to that store's home. */}
                        <label className="mx-4 mt-2 grid gap-2 border-t border-border pt-3 text-label-12 text-muted-foreground">
                            <span className="flex items-center gap-2">
                                {words.country}
                            </span>
                            <StaticSelect
                                data-test="drawer-country"
                                value={shop.code}
                                aria-label={t('platform::stores.choose_title')}
                                options={shop.available.map((store) => ({ value: store.code, label: store.isActive ? store.name : `${store.name} (${t('admin.store.off')})` }))}
                                onValueChange={(code) => router.visit(`/${code}/${locale}`)}
                                className="w-full"
                            />
                        </label>

                        {/* Signing out, which the header's menu holds from 641 px: a post, last (Geist's Menu). */}
                        {shopper && !staffView ? (
                            <Button
                                type="button"
                                variant="ghost"
                                size="xs"
                                className="mx-4 mt-3 flex h-auto min-h-12 w-[calc(100%-(--spacing(8)))] justify-start gap-3 rounded-none border-t border-border px-0 text-start text-copy-14 whitespace-normal text-red-900 hover:bg-transparent hover:text-red-900 hover:underline"
                                data-test="drawer-sign-out"
                                onClick={() => router.post(link('storefront.account.sign-out'))}
                            >
                                <IconLogout aria-hidden="true" className="size-5" />
                                {t('access::auth.sign_out')}
                            </Button>
                        ) : null}
                    </TabsContent>
                </Tabs>

                {/* Quick toggles at the bottom: each says what it switches to. */}
                <div className="grid grid-cols-2 gap-2 border-t border-border px-4 pt-3 pb-[calc(1rem+env(safe-area-inset-bottom))]">
                    {shop.languages.includes(other) ? (
                        <Button asChild variant="secondary" className="h-10">
                            <Link href={alternate ?? page.url.replace(`/${shop.code}/${locale}`, `/${shop.code}/${other}`)} lang={other} data-test={`drawer-language-${other}`}>
                                {other === 'ar' ? 'العربية' : 'English'}
                            </Link>
                        </Button>
                    ) : null}
                    {/* System, Light, Dark, as the account menu has it on a computer (flags-2026-11.md S1.3, F3). */}
                    <span className="flex items-center justify-center" data-test="drawer-theme">
                        <ThemeToggle to="/preferences" size="default" />
                    </span>
                </div>
        </>
    );
}
