import { lazy, Suspense, useEffect, useState, type ReactNode } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { shopHref } from '@/components/content/ContentLink';
import type { Block } from '@/components/content/marks';
import { ContentBlocks } from '@/components/shop/ContentBlocks';
import { Gallery } from '@/components/shop/Gallery';
import { ProductCards, useCardFacts } from '@/components/shop/ProductCards';
import { ShopPhoto, type PhotoSizes } from '@/components/shop/ShopPhoto';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { StorefrontLayout } from '@/layouts/StorefrontLayout';
import { useLink } from '@/lib/routes';
import { useTranslator } from '@/lib/t';
import type { ShopCardData } from '@/types/generated/Modules/Catalog/Presentation/Http/Resource';
import type { ShopPartnerPageData } from '@/types/generated/Modules/Content/Presentation/Http/Resource';
import type { SharedProps } from '@/types/page';

/*
| A partner's page (changes-2026-12.md §2.3; content.md §1.13b), as a project's: the logo, the name, the kind's label and
| the city; the projects' gallery and viewer for its photos; two columns, the about and the contact box - its phones as
| `tel:` links, its opening hours, its website (a new tab, `noopener noreferrer`), its address and the map, which loads
| from Google only when Show Map is pressed (MapBox); then the categories it worked on as tiles opening our category
| pages, and its products as the shop's cards.
*/

type Tile = { name: string; slug: string; photo: PhotoSizes | null };

// The map's box comes once the page is in the browser (the page's 60 KB, JavaScriptBudgetTest): it loads nothing from
// Google itself until Show Map is pressed (MapBox).
const MapBox = lazy(() => import('@/components/shop/MapBox').then((module) => ({ default: module.MapBox })));

export default function Partner(props: ShopPartnerPageData) {
    const t = useTranslator();
    const link = useLink();
    const [drawn, setDrawn] = useState(false);
    const { shop, locale } = usePage<SharedProps>().props;
    const store = shop?.code ?? '';
    const products = props.products as unknown as ShopCardData[];
    const facts = useCardFacts(props.cardFacts, products[0]?.productId);
    const images = props.images as Record<number, { src: string | null; width: number | null; height: number | null }>;
    const photos = props.photos as unknown as PhotoSizes[];
    const logo = props.logo as PhotoSizes | null;
    const tiles = props.categories as Tile[];
    const place = [props.city, props.country].filter(Boolean).join(locale === 'ar' ? '، ' : ', ');
    // A line of the contact box: its name over its value, only when it has one.
    const fact = (name: 'phones' | 'hours' | 'address', value: ReactNode) =>
        value ? (
            <div className="grid gap-1 text-copy-14 break-words whitespace-pre-line text-foreground" data-test={`partner-${name}`}>
                <span className="text-label-13 text-muted-foreground">{t(`content::shop.partner.${name}`)}</span>
                {value}
            </div>
        ) : null;
    // The map's link is set whenever the map is (a place to show).
    const contact = props.phones.length > 0 || props.hours || props.website || props.addressLine || props.mapLink;

    useEffect(() => setDrawn(true), []);

    return (
        <StorefrontLayout title={props.head.title} address={props.address} head={props.head}>
            <article className="grid w-full min-w-0 grid-cols-1 gap-8" data-test="content-partner">
                <header className="grid grid-cols-1 gap-3">
                    <Link href={link('storefront.content.partners')} className="text-label-13 text-muted-foreground underline-offset-4 hover:underline">
                        {t('content::shop.partner.back')}
                    </Link>
                    <div className="flex min-w-0 flex-wrap items-center gap-4">
                        {logo ? (
                            <span className="grid h-19.5 w-45 shrink-0 place-items-center rounded-lg border border-border bg-card p-2" data-test="partner-logo">
                                <ShopPhoto photo={logo} size="card" alt={props.name} eager className="h-15.5 w-41 object-contain" />
                            </span>
                        ) : null}
                        <div className="grid min-w-0 gap-2">
                            <h1 className="text-heading-32 break-words text-foreground">{props.name}</h1>
                            <ul className="flex flex-wrap items-center gap-2" data-test="partner-chips">
                                <li>
                                    <Badge variant="secondary" className="text-label-13" data-test="chip-kind">
                                        {t(`content::shop.partner.kinds.${props.kind}`)}
                                    </Badge>
                                </li>
                                {place !== '' ? (
                                    <li className="min-w-0 max-w-full">
                                        <Badge variant="secondary" className="max-w-full text-label-13 break-words whitespace-normal" data-test="chip-place">
                                            {place}
                                        </Badge>
                                    </li>
                                ) : null}
                            </ul>
                        </div>
                    </div>
                </header>

                <Gallery photos={photos} videos={[]} label={t('content::shop.partner.photos')} viewerTitle={t('content::shop.partner.viewer_title')} />

                <div className={contact ? 'grid min-w-0 grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]' : 'grid min-w-0 grid-cols-1'} data-test="partner-columns">
                    <div className="max-w-3xl min-w-0" data-test="partner-about">
                        <ContentBlocks blocks={props.blocks as unknown as Block[]} image={(ref) => images[ref] ?? null} href={(to) => shopHref(to, store, locale)?.href ?? null} />
                    </div>
                    {contact ? (
                        <aside className="min-w-0 content-start" aria-label={t('content::shop.partner.contact')} data-test="partner-contact">
                            <Card>
                                <CardContent className="grid grid-cols-1 gap-4">
                                    {fact(
                                        'phones',
                                        props.phones.length > 0 ? (
                                            <ul className="grid gap-1">
                                                {props.phones.map((phone) => (
                                                    <li key={phone}>
                                                        <a href={`tel:${phone}`} dir="ltr" className="text-label-14 text-primary underline-offset-4 hover:underline" data-test="partner-phone">
                                                            {phone}
                                                        </a>
                                                    </li>
                                                ))}
                                            </ul>
                                        ) : null,
                                    )}
                                    {fact('hours', props.hours)}
                                    {props.website ? (
                                        <a href={props.website} target="_blank" rel="noopener noreferrer" className="w-fit text-label-14 text-primary underline-offset-4 hover:underline" data-test="partner-website">
                                            {t('content::shop.partner.website')}
                                        </a>
                                    ) : null}
                                    {fact('address', props.addressLine)}
                                    {drawn ? (
                                        <Suspense fallback={null}>
                                            <MapBox
                                                map={props.map}
                                                link={props.mapLink}
                                                words={{ show: t('content::shop.partner.show_map'), note: t('content::shop.partner.map_note'), open: t('content::shop.partner.open_map'), title: t('content::shop.partner.map_title', { name: props.name }) }}
                                            />
                                        </Suspense>
                                    ) : null}
                                </CardContent>
                            </Card>
                        </aside>
                    ) : null}
                </div>

                {tiles.length > 0 ? (
                    <section className="grid gap-4" data-test="partner-categories">
                        <h2 className="text-heading-20 text-foreground">{t('content::shop.partner.categories')}</h2>
                        <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                            {tiles.map((tile) => (
                                <li key={tile.slug}>
                                    <Link href={link('storefront.catalog.category', { slug: tile.slug })} className="group grid overflow-hidden rounded-xl bg-card shadow-border-small" data-test="partner-category">
                                        <ShopPhoto photo={tile.photo} size="card" alt="" className="aspect-[4/3] w-full" />
                                        <span className="truncate p-3 text-label-14 text-foreground group-hover:underline">{tile.name}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </section>
                ) : null}

                {products.length > 0 ? (
                    <section className="grid gap-4" data-test="content-products">
                        <h2 className="text-heading-20 text-foreground">{t('content::shop.partner.products')}</h2>
                        <ProductCards facts={facts} cards={products} />
                    </section>
                ) : null}
            </article>
        </StorefrontLayout>
    );
}
