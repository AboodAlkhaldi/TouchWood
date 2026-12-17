import { type ComponentProps, type ComponentType, lazy, Suspense, useEffect, useState } from 'react';
import { DocumentForm } from '@/components/content/document-form';
import { ImageBox } from '@/components/content/image-box';
import { httpsLinkRule, PairFields } from '@/components/content/parts';
import type { PhotosField as Photos } from '@/components/content/photos-field';
import type { ProductsField as Products } from '@/components/content/products-field';
import { TextField } from '@/components/Fields';
import type { PartnerChoice as Choice } from '@/components/content/partner-choice';
import type { VideosField as Field } from '@/components/VideosField';
import { FieldLegend, FieldSet } from '@/components/ui/field';
import { useTranslator } from '@/lib/t';
import type { DocumentFormPageData } from '@/types/generated/Modules/Content/Presentation/Http/Resource';

/*
| W9 · New Project and a project's own page (content.md §4.4, §1.13): as a page, plus its city per language, its client
| (a name per language, a logo from the library's upload box, an https link; all optional, flags-2026-11.md S4.1), its
| photos - 1 to 20, a grid dragged into order, each uploaded at once - its YouTube videos (up to 10, pasted, dragged,
| removed, a title per language: flags-2026-11.md S4.4) and up to 20 products used.
*/

// The videos' part is fetched once the page is drawn (the form's 60 KB, JavaScriptBudgetTest): first paint shows its legend.
// One that cannot be fetched leaves the legend alone, the videos kept as they are when the form is saved (the review of 5b).
const VideosField = lazy<ComponentType<ComponentProps<typeof Field>>>(() =>
    import('@/components/VideosField')
        .then((module) => ({ default: module.VideosField }))
        .catch(() => ({ default: () => null })),
);
// The partner's choice too (changes-2026-12.md §2.4), the same way: its legend first.
const PartnerChoice = lazy<ComponentType<ComponentProps<typeof Choice>>>(() =>
    import('@/components/content/partner-choice')
        .then((module) => ({ default: module.PartnerChoice }))
        .catch(() => ({ default: () => null })),
);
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
const videoTitleBox = (language: 'ar' | 'en', videoId: string) => `video_title_${language}_${videoId}`;

export default function Form(page: DocumentFormPageData) {
    const t = useTranslator();
    const [drawn, setDrawn] = useState(false);
    const waitingFor = (key: string) => (
        <FieldSet className="min-w-0">
            <FieldLegend variant="label">{t(key)}</FieldLegend>
        </FieldSet>
    );

    useEffect(() => setDrawn(true), []);

    return (
        <DocumentForm
            page={page}
            words={{
                list: t('content::admin_projects.title'),
                new: t('content::admin_projects.new'),
                item: t('content::admin_projects.item'),
                publish: t('content::admin_projects.publish'),
                unpublishMenu: t('content::admin_projects.unpublish.menu'),
                unpublishTitle: t('content::admin_projects.unpublish.title'),
                unpublishBody: t('content::admin_projects.unpublish.body'),
                unpublishConfirm: t('content::admin_projects.unpublish.confirm'),
                deleteMenu: t('content::admin_projects.delete.menu'),
                deleteTitle: t('content::admin_projects.delete.title'),
                deleteBody: t('content::admin_projects.delete.body'),
                deleteConfirm: t('content::admin_projects.delete.confirm'),
            }}
            extraChecks={(data, published) => [
                { id: 'city_ar', label: t('content::admin_projects.fields.city_ar'), value: data.city_ar, rules: { length: { max: 100 } } },
                { id: 'city_en', label: t('content::admin_projects.fields.city_en'), value: data.city_en, rules: { length: { max: 100 } } },
                { id: 'client_name_ar', label: t('content::admin_projects.fields.client_name_ar'), value: data.client_name_ar, rules: { length: { max: 100 } } },
                { id: 'client_name_en', label: t('content::admin_projects.fields.client_name_en'), value: data.client_name_en, rules: { length: { max: 100 } } },
                { id: 'client_link', label: t('content::admin_projects.fields.client_link'), value: data.client_link, rules: { own: httpsLinkRule } },
                // Each video's titles as every pair (Words::pair): Arabic before English, English to publish, 100 characters.
                ...data.videos.flatMap((video) => [
                    { id: videoTitleBox('ar', video.videoId), label: t('content::admin_projects.fields.video_title_ar'), value: video.titleAr, rules: { required: video.titleEn.trim() !== '', length: { max: 100 } } },
                    { id: videoTitleBox('en', video.videoId), label: t('content::admin_projects.fields.video_title_en'), value: video.titleEn, rules: { required: published && video.titleAr.trim() !== '', length: { max: 100 } } },
                ]),
            ]}
        >
            {(state) => {
                const { form, errors, checks, translation, set, clientLogo, setClientLogo, photos, setPhotos, products, setProducts, uploadKind, storeId } = state;

                return (
                    <>
                        <PairFields name="city" labelAr={t('content::admin_projects.fields.city_ar')} labelEn={t('content::admin_projects.fields.city_en')} helper={t('content::admin_projects.fields.city_rule')} ar={form.data.city_ar} en={form.data.city_en} onChange={set('city')} errors={errors} checks={checks} translation={translation} />
                        <PairFields name="client_name" labelAr={t('content::admin_projects.fields.client_name_ar')} labelEn={t('content::admin_projects.fields.client_name_en')} helper={t('content::admin_projects.fields.client_name_rule')} ar={form.data.client_name_ar} en={form.data.client_name_en} onChange={set('client_name')} errors={errors} checks={checks} translation={translation} />
                        <ImageBox id="client_logo" label={t('content::admin_projects.fields.client_logo')} helper={t('content::admin_projects.fields.client_logo_helper')} kind={uploadKind} store={storeId} image={clientLogo} onChange={setClientLogo} size={{ width: 360, height: 156, png: true }} error={errors.client_logo} />
                        <TextField id="client_link" type="url" dir="ltr" label={t('content::admin_projects.fields.client_link')} helper={t('content::admin_projects.fields.client_link_helper')} value={form.data.client_link} onChange={(event) => form.setData('client_link', event.target.value)} error={errors.client_link} check={checks.box('client_link', errors.client_link)} data-test="client_link" />
                        {/* The partner it was made with (changes-2026-12.md §2.4): its "With" chip then opens the partner's page. */}
                        {drawn ? (
                            <Suspense fallback={waitingFor('content::admin_projects.fields.partner')}>
                                <PartnerChoice state={state} partners={page.partners} />
                            </Suspense>
                        ) : (
                            waitingFor('content::admin_projects.fields.partner')
                        )}
                        {drawn ? (
                            <Suspense fallback={waitingFor('content::admin_projects.fields.photos')}>
                                <PhotosField photos={photos} onChange={setPhotos} kind={uploadKind} store={storeId} error={errors.photos} />
                            </Suspense>
                        ) : (
                            waitingFor('content::admin_projects.fields.photos')
                        )}
                        {drawn ? (
                            <Suspense fallback={waitingFor('content::admin_projects.fields.videos')}>
                                <VideosField
                                    videos={form.data.videos}
                                    onChange={(next) => form.setData('videos', next)}
                                    titleBox={videoTitleBox}
                                    words={{
                                        legend: t('content::admin_projects.fields.videos'),
                                        helper: t('content::admin_projects.fields.videos_helper'),
                                        link: t('content::admin_projects.fields.video_link'),
                                        linkHelper: t('content::admin_projects.fields.video_link_helper'),
                                        add: t('content::admin_projects.fields.add_video'),
                                        titleAr: t('content::admin_projects.fields.video_title_ar'),
                                        titleEn: t('content::admin_projects.fields.video_title_en'),
                                        none: t('content::admin_projects.fields.no_videos'),
                                        max: t('content::admin_projects.fields.videos_full'),
                                        pasteKey: 'content::admin_projects.fields.video_paste',
                                        onceKey: 'content::admin_projects.fields.video_once',
                                        video: (number) => t('content::admin_projects.fields.video', { number }),
                                        removeNamed: (name) => t('content::admin_documents.fields.remove_named', { name }),
                                    }}
                                    checks={checks}
                                    errors={errors}
                                    max={10}
                                />
                            </Suspense>
                        ) : (
                            waitingFor('content::admin_projects.fields.videos')
                        )}
                        {drawn ? (
                            <Suspense fallback={waitingFor('content::admin_documents.fields.products')}>
                                <ProductsField products={products} onChange={setProducts} max={20} search="/admin/content/projects/products" store={storeId} error={errors.products} />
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
