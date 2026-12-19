import type { DocumentState } from '@/components/content/document-form';
import { SelectField } from '@/components/Fields';
import { useInLanguage } from '@/lib/in-language';
import { useTranslator } from '@/lib/t';
import type { PartnerChoiceData } from '@/types/generated/Modules/Content/Presentation/Http/Resource';

/*
| The partner a project was made with (changes-2026-12.md §2.4, owner Q17 (b)): one of the store's partners, or none; the
| project's "With" chip then opens the partner's page while it is published. A draft is offered, marked. Fetched once the
| project's form is drawn (its 60 KB, JavaScriptBudgetTest).
*/

export function PartnerChoice({ state, partners }: { state: DocumentState; partners: PartnerChoiceData[] }) {
    const t = useTranslator();
    const name = useInLanguage();
    const { form, errors } = state;
    const named = (partner: PartnerChoiceData) => name(partner.nameAr, partner.nameEn ?? partner.nameAr);

    return (
        <SelectField
            id="partner"
            label={t('content::admin_projects.fields.partner')}
            helper={t('content::admin_projects.fields.partner_helper')}
            options={[{ value: '', label: t('content::admin_projects.fields.no_partner') }, ...partners.map((partner) => ({ value: partner.id, label: partner.published ? named(partner) : `${named(partner)} · ${t('content::admin_projects.fields.partner_draft')}` }))]}
            value={form.data.partner_id}
            onValueChange={(value) => form.setData('partner_id', value)}
            error={errors.partner}
            className="max-w-md"
            data-test="partner"
        />
    );
}
