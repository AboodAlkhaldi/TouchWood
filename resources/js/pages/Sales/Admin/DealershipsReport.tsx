import { router, usePage } from '@inertiajs/react';
import { DateRangeField } from '@/components/DateRangeField';
import { Money } from '@/components/Money';
import { Note } from '@/components/Note';
import { PhoneCards } from '@/components/PhoneCards';
import { StoreFilter } from '@/components/StoreFilter';
import { Card, CardContent } from '@/components/ui/card';
import { Empty, EmptyDescription, EmptyHeader, EmptyTitle } from '@/components/ui/empty';
import { Table, TableBody, TableCell, TableFooter, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { AdminLayout } from '@/layouts/AdminLayout';
import { figure } from '@/lib/digits';
import { useTranslator } from '@/lib/t';
import type { DealershipMoneyRowData, DealershipsReportPage } from '@/types/generated/Modules/Sales/Presentation/Http/Resource';
import type { SharedProps } from '@/types/page';

/*
| The Dealerships report (changes-2026-12.md §3.8 #2, owner 2026-12-17, R4-2 (c)): every dealership of the store side by
| side over the days chosen - its orders that count and their totals, what it was paid and the refunds through it - then
| their total. The store and the days are in the address; the server reads the days in the store's own time.
*/

const R = 'sales::admin_dealerships_report';

export default function DealershipsReport({ storeCode, stores, from, to, rows, total, byDealerships, storeTimezone }: DealershipsReportPage) {
    const t = useTranslator();
    const { locale } = usePage<SharedProps>().props;
    const choose = (first: string, last: string) => {
        if (first !== '' && last !== '') {
            router.get('/admin/reports/dealerships', { store: storeCode, from: first, to: last }, { preserveScroll: true });
        }
    };
    const figures = (row: DealershipMoneyRowData) => [
        [t(`${R}.orders`), figure(locale, row.orders)],
        [t(`${R}.orders_total`), <Money key="total" value={row.ordersTotal} />],
        [t(`${R}.paid_to`), <Money key="paid" value={row.paidTo} />],
        [t(`${R}.refunds_through`), <Money key="refunds" value={row.refundsThrough} />],
    ] as const;

    return (
        <AdminLayout title={t(`${R}.title`)} subtitle={t(`${R}.subtitle`)}>
            <div className="grid gap-4">
                <Card className="gap-0 py-0">
                    <CardContent className="grid gap-4 px-5 py-4 sm:grid-cols-2" role="group">
                        <StoreFilter stores={stores} value={storeCode} drop={['from', 'to']} />
                        <DateRangeField
                            id="dealerships-days"
                            label={t(`${R}.days`)}
                            from={from}
                            until={to}
                            onChange={choose}
                            timeZone={storeTimezone}
                            words={{
                                any: t(`${R}.any_date`),
                                presets: { today: t(`${R}.preset_today`), week: t(`${R}.preset_week`), month: t(`${R}.preset_month`), monthToDate: t(`${R}.preset_month_to_date`) },
                                helper: t(`${R}.days_helper`),
                            }}
                        />
                    </CardContent>
                </Card>

                {byDealerships ? null : <Note data-test="dealerships-carriers">{t(`${R}.carriers`)}</Note>}

                {rows.length === 0 ? (
                    <Empty data-test="dealerships-report-empty">
                        <EmptyHeader>
                            <EmptyTitle className="text-heading-16 text-foreground">{t(`${R}.empty_title`)}</EmptyTitle>
                            <EmptyDescription className="text-copy-14 text-muted-foreground">{t(`${R}.empty`)}</EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <>
                        <div className="hidden sm:block" data-test="dealerships-report">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t(`${R}.dealership`)}</TableHead>
                                        <TableHead className="text-end">{t(`${R}.orders`)}</TableHead>
                                        <TableHead className="text-end">{t(`${R}.orders_total`)}</TableHead>
                                        <TableHead className="text-end">{t(`${R}.paid_to`)}</TableHead>
                                        <TableHead className="text-end">{t(`${R}.refunds_through`)}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rows.map((row) => (
                                        <TableRow key={row.partnerId ?? 'unassigned'} data-test="dealership-money-row">
                                            <TableCell>
                                                <bdi>{row.name}</bdi>
                                            </TableCell>
                                            {figures(row).map(([label, value]) => (
                                                <TableCell key={label} className="text-end tabular-nums">
                                                    {value}
                                                </TableCell>
                                            ))}
                                        </TableRow>
                                    ))}
                                </TableBody>
                                <TableFooter>
                                    <TableRow data-test="dealership-money-total">
                                        <TableCell className="font-semibold">{total.name}</TableCell>
                                        {figures(total).map(([label, value]) => (
                                            <TableCell key={label} className="text-end font-semibold tabular-nums">
                                                {value}
                                            </TableCell>
                                        ))}
                                    </TableRow>
                                </TableFooter>
                            </Table>
                        </div>
                        <PhoneCards
                            test="dealerships-report"
                            cards={[...rows, total].map((row, index) => ({
                                id: row.partnerId ?? (index === rows.length ? 'total' : 'unassigned'),
                                title: <bdi>{row.name}</bdi>,
                                lines: figures(row).map(([label, value]) => (
                                    <span key={label}>
                                        {label}: {value}
                                    </span>
                                )),
                            }))}
                        />
                        <p className="text-copy-13 text-muted-foreground">{t(`${R}.note`)}</p>
                    </>
                )}
            </div>
        </AdminLayout>
    );
}
