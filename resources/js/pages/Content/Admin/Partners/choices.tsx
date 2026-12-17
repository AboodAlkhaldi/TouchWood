import { IconX } from '@tabler/icons-react';
import type { DocumentState } from '@/components/content/document-form';
import { StaticSelect } from '@/components/StaticSelect';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Field, FieldDescription, FieldError, FieldLabel, FieldLegend, FieldSet } from '@/components/ui/field';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Switch } from '@/components/ui/switch';
import { useInLanguage } from '@/lib/in-language';
import { useTranslator } from '@/lib/t';
import type { PartnerCategoryData } from '@/types/generated/Modules/Content/Presentation/Http/Resource';

/*
| A partner's page's parts fetched once it is drawn (Form.tsx): the kind as two radios and "Show on the home strip" as a
| switch, each alone on its row (rules/inputs.md); and the categories it worked on - chips, each removable, and a select
| of the switched-on categories not picked yet, 20 at most (changes-2026-12.md §2.2).
*/

/** The kind and the strip's switch. */
export function KindAndStrip({ state }: { state: DocumentState }) {
    const t = useTranslator();
    const { form, errors } = state;

    return (
        <>
            <FieldSet className="gap-2" data-test="partner_kind">
                <FieldLegend variant="label">{t('content::admin_partners.fields.kind')}</FieldLegend>
                <FieldDescription>{t('content::admin_partners.fields.kind_helper')}</FieldDescription>
                <RadioGroup value={form.data.partner_kind} onValueChange={(value) => form.setData('partner_kind', value)} className="flex flex-wrap gap-4">
                    {(['PARTNER', 'DEALERSHIP'] as const).map((kind) => (
                        <Field key={kind} orientation="horizontal" className="w-auto">
                            <RadioGroupItem value={kind} id={`partner_kind-${kind}`} data-test={`partner_kind-${kind}`} />
                            <FieldLabel htmlFor={`partner_kind-${kind}`} className="font-medium">
                                {t(`content::admin_partners.kind.${kind}`)}
                            </FieldLabel>
                        </Field>
                    ))}
                </RadioGroup>
                {errors.partner_kind ? <FieldError>{errors.partner_kind}</FieldError> : null}
            </FieldSet>
            <Field orientation="horizontal" className="w-auto">
                <Switch id="on_strip" checked={form.data.on_strip} onCheckedChange={(on) => form.setData('on_strip', on)} data-test="on_strip" />
                <div className="grid gap-1">
                    <FieldLabel htmlFor="on_strip" className="font-medium">
                        {t('content::admin_partners.fields.on_strip')}
                    </FieldLabel>
                    <FieldDescription>{t('content::admin_partners.fields.on_strip_helper')}</FieldDescription>
                </div>
            </Field>
        </>
    );
}

/** The categories it worked on (Q13 (a)): shown on its page as tiles opening our category pages. */
export function CategoriesField({ state, choices }: { state: DocumentState; choices: PartnerCategoryData[] }) {
    const t = useTranslator();
    const name = useInLanguage();
    const { form, errors } = state;
    const picked = form.data.categories;
    const choiceOf = (id: string) => choices.find((category) => category.id === id);
    const offered = choices.filter((category) => category.active && !picked.includes(category.id));

    return (
        <FieldSet className="min-w-0 gap-3" data-test="categories">
            <FieldLegend variant="label">{t('content::admin_partners.fields.categories')}</FieldLegend>
            <FieldDescription>{t('content::admin_partners.fields.categories_helper')}</FieldDescription>
            {picked.length === 0 ? (
                <p className="text-copy-14 text-muted-foreground">{t('content::admin_partners.fields.no_categories')}</p>
            ) : (
                <ul className="flex flex-wrap gap-2">
                    {picked.map((id) => {
                        const choice = choiceOf(id);
                        const label = choice === undefined ? id : name(choice.pathAr, choice.pathEn);

                        return (
                            <li key={id}>
                                <Badge variant="secondary" className="gap-1 pe-1 text-label-13" data-test={`category-${id}`}>
                                    {label}
                                    {choice !== undefined && !choice.active ? <span className="text-muted-foreground">{`· ${t('content::admin_partners.fields.category_off')}`}</span> : null}
                                    <Button type="button" variant="ghost" size="icon-xs" aria-label={t('content::admin_documents.fields.remove_named', { name: label })} onClick={() => form.setData('categories', picked.filter((each) => each !== id))}>
                                        <IconX aria-hidden="true" />
                                    </Button>
                                </Badge>
                            </li>
                        );
                    })}
                </ul>
            )}
            {picked.length >= 20 ? (
                <p className="text-copy-14 text-muted-foreground">{t('content::admin_partners.fields.categories_full')}</p>
            ) : (
                <StaticSelect
                    id="add-category"
                    aria-label={t('content::admin_partners.fields.add_category')}
                    placeholder={t('content::admin_partners.fields.add_category')}
                    options={offered.map((category) => ({ value: category.id, label: name(category.pathAr, category.pathEn) }))}
                    value={null}
                    onValueChange={(id) => form.setData('categories', [...picked, id])}
                    className="max-w-md"
                    data-test="add-category"
                />
            )}
            {errors.categories ? <FieldError>{errors.categories}</FieldError> : null}
        </FieldSet>
    );
}
