import { Link, usePage } from '@inertiajs/react';
import { IconArrowUpRight } from '@tabler/icons-react';
import { shopHref } from '@/components/content/ContentLink';
import type { Block } from '@/components/content/marks';
import { ContentBlocks } from '@/components/shop/ContentBlocks';
import { Gallery } from '@/components/shop/Gallery';
import { ProductCards, useCardFacts } from '@/components/shop/ProductCards';
import { ShopPhoto, type PhotoSizes } from '@/components/shop/ShopPhoto';
import type { ShopVideo } from '@/components/shop/VideoTile';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { StorefrontLayout } from '@/layouts/StorefrontLayout';
import { useLink } from '@/lib/routes';
import { useTranslator } from '@/lib/t';
import type { ShopCardData } from '@/types/generated/Modules/Catalog/Presentation/Http/Resource';
import type { ShopProjectPageData } from '@/types/generated/Modules/Content/Presentation/Http/Resource';
import type { SharedProps } from '@/types/page';

/*
| H6, a project's own page (content.md §1.13, §4.5; flags-2026-11.md S4.1-S4.3, the builder's layout from the mockup, which
| has none): the title, then chips - "With <client>", the city, "Client's site" when a link is set; the gallery, the first
| photo large (two thirds) and the next two stacked beside it, every photo opening in the shop's photo viewer, and on a
| phone one large photo and a sideways strip; two columns, the story and - when a client is set - the client's box; then
| Products Used as the shop's cards. A page and a post keep Document.tsx. Its YouTube videos follow the photos in the
| gallery (S4.4): a tile with YouTube's thumbnail, a play mark and the title, which opens the viewer playing it - nothing
| else from YouTube loads before.
*/

type Client = { name: string | null; logo: PhotoSizes | null; link: string | null };

export default function Project(props: ShopProjectPageData) {
    const t = useTranslator();
    const link = useLink();
    const { shop, locale } = usePage<SharedProps>().props;
    const store = shop?.code ?? '';
    const products = props.products as unknown as ShopCardData[];
    const facts = useCardFacts(props.cardFacts, products[0]?.productId);
    const images = props.images as Record<number, { src: string | null; width: number | null; height: number | null }>;
    const photos = props.photos as unknown as PhotoSizes[];
    const videos = (props.videos ?? []) as ShopVideo[];
    const client = props.client as Client | null;
    // The client's own name, or the partner's when only a partner is picked (§2.4).
    const withName = props.clientName ?? props.partnerName ?? null;

    return (
        <StorefrontLayout title={props.head.title} address={props.address} head={props.head}>
            <article className="grid w-full min-w-0 grid-cols-1 gap-8" data-test="content-project">
                <header className="grid grid-cols-1 gap-3">
                    <Link href={link('storefront.content.projects')} className="text-label-13 text-muted-foreground underline-offset-4 hover:underline">
                        {t('content::shop.project.back')}
                    </Link>
                    <h1 className="text-heading-32 text-foreground">{props.title}</h1>
                    {withName || props.city || client?.link ? (
                        <ul className="flex flex-wrap items-center gap-2" data-test="project-chips">
                            {withName ? (
                                <li className="min-w-0 max-w-full">
                                    {/* Made with a published partner (changes-2026-12.md §2.4): the chip opens its page. */}
                                    {props.partnerSlug ? (
                                        <Badge asChild variant="secondary" className="max-w-full text-label-13 break-words whitespace-normal hover:underline">
                                            <Link href={link('storefront.content.partner', { slug: props.partnerSlug })} data-test="chip-client">
                                                {t('content::shop.project.with', { client: withName })}
                                            </Link>
                                        </Badge>
                                    ) : (
                                        <Badge variant="secondary" className="max-w-full text-label-13 break-words whitespace-normal" data-test="chip-client">
                                            {t('content::shop.project.with', { client: withName })}
                                        </Badge>
                                    )}
                                </li>
                            ) : null}
                            {props.city ? (
                                <li className="min-w-0 max-w-full">
                                    <Badge variant="secondary" className="max-w-full text-label-13 break-words whitespace-normal" data-test="chip-city">
                                        {props.city}
                                    </Badge>
                                </li>
                            ) : null}
                            {client?.link ? (
                                <li>
                                    <Badge asChild variant="outline" className="text-label-13">
                                        <a href={client.link} target="_blank" rel="noopener noreferrer" data-test="chip-link">
                                            {t('content::shop.project.client_site')}
                                            <IconArrowUpRight aria-hidden="true" className="rtl:-scale-x-100" />
                                        </a>
                                    </Badge>
                                </li>
                            ) : null}
                        </ul>
                    ) : null}
                </header>

                <Gallery photos={photos} videos={videos} label={t('content::shop.project.photos')} viewerTitle={t('content::shop.project.viewer_title')} />

                <div className={client === null ? 'grid min-w-0 grid-cols-1' : 'grid min-w-0 grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]'} data-test="project-columns">
                    <div className="max-w-3xl min-w-0" data-test="project-story">
                        <ContentBlocks blocks={props.blocks as unknown as Block[]} image={(ref) => images[ref] ?? null} href={(to) => shopHref(to, store, locale)?.href ?? null} />
                    </div>
                    {client === null ? null : <ClientBox client={client} />}
                </div>

                {products.length > 0 ? (
                    <section className="grid gap-4" data-test="content-products">
                        <h2 className="text-heading-20 text-foreground">{t('content::shop.project.products')}</h2>
                        <ProductCards facts={facts} cards={products} />
                    </section>
                ) : null}
            </article>
        </StorefrontLayout>
    );
}

/** The client's box (S4.1): the logo, the name and a link to the client's site, each only when it is set. */
function ClientBox({ client }: { client: Client }) {
    const t = useTranslator();

    return (
        <aside className="min-w-0 content-start" aria-label={t('content::shop.project.client_box')} data-test="client-box">
            <Card>
                <CardContent className="grid grid-cols-1 gap-3">
                    <span className="text-label-13 text-muted-foreground">{t('content::shop.project.client_box')}</span>
                    {client.logo ? <ShopPhoto photo={client.logo} size="card" alt={client.name ?? ''} className="h-20 w-auto max-w-full self-start object-contain" /> : null}
                    {client.name ? <span className="text-heading-16 break-words text-foreground">{client.name}</span> : null}
                    {client.link ? (
                        <a href={client.link} target="_blank" rel="noopener noreferrer" className="inline-flex w-fit items-center gap-1 text-label-14 text-primary underline-offset-4 hover:underline" data-test="client-link">
                            {t('content::shop.project.client_site')}
                            <IconArrowUpRight aria-hidden="true" className="size-4 rtl:-scale-x-100" />
                        </a>
                    ) : null}
                </CardContent>
            </Card>
        </aside>
    );
}
