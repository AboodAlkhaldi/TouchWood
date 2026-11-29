import { usePage } from '@inertiajs/react';
import { AdminLayout } from '@/layouts/AdminLayout';
import { AddressLines } from '@/components/AddressLines';
import { Money } from '@/components/Money';
import { W } from '@/components/sales/admin';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { figure, intlLocale } from '@/lib/digits';
import { useTranslator } from '@/lib/t';
import type { PrintPage } from '@/types/generated/Modules/Sales/Presentation/Http/Resource';
import type { SharedProps } from '@/types/page';

/*
| P3 - an order's packing slip (sales.md §4.1; handoff §12.6): an order confirmation and packing document, never
| a tax invoice - one slip, with the codes, for the warehouse (the owner's R1-47). The browser's own print, in the
| panel's frame like every page; the frame and the Print button are left off the paper (app.css).
*/

export default function Print(slip: PrintPage) {
    const t = useTranslator();
    const { locale } = usePage<SharedProps>().props;
    // Someone other than the account holder receives: the slip names whose phone it is.
    const other = slip.recipientName !== '' && slip.recipientName !== slip.contactName;
    const placed = new Intl.DateTimeFormat(intlLocale(locale), { dateStyle: 'medium', timeStyle: 'short', timeZone: slip.storeTimezone }).format(new Date(slip.placedAt));
    // [label, amount, shown at 0, taken off]: a summary line with nothing in it is not shown (R2-15).
    const rows: [string, PrintPage['total'] | string, boolean, boolean][] = [
        [t(`${W}.show.subtotal`), slip.grossSubtotal, true, false],
        [t(`${W}.show.savings`), slip.savings, false, true],
        [t(`${W}.print.coupon`), slip.couponDiscount, false, true],
        [t(`${W}.print.points`), slip.pointsDiscount, false, true],
        [t(`${W}.show.shipping`), slip.shippingFeePending ? t(`${W}.show.shipping_pending`) : slip.shipping, true, false],
        [`${t(`${W}.show.vat`)} (${figure('en', slip.vatRateBasisPoints / 100)}%)`, slip.vat, true, false],
    ];

    return (
        <AdminLayout
            title={t(`${W}.print.title`, { number: slip.number })}
            subtitle={`${slip.storeName} · ${placed}`}
            breadcrumbs={[{ label: t(`${W}.orders.title`), href: '/admin/orders' }, { label: slip.number, href: `/admin/orders/${slip.id}` }]}
            action={
                <Button type="button" className="print:hidden" onClick={() => window.print()} data-test="print-now">
                    {t(`${W}.print.print`)}
                </Button>
            }
        >
            <div className="grid max-w-3xl gap-6 text-foreground print:bg-white print:text-black">
                <header className="flex flex-wrap items-start justify-between gap-4 border-b border-border pb-4">
                    <div className="grid gap-0.5 text-copy-14">
                        <span className="text-label-14">{slip.recipientName === '' ? slip.contactName : slip.recipientName}</span>
                        {/* The courier calls the account holder (access.md amendment 89): named beside the number when someone else receives. */}
                        <span data-test="slip-phone">
                            {t(`${W}.print.account_phone`)}:{' '}
                            {other ? (
                                <>
                                    <bdi>{slip.contactName}</bdi> ·{' '}
                                </>
                            ) : null}
                            <bdi dir="ltr" className="tabular-nums">
                                {slip.contactPhone}
                            </bdi>
                        </span>
                        <AddressLines text={slip.address} />
                    </div>
                </header>

                <Table className="text-copy-14">
                    <TableHeader>
                        <TableRow>
                            <TableHead>{t(`${W}.show.lines`)}</TableHead>
                            <TableHead>{t(`${W}.show.code`)}</TableHead>
                            <TableHead className="text-end">{t(`${W}.show.pieces`)}</TableHead>
                            <TableHead className="text-end">{t(`${W}.show.line_total`)}</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {slip.lines.map((line) => (
                            <TableRow key={line.id} data-test="slip-line">
                                <TableCell className="align-top whitespace-normal">
                                    <span className="block">
                                        {line.gift ? `${t(`${W}.show.gift`)}: ` : ''}
                                        {line.name}
                                    </span>
                                    <span className="block text-copy-13 text-muted-foreground">
                                        {line.values}
                                        {line.values === '' ? '' : ' · '}
                                        {t(`${W}.mode.${line.mode}`)}
                                    </span>
                                </TableCell>
                                <TableCell className="align-top">
                                    <bdi dir="ltr">{line.code}</bdi>
                                </TableCell>
                                <TableCell className="align-top text-end tabular-nums">{figure('en', line.quantity)}</TableCell>
                                <TableCell className="align-top text-end">
                                    <Money value={line.total} />
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>

                <dl className="ms-auto grid w-full max-w-xs gap-1 text-copy-14">
                    {rows
                        .filter(([, value, always]) => always || (typeof value !== 'string' && value.minor !== 0))
                        .map(([label, value, , minus]) => (
                            <div key={label} className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">{label}</dt>
                                <dd>
                                    {minus ? <span aria-hidden="true">− </span> : null}
                                    {typeof value === 'string' ? value : <Money value={value} />}
                                </dd>
                            </div>
                        ))}
                    <div className="flex justify-between gap-3 border-t border-border pt-1 text-label-16">
                        <dt>{slip.shippingFeePending ? t(`${W}.show.total_before`) : t(`${W}.show.total`)}</dt>
                        <dd>
                            <Money value={slip.total} />
                        </dd>
                    </div>
                </dl>
                <p className="text-copy-13 text-muted-foreground">
                    {t(`${W}.show.way_to_pay`)}: {t(`${W}.way.${slip.wayToPay}`)}
                </p>
                {slip.box === null ? null : (
                    <p className="text-copy-14" data-test="slip-box">
                        {t(`${W}.show.box`)}: {slip.box.byHand ? t(`${W}.show.by_hand`) : <bdi>{slip.box.name}</bdi>}
                        {slip.box.byHand && slip.box.reason !== null ? <span className="block text-copy-13 text-muted-foreground">{t(`${W}.show.box_reason.${slip.box.reason}`)}</span> : null}
                    </p>
                )}
            </div>
        </AdminLayout>
    );
}
