import { type ComponentProps, type ComponentType, type KeyboardEvent, lazy, Suspense, useEffect, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { DocumentForm } from '@/components/content/document-form';
import { ImageBox } from '@/components/content/image-box';
import { httpsLinkRule, PairFields } from '@/components/content/parts';
import type { PhotosField as Photos } from '@/components/content/photos-field';
import type { ProductsField as Products } from '@/components/content/products-field';
import { TextField } from '@/components/Fields';
import { FieldDescription, FieldError, FieldLegend, FieldSet } from '@/components/ui/field';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { toLatinDigits } from '@/lib/digits';
import { useTranslator } from '@/lib/t';
import type { DocumentFormPageData } from '@/types/generated/Modules/Content/Presentation/Http/Resource';
import type * as Choices from './choices';

/*
| Content › Partners, a partner's own page (changes-2026-12.md §2.2, §2.5; content.md §1.13b): as a project's - name,
| address per language, about in the text editor, photos (0 to 20), products (up to 20), SEO - plus its kind, logo (a
| 360 x 156 PNG, as the strip's tiles; required to publish), "Show on the home strip", country, city, address line and
| opening hours per language, the place on the map pasted from Google Maps, up to three phones (one at least for a
| dealership), its website (https only) and the categories it worked on.
|
| The page's tabs sit under its header (P8): **Page**, and a saved dealership's others - Shipping's **Orders**, another
| address beside this one with its own Save - which the server sends in `partnerTabs` when the reader may open them
| (changes-2026-12.md §2.5; content.md §1.13b). Each is a link: Content never draws another module's form.
*/

// The kind's radios, the strip's switch and the categories' picker are fetched once the page is drawn (the form's 60 KB,
// JavaScriptBudgetTest), as the projects' videos are: first paint shows their legends. One that cannot be fetched leaves
// the legend alone, the values kept as they are when the form is saved.
// The products' picker too, with its search dialog: its legend first.
const ProductsField = lazy<ComponentType<ComponentProps<typeof Products>>>(() =>
    import('@/components/content/products-field')
        .then((module) => ({ default: module.ProductsField }))
        .catch(() => ({ default: () => null })),
);
// The photos' grid too, with its dragging (the form's 60 KB): its legend first, as the videos'.
const PhotosField = lazy<ComponentType<ComponentProps<typeof Photos>>>(() =>
    import('@/components/content/photos-field')
        .then((module) => ({ default: module.PhotosField }))
        .catch(() => ({ default: () => null })),
);
const parts = () => import('./choices');
const KindAndStrip = lazy<ComponentType<ComponentProps<typeof Choices.KindAndStrip>>>(() =>
    parts()
        .then((module) => ({ default: module.KindAndStrip }))
        .catch(() => ({ default: () => null })),
);
const CategoriesField = lazy<ComponentType<ComponentProps<typeof Choices.CategoriesField>>>(() =>
    parts()
        .then((module) => ({ default: module.CategoriesField }))
        .catch(() => ({ default: () => null })),
);

export default function Form(page: DocumentFormPageData) {
    const t = useTranslator();
    const [drawn, setDrawn] = useState(false);
    const tabs = (
        <Tabs value="page" activationMode="manual" className="min-w-0">
            <TabsList className="max-w-full min-w-0 overflow-x-auto" aria-label={t('content::admin_partners.tabs_label')}>
                <TabsTrigger value="page" data-test="tab-page" className="flex-none px-3">
                    {t('content::admin_partners.tabs.page')}
                </TabsTrigger>
                {page.partnerTabs.map((tab) => (
                    <TabsTrigger key={tab.key} value={tab.key} asChild className="flex-none px-3">
                        <Link
                            href={tab.href}
                            data-test={`tab-${tab.key}`}
                            // Space, which a link ignores, opens it too, as a tab should (Geist's Tabs).
                            onKeyDown={(event: KeyboardEvent<HTMLAnchorElement>) => {
                                if (event.key === ' ') {
                                    event.preventDefault();
                                    router.visit(tab.href);
                                }
                            }}
                        >
                            {tab.label}
                        </Link>
                    </TabsTrigger>
                ))}
            </TabsList>
        </Tabs>
    );
    const waitingFor = (key: string) => (
        <FieldSet className="min-w-0">
            <FieldLegend variant="label">{t(key)}</FieldLegend>
        </FieldSet>
    );

    useEffect(() => setDrawn(true), []);

    return (
        <DocumentForm
            page={page}
            above={tabs}
            words={{
                list: t('content::admin_partners.title'),
                new: t('content::admin_partners.new'),
                item: t('content::admin_partners.item'),
                publish: t('content::admin_partners.publish'),
                unpublishMenu: t('content::admin_partners.unpublish.menu'),
                unpublishTitle: t('content::admin_partners.unpublish.title'),
                unpublishBody: t('content::admin_partners.unpublish.body'),
                unpublishConfirm: t('content::admin_partners.unpublish.confirm'),
                deleteMenu: t('content::admin_partners.delete.menu'),
                deleteTitle: t('content::admin_partners.delete.title'),
                deleteBody: t('content::admin_partners.delete.body'),
                deleteConfirm: t('content::admin_partners.delete.confirm'),
                titleAr: t('content::admin_partners.fields.name_ar'),
                titleEn: t('content::admin_partners.fields.name_en'),
                titleRule: t('content::admin_partners.fields.name_rule'),
                bodyAr: t('content::admin_partners.fields.about_ar'),
                bodyEn: t('content::admin_partners.fields.about_en'),
            }}
            extraChecks={(data, published) => [
                ...(['country', 'city', 'address', 'hours'] as const).flatMap((box) => {
                    const max = box === 'address' || box === 'hours' ? 200 : 100;

                    return [
                        { id: `${box}_ar`, label: t(`content::admin_partners.fields.${box}_ar`), value: data[`${box}_ar`], rules: { length: { max } } },
                        { id: `${box}_en`, label: t(`content::admin_partners.fields.${box}_en`), value: data[`${box}_en`], rules: { required: published && data[`${box}_ar`].trim() !== '', length: { max } } },
                    ];
                }),
                ...data.phones.map((phone, at) => ({ id: `phone_${at}`, label: t('content::admin_partners.fields.phone', { number: at + 1 }), value: phone, rules: { phone: true, required: at === 0 && published && data.partner_kind === 'DEALERSHIP' } })),
                { id: 'website', label: t('content::admin_partners.fields.website'), value: data.website, rules: { own: httpsLinkRule } },
            ]}
        >
            {(state) => {
                const { form, errors, checks, translation, set, logo, setLogo, photos, setPhotos, products, setProducts, uploadKind, storeId } = state;

                return (
                    <>
                        {drawn ? (
                            <Suspense fallback={waitingFor('content::admin_partners.fields.kind')}>
                                <KindAndStrip state={state} />
                            </Suspense>
                        ) : (
                            waitingFor('content::admin_partners.fields.kind')
                        )}
                        {/* A 41st partner ticked for the strip (40 at most). */}
                        {errors.on_strip ? <FieldError>{errors.on_strip}</FieldError> : null}
                        <ImageBox id="logo" label={t('content::admin_partners.fields.logo')} helper={t('content::admin_partners.fields.logo_helper')} kind={uploadKind} store={storeId} image={logo} onChange={setLogo} size={{ width: 360, height: 156, png: true }} error={errors.logo} />
                        <PairFields name="country" labelAr={t('content::admin_partners.fields.country_ar')} labelEn={t('content::admin_partners.fields.country_en')} ar={form.data.country_ar} en={form.data.country_en} onChange={set('country')} errors={errors} checks={checks} translation={translation} />
                        <PairFields name="city" labelAr={t('content::admin_partners.fields.city_ar')} labelEn={t('content::admin_partners.fields.city_en')} ar={form.data.city_ar} en={form.data.city_en} onChange={set('city')} errors={errors} checks={checks} translation={translation} />
                        <PairFields name="address" labelAr={t('content::admin_partners.fields.address_ar')} labelEn={t('content::admin_partners.fields.address_en')} helper={t('content::admin_partners.fields.address_helper')} ar={form.data.address_ar} en={form.data.address_en} onChange={set('address')} errors={errors} checks={checks} translation={translation} />
                        <TextField
                            id="map_point"
                            dir="ltr"
                            label={t('content::admin_partners.fields.map_point')}
                            helper={t('content::admin_partners.fields.map_point_helper')}
                            value={form.data.map_point}
                            onChange={(event) => form.setData('map_point', toLatinDigits(event.target.value))}
                            error={errors.map_point}
                            data-test="map_point"
                        />
                        <FieldSet className="min-w-0 gap-3" data-test="phones">
                            <FieldLegend variant="label">{t('content::admin_partners.fields.phones')}</FieldLegend>
                            <FieldDescription>{t('content::admin_partners.fields.phones_helper')}</FieldDescription>
                            <div className="grid gap-4 sm:grid-cols-3">
                                {form.data.phones.map((phone, at) => (
                                    <TextField
                                        key={at}
                                        id={`phone_${at}`}
                                        type="tel"
                                        dir="ltr"
                                        label={t('content::admin_partners.fields.phone', { number: at + 1 })}
                                        value={phone}
                                        onChange={(event) => form.setData('phones', form.data.phones.map((each, i) => (i === at ? toLatinDigits(event.target.value) : each)))}
                                        check={checks.box(`phone_${at}`, at === 0 ? errors.phones : undefined)}
                                        data-test={`phone_${at}`}
                                    />
                                ))}
                            </div>
                        </FieldSet>
                        <PairFields name="hours" rows={2} labelAr={t('content::admin_partners.fields.hours_ar')} labelEn={t('content::admin_partners.fields.hours_en')} helper={t('content::admin_partners.fields.hours_helper')} ar={form.data.hours_ar} en={form.data.hours_en} onChange={set('hours')} errors={errors} checks={checks} translation={translation} />
                        <TextField id="website" type="url" dir="ltr" label={t('content::admin_partners.fields.website')} helper={t('content::admin_partners.fields.website_helper')} value={form.data.website} onChange={(event) => form.setData('website', event.target.value)} error={errors.website} check={checks.box('website', errors.website)} data-test="website" />
                        {drawn ? (
                            <Suspense fallback={waitingFor('content::admin_projects.fields.photos')}>
                                <PhotosField photos={photos} onChange={setPhotos} kind={uploadKind} store={storeId} error={errors.photos} helper={t('content::admin_partners.fields.photos_helper')} />
                            </Suspense>
                        ) : (
                            waitingFor('content::admin_projects.fields.photos')
                        )}
                        {drawn ? (
                            <Suspense fallback={waitingFor('content::admin_partners.fields.categories')}>
                                <CategoriesField state={state} choices={page.catalogCategories} />
                            </Suspense>
                        ) : (
                            waitingFor('content::admin_partners.fields.categories')
                        )}
                        {drawn ? (
                            <Suspense fallback={waitingFor('content::admin_documents.fields.products')}>
                                <ProductsField products={products} onChange={setProducts} max={20} search="/admin/content/partners/products" store={storeId} error={errors.products} />
                            </Suspense>
                        ) : (
                            waitingFor('content::admin_documents.fields.products')
                        )}
                    </>
                );
            }}
        </DocumentForm>
    );
}
