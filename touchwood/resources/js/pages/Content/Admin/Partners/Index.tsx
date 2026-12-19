import { useRef } from 'react';
import { Link, router } from '@inertiajs/react';
import { StateBadge } from '@/components/content/list';
import { MoveItems, SortableList } from '@/components/content/sortable';
import { FormError } from '@/components/FormError';
import { Note } from '@/components/Note';
import { MoreButton } from '@/components/RowMenu';
import { StoreFilter } from '@/components/StoreFilter';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyTitle } from '@/components/ui/empty';
import { AdminLayout } from '@/layouts/AdminLayout';
import { useInLanguage } from '@/lib/in-language';
import { useTranslator } from '@/lib/t';
import type { PartnersPageData } from '@/types/generated/Modules/Content/Presentation/Http/Resource';

/*
| Content › Partners (changes-2026-12.md §2.5; content.md §1.13b): the store's partners, each row its logo, name, kind,
| country, state and whether it is on the home strip; the whole row opens its page. **The rows' order is the strip's**:
| dragged, or moved to the top or the bottom from the row's ⋯ (the strip shows the published ones ticked for it, from
| 6). A note while none is published - the shop's partners pages stay hidden till then - and how many the strip shows.
*/

const BASE = '/admin/content/partners';

export default function Index({ stores, storeCode, storeId, partners, onStrip, stripMinimum }: PartnersPageData) {
    const t = useTranslator();
    const name = useInLanguage();
    const more = useRef<HTMLButtonElement>(null);
    const create = `${BASE}/new?store=${encodeURIComponent(storeCode)}`;
    const ids = partners.map((partner) => partner.id);
    const order = (next: string[]) => router.post(`${BASE}/order`, { store: storeId, ids: next }, { preserveScroll: true });
    const published = partners.some((partner) => partner.status === 'PUBLISHED');

    return (
        <AdminLayout
            title={t('content::admin_partners.title')}
            subtitle={t('content::admin_partners.subtitle')}
            action={
                <Button asChild>
                    <Link href={create} data-test="new-document">
                        {t('content::admin_partners.new')}
                    </Link>
                </Button>
            }
        >
            <div className="grid min-w-0 grid-cols-1 gap-4">
                <FormError />
                <StoreFilter stores={stores.map((store) => ({ code: store.code, name: store.name, isActive: store.isOn }))} value={storeCode} className="max-w-xs" />
                {partners.length > 0 && !published ? (
                    <Note size="small" data-test="partners-hidden">
                        {t('content::admin_partners.hidden')}
                    </Note>
                ) : null}
                {partners.length > 0 ? (
                    <p className="text-copy-14 text-muted-foreground" data-test="strip-count">
                        {onStrip < stripMinimum ? t('content::admin_partners.strip_short', { count: onStrip, min: stripMinimum }) : t('content::admin_partners.strip_count', { count: onStrip })}
                    </p>
                ) : null}
                {partners.length === 0 ? (
                    <Empty data-test="documents-empty">
                        <EmptyHeader>
                            <EmptyTitle className="text-heading-16 text-foreground">{t('content::admin_partners.empty')}</EmptyTitle>
                            <EmptyDescription>{t('content::admin_partners.empty_body')}</EmptyDescription>
                        </EmptyHeader>
                        <EmptyContent>
                            <Button asChild>
                                <Link href={create}>{t('content::admin_partners.new')}</Link>
                            </Button>
                        </EmptyContent>
                    </Empty>
                ) : (
                    <SortableList
                        testPrefix="partner"
                        onChange={order}
                        items={partners.map((partner, at) => {
                            const named = name(partner.nameAr, partner.nameEn ?? partner.nameAr);
                            const country = name(partner.countryAr, partner.countryEn ?? partner.countryAr);

                            return {
                                id: partner.id,
                                label: named,
                                content: (
                                    <Link href={`${BASE}/${partner.id}`} className="flex min-w-0 flex-1 items-center gap-3 hover:underline" data-test={`document-${partner.id}`}>
                                        <span className="grid h-10 w-23 shrink-0 place-items-center overflow-hidden rounded-md border border-border bg-card">
                                            {partner.logo?.thumbnail ? <img src={partner.logo.thumbnail} alt="" className="max-h-full max-w-full object-contain" /> : null}
                                        </span>
                                        <span className="grid min-w-0 gap-0.5">
                                            <span className="truncate text-label-14 text-foreground">{named}</span>
                                            <span className="truncate text-copy-13 text-muted-foreground">{[t(`content::admin_partners.kind.${partner.kind}`), country].filter((part) => part !== '').join(' · ')}</span>
                                        </span>
                                    </Link>
                                ),
                                extra: (
                                    <span className="flex items-center gap-2">
                                        {partner.onStrip ? (
                                            <Badge variant="secondary" className="max-sm:hidden" data-test={`on-strip-${at}`}>
                                                {t('content::admin_partners.on_strip')}
                                            </Badge>
                                        ) : null}
                                        <StateBadge state={partner.status} />
                                        <DropdownMenu>
                                            <DropdownMenuTrigger asChild>
                                                <MoreButton ref={more} name={named} data-test={`partner-more-${at}`} />
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent align="end" className="min-w-48">
                                                <DropdownMenuItem asChild>
                                                    <Link href={`${BASE}/${partner.id}`}>{t('content::admin_partners.open')}</Link>
                                                </DropdownMenuItem>
                                                <MoveItems first={at === 0} last={at === partners.length - 1} onTop={() => order([partner.id, ...ids.filter((id) => id !== partner.id)])} onBottom={() => order([...ids.filter((id) => id !== partner.id), partner.id])} testPrefix="partner-move" />
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    </span>
                                ),
                            };
                        })}
                    />
                )}
            </div>
        </AdminLayout>
    );
}
