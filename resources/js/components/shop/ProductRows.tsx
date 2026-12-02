import { Link, usePage } from '@inertiajs/react';
import { CardButton, CardPriceLine } from '@/components/shop/ProductCards';
import { ShopPhoto } from '@/components/shop/ShopPhoto';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { figure } from '@/lib/digits';
import { useLink } from '@/lib/routes';
import { useTranslator } from '@/lib/t';
import type { ShopCardData } from '@/types/generated/Modules/Catalog/Presentation/Http/Resource';
import type { SharedProps } from '@/types/page';

/**
 * The technical list for contractors (shop-design.md §5.3, C7): photo · product and brand · size · how sold · price · the
 * card's button. No code, no stock. Drawn from a tablet up; on a phone the page shows the grid.
 */
export function ProductRows({ cards, test = 'card-row' }: { cards: ShopCardData[]; test?: string }) {
    const t = useTranslator();
    const link = useLink();
    const { locale, staffView } = usePage<SharedProps>().props;
    const head = 'h-auto border-b border-border bg-transparent px-3 py-2 text-start font-medium whitespace-normal text-muted-foreground';
    const cell = 'border-b border-border px-3 py-3 whitespace-normal';

    return (
        <Table className="border-separate border-spacing-0 text-start text-copy normal-nums [&_td_[data-slot=button]]:text-button" data-test="product-rows">
            <TableHeader>
                <TableRow className="text-label-12 text-muted-foreground">
                    <TableHead scope="col" className={`w-20 ${head} ps-0`}>
                        <span className="sr-only">{t('catalog::shop.view.photo')}</span>
                    </TableHead>
                    <TableHead scope="col" className={head}>{t('catalog::shop.view.product')}</TableHead>
                    <TableHead scope="col" className={`w-28 ${head}`}>{t('catalog::shop.view.size')}</TableHead>
                    <TableHead scope="col" className={`w-36 ${head}`}>{t('catalog::shop.filters.sides')}</TableHead>
                    <TableHead scope="col" className={`w-48 ${head}`}>{t('catalog::shop.view.price')}</TableHead>
                    <TableHead scope="col" className={`w-44 ${head} pe-0`}>
                        <span className="sr-only">{t('catalog::shop.view.buy')}</span>
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {cards.map((card) => {
                    const href = link('storefront.catalog.product', { slug: card.slug });
                    // How it is sold to this viewer: an individual's wholesale line is not theirs to buy (the card says so).
                    const retail = card.price !== null && (card.price.now !== null || card.price.from !== null);
                    const wholesale = card.price !== null && card.price.wholesaleFrom !== null;

                    return (
                        <TableRow key={card.productId} className="align-middle" data-test={test}>
                            <TableCell className={`${cell} ps-0`}>
                                <Link href={href} className="block size-16 overflow-hidden rounded-md bg-gray-100" aria-label={card.name} tabIndex={-1}>
                                    <ShopPhoto photo={card.photo} size="card" alt="" className="size-full object-contain" />
                                </Link>
                            </TableCell>
                            <TableCell className={cell}>
                                {card.brand ? <span className="block text-label-12 text-muted-foreground">{card.brand}</span> : null}
                                <Link href={href} className="line-clamp-2 text-label-14 text-foreground hover:underline" data-test="card-name">
                                    {card.name}
                                </Link>
                            </TableCell>
                            <TableCell className={`tabular-nums ${cell} text-copy-13 text-foreground`} data-test="row-sizes">
                                {card.sizes <= 1 ? t('catalog::shop.view.one_size') : t('catalog::shop.view.sizes', { count: figure(locale, card.sizes) })}
                            </TableCell>
                            <TableCell className={`${cell} text-copy-13 text-foreground`} data-test="row-sold">
                                {[retail ? t('catalog::shop.filters.retail') : null, wholesale ? t('catalog::shop.filters.wholesale') : null].filter(Boolean).join(' · ')}
                            </TableCell>
                            <TableCell className={cell}>
                                <CardPriceLine card={card} />
                            </TableCell>
                            <TableCell className={`${cell} pe-0`}>
                                <span className="grid">
                                    <CardButton card={card} href={href} staffView={Boolean(staffView)} />
                                </span>
                            </TableCell>
                        </TableRow>
                    );
                })}
            </TableBody>
        </Table>
    );
}
