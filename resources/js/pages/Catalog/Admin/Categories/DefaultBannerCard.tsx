import { useForm } from '@inertiajs/react';
import { ActionButton } from '@/components/ActionButton';
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card';
import { useTranslator } from '@/lib/t';
import type { BannerData } from '@/types/generated/Modules/Catalog/Presentation/Http/Resource';
import { BannerBlock, bannerForm } from './BannerBlock';

/*
| The store's default banner (changes-2026-12.md §5): what a category page shows when the category and every category above it
| have none, for the store the page shows - the same choice as a category's banner, a photo or artwork per language, with no
| line (the slogan is the store's, changed in Settings). Not in Settings itself: its settings hold no images. A module of
| its own, loaded when the page draws it.
*/

export function DefaultBannerCard({ banner, storeCode, storeName, disabledReason }: { banner: BannerData | null; storeCode: string; storeName: string; disabledReason: string | undefined }) {
    const t = useTranslator();
    const form = useForm({ store: storeCode, ...bannerForm(banner) });

    return (
        <Card data-test="default-banner">
            <CardHeader>
                <CardTitle className="text-heading-16">{t('catalog::admin_categories.banner.default_title')}</CardTitle>
                <CardDescription>
                    {storeName}. {t('catalog::admin_categories.banner.default_body')}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <BannerBlock idPrefix="default" data={form.data} set={(patch) => form.setData((data) => ({ ...data, ...patch }))} current={banner} errors={form.errors} />
            </CardContent>
            <CardFooter>
                <ActionButton loading={form.processing} disabledReason={disabledReason} onClick={() => form.post('/admin/categories/default-banner', { preserveScroll: true })} data-test="save-default-banner">
                    {t('catalog::admin_categories.banner.default_save')}
                </ActionButton>
            </CardFooter>
        </Card>
    );
}
