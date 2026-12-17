import { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import { ActionButton } from '@/components/ActionButton';
import { PairFields } from '@/components/content/parts';
import { markFields, TranslateAllButton, useReadTick, useTranslation, type Pair } from '@/components/content/translate';
import { FormError } from '@/components/FormError';
import { Note } from '@/components/Note';
import { useLeaveGuard } from '@/components/SaveBar';
import { AdminLayout } from '@/layouts/AdminLayout';
import { useTranslator } from '@/lib/t';
import { useChecks } from '@/lib/use-checks';
import type { HomeSectionPageData } from '@/types/generated/Modules/Content/Presentation/Http/Resource';
import type { SharedProps } from '@/types/page';

/*
| The logos band's own page (content.md §1.4 #8, §4.4 W1; changes-2026-12.md §2.4): its heading alone. **Its logos are the
| store's partners** - the published ones ticked "Show on the home strip", in the order dragged on Content › Partners,
| each opening our partner page - so a note says how many the strip shows now and links there; the strip is drawn from 6.
*/

type Words = { ar: string; en: string };

export default function Logos({ store, section, strip, stripMinimum, translationReady }: HomeSectionPageData) {
    const t = useTranslator();
    const { errors } = usePage<SharedProps>().props as unknown as { errors: Record<string, string | undefined> };
    const settings = (Array.isArray(section.settings) ? {} : section.settings) as { heading?: { ar?: string | null; en?: string | null } };
    const [heading, setHeading] = useState<Words>({ ar: settings.heading?.ar ?? '', en: settings.heading?.en ?? '' });
    const [dirty, setDirty] = useState(false);
    const [saving, setSaving] = useState(false);
    const translation = useTranslation('homepage', store.id, translationReady, section.translationUnread);
    const tick = useReadTick(translation);
    const checks = useChecks([
        { id: 'heading_ar', label: t('content::admin_home.fields.arabic', { field: t('content::admin_home.fields.heading') }), value: heading.ar, rules: { length: { max: 80 } } },
        { id: 'heading_en', label: t('content::admin_home.fields.english', { field: t('content::admin_home.fields.heading') }), value: heading.en, rules: { required: section.isVisible && heading.ar !== '', length: { max: 80 } } },
    ]);
    const leave = useLeaveGuard(dirty, { description: t('content::admin_shared.leave') });
    const change = (apply: () => void) => {
        apply();
        setDirty(true);
    };
    const pairs: Pair[] = [{ name: 'heading', ar: heading.ar, en: heading.en, fill: (english) => change(() => setHeading((was) => ({ ...was, en: english }))) }];
    const label = t('content::admin_home.section.save');

    const send = (read = false) =>
        router.post(
            `/admin/content/home/${section.id}`,
            { ...markFields(translation, read), store: store.id, version: section.version, settings: { heading } },
            { preserveScroll: 'errors', onStart: () => setSaving(true), onFinish: () => setSaving(false), onSuccess: () => setDirty(false) },
        );

    return (
        <AdminLayout title={t('content::admin_home.type.CLIENT_LOGOS')} breadcrumbs={[{ label: t('content::admin_home.title'), href: `/admin/content/home?store=${encodeURIComponent(store.code)}` }]}>
            <form
                className="grid max-w-4xl min-w-0 gap-6"
                onSubmit={(event) => {
                    event.preventDefault();
                    checks.submit(() => (section.isVisible ? tick.ask(send, label) : send()));
                }}
                data-test="section-form"
            >
                <FormError />
                <Note size="small">{section.isVisible ? t('content::admin_home.section.shown_note') : t('content::admin_home.section.hidden_note')}</Note>
                <TranslateAllButton translation={translation} pairs={pairs} />
                <PairFields
                    name="heading"
                    labelAr={t('content::admin_home.fields.arabic', { field: t('content::admin_home.fields.heading') })}
                    labelEn={t('content::admin_home.fields.english', { field: t('content::admin_home.fields.heading') })}
                    ar={heading.ar}
                    en={heading.en}
                    onChange={(language, typed) => change(() => setHeading((was) => ({ ...was, [language]: typed })))}
                    errors={errors}
                    checks={checks}
                    translation={translation}
                />
                <Note size="small" data-test="logos-partners">
                    <span className="grid gap-1">
                        <span>{strip < stripMinimum ? t('content::admin_home.fields.logos_short', { count: strip, min: stripMinimum }) : t('content::admin_home.fields.logos_count', { count: strip })}</span>
                        <Link href={`/admin/content/partners?store=${encodeURIComponent(store.code)}`} className="w-fit font-medium underline underline-offset-4" data-test="open-partners">
                            {t('content::admin_home.fields.open_partners')}
                        </Link>
                    </span>
                </Note>
                <div>
                    <ActionButton type="submit" loading={saving} disabledReason={checks.reason} data-test="save-section">
                        {label}
                    </ActionButton>
                </div>
            </form>
            {translation.dialog}
            {tick.dialog}
            {leave}
        </AdminLayout>
    );
}
