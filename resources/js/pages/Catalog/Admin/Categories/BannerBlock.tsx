import { Checkbox } from '@/components/ui/checkbox';
import { FieldDescription, FieldGroup } from '@/components/ui/field';
import { Label } from '@/components/ui/label';
import { TextField } from '@/components/Fields';
import type { BoxCheck } from '@/lib/use-checks';
import { useTranslator } from '@/lib/t';
import type { BannerData } from '@/types/generated/Modules/Catalog/Presentation/Http/Resource';
import { ImageField } from '../ImageField';

/*
| A banner's form (changes-2026-12.md §5), shared by the category's dialog and the store's default banner: the tick "This
| image has words on it", then one photo - or, ticked, an artwork per language - and, for a category's photo, the line
| written under the slogan. A module of its own, loaded with the dialog or the card that draws it.
*/

export type BannerForm = {
    banner_has_words: boolean;
    banner_photo_media_id: string;
    banner_art_ar_media_id: string;
    banner_art_en_media_id: string;
    banner_photo: File | null;
    banner_art_ar: File | null;
    banner_art_en: File | null;
    remove_banner_photo: boolean;
    remove_banner_art_ar: boolean;
    remove_banner_art_en: boolean;
    banner_line_ar: string;
    banner_line_en: string;
};

/** The form's values for a banner it has now, or for none. */
export function bannerForm(banner: BannerData | null): BannerForm {
    return {
        banner_has_words: banner?.hasWords ?? false,
        banner_photo_media_id: banner?.photoMediaId ?? '',
        banner_art_ar_media_id: banner?.artArMediaId ?? '',
        banner_art_en_media_id: banner?.artEnMediaId ?? '',
        banner_photo: null,
        banner_art_ar: null,
        banner_art_en: null,
        remove_banner_photo: false,
        remove_banner_art_ar: false,
        remove_banner_art_en: false,
        banner_line_ar: banner?.lineAr ?? '',
        banner_line_en: banner?.lineEn ?? '',
    };
}

type Errors = Partial<Record<keyof BannerForm, string>>;

export function BannerBlock({
    idPrefix,
    data,
    set,
    current,
    errors,
    lines,
}: {
    idPrefix: string;
    data: BannerForm;
    set: (patch: Partial<BannerForm>) => void;
    /** The banner it has now, for each file's thumbnail. */
    current: BannerData | null;
    errors: Errors;
    /** A category's own line under the slogan, each language's check; none for the store's default. */
    lines?: { ar: BoxCheck; en: BoxCheck };
}) {
    const t = useTranslator();

    return (
        <FieldGroup className="gap-4" data-test={`${idPrefix}-banner`}>
            <div className="grid gap-1">
                <div className="flex items-center gap-2">
                    <Checkbox id={`${idPrefix}-has-words`} checked={data.banner_has_words} onCheckedChange={(on) => set({ banner_has_words: on === true })} data-test={`${idPrefix}-has-words`} />
                    <Label htmlFor={`${idPrefix}-has-words`} className="text-label-14">
                        {t('catalog::admin_categories.banner.has_words')}
                    </Label>
                </div>
                <FieldDescription>{t('catalog::admin_categories.banner.size')}</FieldDescription>
            </div>
            {data.banner_has_words ? (
                <div className="grid gap-4 sm:grid-cols-2">
                    <ImageField
                        id={`${idPrefix}-art-ar`}
                        label={t('catalog::admin_categories.banner.art_ar')}
                        held={data.banner_art_ar_media_id !== ''}
                        current={current?.artAr ?? null}
                        onFile={(file) => set({ banner_art_ar: file })}
                        remove={data.remove_banner_art_ar}
                        onRemove={(remove) => set({ remove_banner_art_ar: remove })}
                        error={errors.banner_art_ar_media_id}
                    />
                    <ImageField
                        id={`${idPrefix}-art-en`}
                        label={t('catalog::admin_categories.banner.art_en')}
                        held={data.banner_art_en_media_id !== ''}
                        current={current?.artEn ?? null}
                        onFile={(file) => set({ banner_art_en: file })}
                        remove={data.remove_banner_art_en}
                        onRemove={(remove) => set({ remove_banner_art_en: remove })}
                        error={errors.banner_art_en_media_id}
                    />
                </div>
            ) : (
                <>
                    <ImageField
                        id={`${idPrefix}-photo`}
                        label={t('catalog::admin_categories.banner.photo')}
                        held={data.banner_photo_media_id !== ''}
                        current={current?.photo ?? null}
                        onFile={(file) => set({ banner_photo: file })}
                        remove={data.remove_banner_photo}
                        onRemove={(remove) => set({ remove_banner_photo: remove })}
                        error={errors.banner_photo_media_id}
                    />
                    {lines !== undefined ? (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <TextField id={`${idPrefix}-line-ar`} dir="rtl" label={t('catalog::admin_categories.banner.line_ar')} helper={t('catalog::admin_categories.banner.line_helper')} value={data.banner_line_ar} check={lines.ar} onChange={(event) => set({ banner_line_ar: event.target.value })} data-test={`${idPrefix}-line-ar`} />
                            <TextField id={`${idPrefix}-line-en`} dir="ltr" label={t('catalog::admin_categories.banner.line_en')} helper={t('catalog::admin_categories.banner.line_helper')} value={data.banner_line_en} check={lines.en} onChange={(event) => set({ banner_line_en: event.target.value })} data-test={`${idPrefix}-line-en`} />
                        </div>
                    ) : null}
                </>
            )}
        </FieldGroup>
    );
}
