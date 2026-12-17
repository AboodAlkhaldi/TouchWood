import { Link } from '@inertiajs/react';
import { ShopPhoto, type PhotoSizes } from '@/components/shop/ShopPhoto';
import { Badge } from '@/components/ui/badge';
import { Empty, EmptyContent, EmptyHeader, EmptyTitle } from '@/components/ui/empty';
import { Button } from '@/components/ui/button';
import { StorefrontLayout } from '@/layouts/StorefrontLayout';
import { useLink } from '@/lib/routes';
import { useTranslator } from '@/lib/t';
import type { ShopPartnersPageData } from '@/types/generated/Modules/Content/Presentation/Http/Resource';

/*
| The partners (changes-2026-12.md §2.3; content.md §1.13b): each published partner's logo, name, kind and place, in the
| home strip's order, filtered by kind and by country (owner Q14 (a)) - chips that are links, so a filtered list has its
| own address. No page at all until the first partner is published (P6).
*/

const SHOP_KINDS: Record<string, string> = { PARTNER: 'client', DEALERSHIP: 'dealership' };

type Partner = { id: string; kind: string; name: string; slug: string; city: string | null; country: string | null; logo: PhotoSizes | null };

export default function Partners(props: ShopPartnersPageData) {
    const t = useTranslator();
    const link = useLink();
    const partners = props.partners as Partner[];
    // The address says client or dealership; the code's kind stays PARTNER (owner 2026-12-17).
    const href = (kind: string | null, country: string | null) => link('storefront.content.partners', { ...(kind === null ? {} : { kind: SHOP_KINDS[kind] ?? kind.toLowerCase() }), ...(country === null ? {} : { country }) });
    const chip = (key: string, label: string, chosen: boolean, to: string) => (
        <li key={key}>
            <Badge asChild variant={chosen ? 'default' : 'outline'} className="text-label-13">
                <Link href={to} preserveScroll aria-current={chosen ? 'true' : undefined} data-test={`filter-${key}`}>
                    {label}
                </Link>
            </Badge>
        </li>
    );

    return (
        <StorefrontLayout title={props.head.title} address={props.address} head={props.head}>
            <div className="grid gap-6" data-test="partners">
                <h1 className="text-heading-32 text-foreground">{t('content::shop.partners.title')}</h1>
                {props.kinds.length > 1 ? (
                    <nav aria-label={t('content::shop.partners.kind')}>
                        <ul className="flex flex-wrap gap-2" data-test="filter-kinds">
                            {chip('kind-all', t('content::shop.partners.all_kinds'), props.kind === null, href(null, props.country))}
                            {props.kinds.map((kind) => chip(`kind-${kind}`, t(`content::shop.partner.kinds.${kind}`), props.kind === kind, href(kind, props.country)))}
                        </ul>
                    </nav>
                ) : null}
                {props.countries.length > 1 ? (
                    <nav aria-label={t('content::shop.partners.country')}>
                        <ul className="flex flex-wrap gap-2" data-test="filter-countries">
                            {chip('country-all', t('content::shop.partners.all_countries'), props.country === null, href(props.kind, null))}
                            {props.countries.map((country) => chip(`country-${country}`, country, props.country === country, href(props.kind, country)))}
                        </ul>
                    </nav>
                ) : null}
                {partners.length === 0 ? (
                    <Empty data-test="partners-empty">
                        <EmptyHeader>
                            <EmptyTitle className="text-heading-16 text-foreground">{t('content::shop.partners.empty')}</EmptyTitle>
                        </EmptyHeader>
                        <EmptyContent>
                            <Button asChild variant="outline">
                                <Link href={href(null, null)}>{t('content::shop.partners.clear')}</Link>
                            </Button>
                        </EmptyContent>
                    </Empty>
                ) : (
                    <ul className="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                        {partners.map((partner) => (
                            <li key={partner.id}>
                                <Link href={link('storefront.content.partner', { slug: partner.slug })} className="group grid h-full grid-cols-1 content-start gap-3 rounded-xl border border-border bg-card p-4" data-test="partner-card">
                                    <span className="grid h-19.5 place-items-center">
                                        <ShopPhoto photo={partner.logo} size="card" alt="" className="h-15.5 w-41 max-w-full object-contain" />
                                    </span>
                                    <span className="grid grid-cols-1 gap-1">
                                        <span className="text-heading-16 break-words text-foreground group-hover:underline">{partner.name}</span>
                                        <span className="text-copy-14 break-words text-muted-foreground">{[t(`content::shop.partner.kinds.${partner.kind}`), partner.city, partner.country].filter(Boolean).join(' · ')}</span>
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </StorefrontLayout>
    );
}
