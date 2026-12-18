import type { ReactNode } from 'react';
import { router } from '@inertiajs/react';
import { DateRangeField } from '@/components/DateRangeField';
import { Money } from '@/components/Money';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { figure } from '@/lib/digits';
import { useTranslator } from '@/lib/t';
import type { DealershipMoneyData } from '@/types/generated/Modules/Shipping/Presentation/Http/Resource';
import { D } from './note';

/*
| A dealership's Money block (changes-2026-12.md §3.8 #1, owner 2026-12-17): over the days chosen - this month so far to
| start with, in the address (`?from=…&to=…`) - its orders that count and their totals, what it was paid and the refunds
| through it. Shown only to a reader who may see the store's money (`sales.order.view`).
*/

export function MoneyBlock({ money, storeCode, locale }: { money: DealershipMoneyData; storeCode: string; locale: string }) {
    const t = useTranslator();
    const choose = (from: string, to: string) => {
        if (from !== '' && to !== '') {
            router.get(window.location.pathname, { store: storeCode, from, to }, { preserveScroll: true, preserveState: true });
        }
    };
    const figures: [string, ReactNode, string][] = [
        [t(`${D}.money.orders`), figure(locale, money.orders), 'money-orders'],
        [t(`${D}.money.orders_total`), <Money key="total" value={money.ordersTotal} />, 'money-orders-total'],
        [t(`${D}.money.paid_to`), <Money key="paid" value={money.paidTo} />, 'money-paid-to'],
        [t(`${D}.money.refunds_through`), <Money key="refunds" value={money.refundsThrough} />, 'money-refunds-through'],
    ];

    return (
        <Card data-test="dealership-money">
            <CardHeader>
                <CardTitle className="text-heading-16 text-foreground">{t(`${D}.money.title`)}</CardTitle>
                <CardDescription className="text-copy-14 text-muted-foreground">{t(`${D}.money.body`)}</CardDescription>
            </CardHeader>
            <CardContent className="grid gap-4">
                <div className="max-w-sm">
                    <DateRangeField
                        id="money-days"
                        label={t(`${D}.money.days`)}
                        from={money.from}
                        until={money.to}
                        onChange={choose}
                        timeZone={money.timezone}
                        words={{
                            any: t(`${D}.money.any_date`),
                            presets: { today: t(`${D}.money.preset_today`), week: t(`${D}.money.preset_week`), month: t(`${D}.money.preset_month`), monthToDate: t(`${D}.money.preset_month_to_date`) },
                            helper: t(`${D}.money.days_helper`),
                        }}
                    />
                </div>
                <dl className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    {figures.map(([label, value, test]) => (
                        <div key={test} className="grid gap-1">
                            <dt className="text-copy-13 text-muted-foreground">{label}</dt>
                            <dd className="text-heading-20 tabular-nums text-foreground" data-test={test}>
                                {value}
                            </dd>
                        </div>
                    ))}
                </dl>
            </CardContent>
        </Card>
    );
}
