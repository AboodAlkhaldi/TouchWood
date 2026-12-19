import { Fn as useTranslator, Z as useInLanguage, hn as SelectField } from "../ssr.js";
import { jsx } from "react/jsx-runtime";
// resources/js/components/content/partner-choice.tsx
function PartnerChoice({ state, partners }) {
	const t = useTranslator();
	const name = useInLanguage();
	const { form, errors } = state;
	const named = (partner) => name(partner.nameAr, partner.nameEn ?? partner.nameAr);
	return /* @__PURE__ */ jsx(SelectField, {
		id: "partner",
		label: t("content::admin_projects.fields.partner"),
		helper: t("content::admin_projects.fields.partner_helper"),
		options: [{
			value: "",
			label: t("content::admin_projects.fields.no_partner")
		}, ...partners.map((partner) => ({
			value: partner.id,
			label: partner.published ? named(partner) : `${named(partner)} · ${t("content::admin_projects.fields.partner_draft")}`
		}))],
		value: form.data.partner_id,
		onValueChange: (value) => form.setData("partner_id", value),
		error: errors.partner,
		className: "max-w-md",
		"data-test": "partner"
	});
}
export { PartnerChoice };
