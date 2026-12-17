import { Link, usePage } from '@inertiajs/react';
import { AdminLayout } from '@/layouts/AdminLayout';
import { FormError } from '@/components/FormError';
import { StoreFilter } from '@/components/StoreFilter';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyTitle } from '@/components/ui/empty';
import { Table, TableBody, TableCaption, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { figure } from '@/lib/digits';
import { useTranslator } from '@/lib/t';
import { tone } from '@/lib/tones';
import type { DealershipRowData, DealershipsPage } from '@/types/generated/Modules/Shipping/Presentation/Http/Resource';
import type { SharedProps } from '@/types/page';
import { OtherModeNote } from './note';
import { D, LIST, ModeCard, type Mode, nameIn } from './parts';

/*
| Shipping › Dealerships (changes-2026-12.md §3.2 #3, §3.3, §3.6; P8, P9): at the top the store's delivery and "Dealership
| orders: staff contact only", which only a Super Admin changes; in a carriers store, the note that it delivers by carriers
| with a button to Carriers. Then the store's dealerships - Content's partners of kind Dealership - each with its order
| side: its emails (for the carriers' managers only), their language, on or off, its areas; each opens its Orders tab for
| whoever manages the carriers (P9). A table on a wide screen, a card
| each on a phone.
*/

export default function Index(page: DealershipsPage) {
    const t = useTranslator();
    const mode = page.deliveryMode as Mode;

    return (
        <AdminLayout title={t(`${D}.title`)} subtitle={t(`${D}.subtitle`)}>
            <div className="grid gap-6">
                <StoreFilter stores={page.stores} value={page.storeCode} />
                <FormError />
                {mode === 'CARRIERS' ? <OtherModeNote mode="CARRIERS" storeCode={page.storeCode} /> : null}
                <ModeCard mode={mode} staffContactOnly={page.staffContactOnly} mayChange={page.mayChangeMode} storeCode={page.storeCode} />

                {page.dealerships.length === 0 ? (
                    <Empty data-test="dealerships-empty">
                        <EmptyHeader>
                            <EmptyTitle className="text-heading-16 text-foreground">{t(`${D}.empty.title`)}</EmptyTitle>
                            <EmptyDescription className="text-copy-14 text-muted-foreground">{t(`${D}.empty.body`)}</EmptyDescription>
                        </EmptyHeader>
                        <EmptyContent>
                            <Button asChild variant="outline">
                                <Link href="/admin/content/partners">{t(`${D}.empty.action`)}</Link>
                            </Button>
                        </EmptyContent>
                    </Empty>
                ) : (
                    <>
                        <ul className="grid gap-3 sm:hidden" data-test="dealership-cards">
                            {page.dealerships.map((row) => (
                                <Card key={row.id} row={row} storeCode={page.storeCode} mayOpen={page.mayManage} />
                            ))}
                        </ul>
                        <div className="bg-card hidden rounded-xl shadow-border sm:block">
                            <Table>
                                <TableCaption className="sr-only">{t(`${D}.title`)}</TableCaption>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>{t(`${D}.column.name`)}</TableHead>
                                        {page.mayManage ? <TableHead className="hidden md:table-cell">{t(`${D}.column.emails`)}</TableHead> : null}
                                        <TableHead className="hidden lg:table-cell">{t(`${D}.column.language`)}</TableHead>
                                        <TableHead>{t(`${D}.column.areas`)}</TableHead>
                                        <TableHead>{t(`${D}.column.state`)}</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {page.dealerships.map((row) => (
                                        <Row key={row.id} row={row} storeCode={page.storeCode} mayOpen={page.mayManage} />
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    </>
                )}
            </div>
        </AdminLayout>
    );
}

function useRowParts(row: DealershipRowData, storeCode: string) {
    const t = useTranslator();
    const { locale } = usePage<SharedProps>().props;
    const href = `${LIST}/${row.id}?store=${encodeURIComponent(storeCode)}`;
    const state = !row.setUp ? (
        <Badge className={tone('amber-subtle')} data-test="not-set-up">
            {t(`${D}.not_set_up`)}
        </Badge>
    ) : (
        <Badge className={tone(row.active ? 'green-subtle' : 'gray-subtle')} data-test="dealership-state">
            {t(row.active ? `${D}.active` : `${D}.inactive`)}
        </Badge>
    );

    return {
        name: nameIn(locale, row),
        href,
        state,
        areas: t(`${D}.areas_count`, { count: figure(locale, row.areas) }),
        language: row.emailLocale === null ? null : t(`${D}.language.${row.emailLocale}`),
        draft: row.published ? null : (
            <Badge className={tone('gray-subtle')} data-test="draft">
                {t(`${D}.draft`)}
            </Badge>
        ),
    };
}

function Emails({ emails }: { emails: string[] }) {
    return emails.length === 0 ? null : (
        <div className="grid gap-0.5 text-copy-14">
            {emails.map((email) => (
                <bdi key={email} dir="ltr" className="truncate">
                    {email}
                </bdi>
            ))}
        </div>
    );
}

/** Its name, a link to its Orders tab for whoever manages the carriers (P9); plain text for a viewer. */
function Name({ name, href, mayOpen, className }: { name: string; href: string; mayOpen: boolean; className: string }) {
    return mayOpen ? (
        <Link href={href} className={`${className} text-foreground underline-offset-4 hover:underline`} data-test="dealership-name">
            {name}
        </Link>
    ) : (
        <span className={`${className} text-foreground`} data-test="dealership-name">
            {name}
        </span>
    );
}

function Row({ row, storeCode, mayOpen }: { row: DealershipRowData; storeCode: string; mayOpen: boolean }) {
    const parts = useRowParts(row, storeCode);

    return (
        <TableRow data-test={`dealership-${row.id}`}>
            <TableCell>
                <span className="flex flex-wrap items-center gap-2">
                    <Name name={parts.name} href={parts.href} mayOpen={mayOpen} className="text-label-14" />
                    {parts.draft}
                </span>
            </TableCell>
            {mayOpen ? (
                <TableCell className="hidden md:table-cell">
                    <Emails emails={row.emails} />
                </TableCell>
            ) : null}
            <TableCell className="hidden text-copy-14 lg:table-cell">{parts.language}</TableCell>
            <TableCell className="text-copy-14 tabular-nums">{parts.areas}</TableCell>
            <TableCell>{parts.state}</TableCell>
        </TableRow>
    );
}

function Card({ row, storeCode, mayOpen }: { row: DealershipRowData; storeCode: string; mayOpen: boolean }) {
    const parts = useRowParts(row, storeCode);

    return (
        <li className="bg-card grid gap-2 rounded-xl p-4 shadow-border" data-test={`dealership-card-${row.id}`}>
            <span className="flex flex-wrap items-center gap-2">
                <Name name={parts.name} href={parts.href} mayOpen={mayOpen} className="break-words text-label-14" />
                {parts.draft}
                {parts.state}
            </span>
            <Emails emails={row.emails} />
            <span className="text-copy-13 text-muted-foreground">{[parts.areas, parts.language].filter(Boolean).join(' · ')}</span>
        </li>
    );
}
