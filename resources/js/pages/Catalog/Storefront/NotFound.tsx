import { Link, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyTitle } from '@/components/ui/empty';
import { StorefrontLayout } from '@/layouts/StorefrontLayout';
import { useTranslator } from '@/lib/t';
import type { SharedProps } from '@/types/page';

/*
| A shop address that is not a page here (catalog.md §4.5): a slug that never existed, a draft, a
| category listing nothing in this store, an inactive brand - answered 404 in the shop's frame, its
| menu and search box still there to go on with. It says the shop's one not-found sentence, as the shop's
| error page does: "This page isn't available. Check the address, or go back to the store."
| (errors.shop.sentence.404; owner, 2026-10-20).
*/

export default function NotFound() {
    const t = useTranslator();
    const { shop, locale } = usePage<SharedProps>().props;

    return (
        <StorefrontLayout title={t('catalog::shop.not_found.title')}>
            <Empty className="bg-transparent py-16 shadow-none" data-test="not-found">
                <EmptyHeader>
                    <EmptyTitle className="text-heading-24 text-foreground">
                        <h1>{t('catalog::shop.not_found.title')}</h1>
                    </EmptyTitle>
                    <EmptyDescription className="text-copy-14 text-muted-foreground">{t('errors.shop.sentence.404')}</EmptyDescription>
                </EmptyHeader>
                <EmptyContent>
                    <Button asChild>
                        <Link href={shop ? `/${shop.code}/${locale}` : '/'}>{t('catalog::shop.not_found.back')}</Link>
                    </Button>
                </EmptyContent>
            </Empty>
        </StorefrontLayout>
    );
}
