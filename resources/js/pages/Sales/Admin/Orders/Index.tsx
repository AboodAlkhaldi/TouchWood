import { useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { AdminLayout } from '@/layouts/AdminLayout';
import { FormError } from '@/components/FormError';
import { LoadMoreButton } from '@/components/LoadMoreButton';
import { SearchField } from '@/components/SearchField';
import { Money } from '@/components/Money';
import { StoreFilter } from '@/components/StoreFilter';
import { TabCount } from '@/components/TabCount';
import { Time } from '@/components/Time';
import { OrderPdfItems } from '@/components/sales/OrderPdf';
import { StateBadges, W } from '@/components/sales/admin';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuSub, DropdownMenuSubContent, DropdownMenuSubTrigger, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { IconDots } from '@tabler/icons-react';
import { Empty, EmptyDescription, EmptyHeader } from '@/components/ui/empty';
import { Table, TableBody, TableCaption, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useTranslator } from '@/lib/t';
import { useLoadMore } from '@/lib/use-load-more';
import type { OrderCustomerData, OrderRowData, OrdersPage } from '@/types/generated/Modules/Sales/Presentation/Http/Resource';

/*
| P1 - Sales › Orders (sales.md §4.1): the reader's stores, or one, by tab - the work to do first - newest
| first, 50 at a time with Show More. A table on a computer; on a phone each order a card (the owner's R2-34),
| for a table this wide cannot fit. The whole row or card opens an order (round 3 #12). Each tab says how many it
| lists (round 3 #11), for the store and the search shown. One box searches by the order number, the
| customer's name or a phone (R1-37); "See all" from a customer's page lists that customer's orders alone.
*/

const LIST = '/admin/orders';

export default function Index(page: OrdersPage) {
    const t = useTranslator();
    const list = useLoadMore<OrderRowData>(page.orders, (row) => row.id);
    const allStores = page.storeCode === null;
    const [q, setQ] = useState(page.q);
    const kept = { ...(page.storeCode === null ? {} : { store: page.storeCode }), tab: page.tab, ...(page.customerId === null ? {} : { customer: page.customerId }) };
    const query = (extra: Record<string, string>) => ({ ...kept, ...(page.q === '' ? {} : { q: page.q }), ...extra });
    const search = (next: string) => router.get(LIST, next.trim() === '' ? kept : { ...kept, q: next.trim() }, { preserveState: true });

    return (
        <AdminLayout title={t(`${W}.orders.title`)} subtitle={t(`${W}.orders.subtitle`)}>
            {/* One column no wider than the page: seven tabs scroll inside their bar on a phone. */}
            <div className="grid grid-cols-[minmax(0,1fr)] gap-4">
                <FormError />
                {page.customerId === null ? null : (
                    <p className="flex flex-wrap items-baseline gap-x-3 gap-y-1 text-copy-14 text-foreground" data-test="customer-only">
                        <span className="text-label-14">{page.customerName === null ? t(`${W}.orders.of_deleted`) : t(`${W}.orders.of_customer`, { name: page.customerName })}</span>
                        <Link href={LIST} className="text-muted-foreground underline underline-offset-4" data-test="every-customer">
                            {t(`${W}.orders.every_customer`)}
                        </Link>
                    </p>
                )}
                <div className="grid grid-cols-[minmax(0,1fr)] gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,16rem)] sm:items-end">
                    <form
                        role="search"
                        onSubmit={(event) => {
                            event.preventDefault();
                            search(q);
                        }}
                    >
                        <SearchField
                            id="order-search"
                            label={t(`${W}.orders.search`)}
                            placeholder={t(`${W}.orders.search_placeholder`)}
                            value={q}
                            onValueChange={setQ}
                            onClear={() => search('')}
                            data-test="order-search"
                        />
                    </form>
                    <StoreFilter stores={page.stores} value={page.storeCode} all />
                </div>
                {page.customerId !== null ? null : (
                    <Tabs value={page.tab} onValueChange={(next) => router.get(LIST, { ...query({}), tab: next }, { preserveState: true })}>
                        <TabsList className="max-w-full min-w-0 overflow-x-auto" aria-label={t(`${W}.orders.tabs_label`)} data-test="order-tabs">
                            {page.tabs.map((each) => (
                                <TabsTrigger key={each} value={each} data-test={`tab-${each}`} className="flex-none gap-2 px-3">
                                    {t(`${W}.tab.${each}`)}
                                    <TabCount count={page.counts[each]} test={`count-${each}`} />
                                </TabsTrigger>
                            ))}
                        </TabsList>
                    </Tabs>
                )}

                {list.rows.length === 0 ? (
                    <Empty data-test="orders-empty">
                        <EmptyHeader>
                            <EmptyDescription className="text-copy-14 text-muted-foreground">{page.q === '' ? t(`${W}.orders.empty`) : t(`${W}.orders.empty_search`, { q: page.q })}</EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <>
                        <div className="bg-card rounded-xl shadow-border hidden overflow-x-auto md:block">
                            <Table>
                                <TableCaption className="sr-only">{t(`${W}.orders.title`)}</TableCaption>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t(`${W}.orders.number`)}</TableHead>
                                        <TableHead>{t(`${W}.orders.placed`)}</TableHead>
                                        <TableHead>{t(`${W}.orders.customer`)}</TableHead>
                                        {allStores ? <TableHead>{t(`${W}.orders.store`)}</TableHead> : null}
                                        <TableHead>{t(`${W}.orders.state`)}</TableHead>
                                        <TableHead className="text-end">{t(`${W}.orders.total`)}</TableHead>
                                        <TableHead className="w-10">
                                            <span className="sr-only">{t(`${W}.show.actions`)}</span>
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {list.rows.map((order) => (
                                        <TableRow key={order.id} className="relative hover:bg-gray-alpha-200" data-test={`order-${order.number}`}>
                                            <TableCell>
                                                {/* The whole row opens the order (round 3 #12): the number's link stretches over it, as Catalog's lists. */}
                                                <Link href={`${LIST}/${order.id}`} className="tabular-nums text-label-14 text-foreground after:absolute after:inset-0 focus-visible:after:ring-[3px]">
                                                    <bdi dir="ltr">{order.number}</bdi>
                                                </Link>
                                            </TableCell>
                                            <TableCell className="text-copy-13 text-muted-foreground">
                                                {/* Above the row's stretched link, so its card still opens on hover. */}
                                                <Time value={order.placedAt} className="relative z-10" data-test={`placed-${order.number}`} />
                                            </TableCell>
                                            <TableCell className="text-copy-14">
                                                <CustomerName customer={order.customer} />
                                            </TableCell>
                                            {allStores ? <TableCell className="text-copy-13 uppercase">{order.storeCode}</TableCell> : null}
                                            <TableCell>
                                                <StateBadges status={order.status} payment={order.payment} shipment={order.shipment} short={order.shortOfStock} fee={order.shippingFeePending ? t(`${W}.orders.fee_pending`) : null} overdue={order.isOverdue} dealership={order.byDealership} />
                                            </TableCell>
                                            <TableCell className="text-end">
                                                <Money value={order.total} />
                                                {order.shippingFeePending ? <span className="block text-copy-13 text-muted-foreground">{t(`${W}.orders.before_shipping`)}</span> : null}
                                            </TableCell>
                                            <TableCell className="text-end">
                                                {/* Above the row's stretched link. */}
                                                <DropdownMenu>
                                                    <DropdownMenuTrigger asChild>
                                                        <Button type="button" variant="ghost" size="icon" className="relative z-10" aria-label={t(`${W}.orders.row_menu`, { number: order.number })} data-test={`order-menu-${order.number}`}>
                                                            <IconDots aria-hidden="true" />
                                                        </Button>
                                                    </DropdownMenuTrigger>
                                                    <DropdownMenuContent align="end">
                                                        <DropdownMenuSub>
                                                            <DropdownMenuSubTrigger data-test={`order-pdf-${order.number}`}>{t(`${W}.action.pdf`)}</DropdownMenuSubTrigger>
                                                            <DropdownMenuSubContent>
                                                                <OrderPdfItems orderId={order.id} />
                                                            </DropdownMenuSubContent>
                                                        </DropdownMenuSub>
                                                    </DropdownMenuContent>
                                                </DropdownMenu>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>

                        <ul className="grid gap-2 md:hidden" data-test="order-cards">
                            {list.rows.map((order) => (
                                <li key={order.id}>
                                    <Link href={`${LIST}/${order.id}`} className="bg-card rounded-xl shadow-border-small grid gap-1 bg-card px-3 py-2" data-test={`order-card-${order.number}`}>
                                        <span className="flex items-baseline justify-between gap-2">
                                            <bdi dir="ltr" className="tabular-nums text-label-14 text-foreground">
                                                {order.number}
                                            </bdi>
                                            <span className="text-end">
                                                <Money value={order.total} className="text-label-14" />
                                                {order.shippingFeePending ? <span className="block text-copy-13 text-muted-foreground">{t(`${W}.orders.before_shipping`)}</span> : null}
                                            </span>
                                        </span>
                                        <span className="text-copy-13 text-muted-foreground">
                                            <CustomerName customer={order.customer} /> · <Time value={order.placedAt} focusable={false} />
                                            {allStores ? <span className="uppercase"> · {order.storeCode}</span> : null}
                                        </span>
                                        <StateBadges status={order.status} payment={order.payment} shipment={order.shipment} short={order.shortOfStock} fee={order.shippingFeePending ? t(`${W}.orders.fee_pending`) : null} overdue={order.isOverdue} dealership={order.byDealership} />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </>
                )}

                {page.next !== null ? <LoadMoreButton loading={list.loading} onClick={() => list.more(LIST, query({ after: page.next ?? '' }), ['orders', 'next'])} /> : null}
            </div>
        </AdminLayout>
    );
}

export function CustomerName({ customer }: { customer: OrderCustomerData }) {
    const t = useTranslator();

    return customer.deleted || customer.name === null ? <span className="text-muted-foreground">{t(`${W}.deleted_customer`)}</span> : <>{customer.name}</>;
}
