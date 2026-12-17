import { AdminLayout } from '@/layouts/AdminLayout';
import { FormError } from '@/components/FormError';
import { LoadMoreButton } from '@/components/LoadMoreButton';
import { Money } from '@/components/Money';
import { PhoneCards } from '@/components/PhoneCards';
import { StoreFilter } from '@/components/StoreFilter';
import { Time } from '@/components/Time';
import { CART_WORDS as W, CartActions } from '@/components/sales/cart-actions';
import { Empty, EmptyDescription, EmptyHeader } from '@/components/ui/empty';
import { Table, TableBody, TableCaption, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { figure } from '@/lib/digits';
import { useTranslator } from '@/lib/t';
import { useLoadMore } from '@/lib/use-load-more';
import { useLocale } from '@/components/promotions/parts';
import type { StaffCartRowData, StaffCartsPageData } from '@/types/generated/Modules/Sales/Presentation/Http/Resource';

/*
| Customers › Carts (changes-2026-12.md §4.2): one store's signed-in customers' carts that hold something, the last
| change first, 25 at a time with Show More. Read only: the actions are links (the customer, a message, a call,
| WhatsApp) and none changes a cart.
*/

const LIST = '/admin/carts';

export default function Index(page: StaffCartsPageData) {
    const t = useTranslator();
    const locale = useLocale();
    const list = useLoadMore<StaffCartRowData>(page.carts, (row) => row.id);
    const items = (row: StaffCartRowData) => t(`${W}.items`, { lines: figure(locale, row.lines), pieces: figure(locale, row.pieces) });
    const actions = (row: StaffCartRowData) => <CartActions customerId={row.customerId} storeCode={page.storeCode} phone={row.phone} mayMessage={page.mayMessage && row.mayOpen} mayOpen={row.mayOpen} test={`cart-${row.id}`} />;

    return (
        <AdminLayout title={t(`${W}.title`)} subtitle={t(`${W}.subtitle`)}>
            <div className="grid gap-4">
                <FormError />
                <div className="grid sm:grid-cols-[minmax(0,1fr)_minmax(0,16rem)]">
                    <div className="sm:col-start-2">
                        <StoreFilter stores={page.stores} value={page.storeCode} />
                    </div>
                </div>

                {list.rows.length === 0 ? (
                    <Empty data-test="carts-empty">
                        <EmptyHeader>
                            <EmptyDescription className="text-copy-14 text-muted-foreground">{t(`${W}.empty`)}</EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <>
                        <div className="bg-card rounded-xl shadow-border hidden max-w-full overflow-x-auto sm:block">
                            <Table>
                                <TableCaption className="sr-only">{t(`${W}.title`)}</TableCaption>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t(`${W}.column.customer`)}</TableHead>
                                        <TableHead>{t(`${W}.column.items`)}</TableHead>
                                        <TableHead className="text-end">{t(`${W}.column.value`)}</TableHead>
                                        <TableHead>{t(`${W}.column.updated`)}</TableHead>
                                        <TableHead>{t(`${W}.column.actions`)}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {list.rows.map((row) => (
                                        <TableRow key={row.id} data-test={`cart-${row.id}`}>
                                            <TableCell>
                                                <span className="grid gap-0.5">
                                                    <span className="text-label-14 text-foreground">{row.customerName}</span>
                                                    <span className="text-copy-13 text-muted-foreground">{t(`${W}.account.${row.accountType}`)}</span>
                                                </span>
                                            </TableCell>
                                            <TableCell className="tabular-nums">{items(row)}</TableCell>
                                            <TableCell className="text-end">{row.value === null ? '—' : <Money value={row.value} />}</TableCell>
                                            <TableCell>
                                                <Time value={row.updatedAt} />
                                            </TableCell>
                                            <TableCell>{actions(row)}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                        {/* On a phone each cart a card: the customer, what is in it, its value and when, then the links. */}
                        <PhoneCards
                            test="cart"
                            cards={list.rows.map((row) => ({
                                id: row.id,
                                title: row.customerName,
                                lines: [
                                    <span key="items" className="tabular-nums">
                                        {items(row)}
                                    </span>,
                                    <span key="value">{row.value === null ? '—' : <Money value={row.value} />}</span>,
                                    <Time key="updated" value={row.updatedAt} focusable={false} />,
                                ],
                                controls: actions(row),
                            }))}
                        />
                    </>
                )}

                {page.next !== null ? <LoadMoreButton loading={list.loading} onClick={() => list.more(LIST, { store: page.storeCode, after: page.next ?? '' }, ['carts', 'next'])} /> : null}
            </div>
        </AdminLayout>
    );
}
