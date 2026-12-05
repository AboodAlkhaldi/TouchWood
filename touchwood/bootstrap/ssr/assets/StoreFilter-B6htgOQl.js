import { n as useTranslator } from "./t-Da8CTZFi.js";
import { n as SelectField } from "./Fields-D9PthTTP.js";
import { router } from "@inertiajs/react";
import { jsx } from "react/jsx-runtime";
// resources/js/components/StoreFilter.tsx
function StoreFilter({ stores, value, all = false, drop = [], className }) {
	const t = useTranslator();
	if (stores.length + (all ? 1 : 0) < 2) return null;
	const choose = (code) => {
		const params = new URLSearchParams(window.location.search);
		if (code === "") params.delete("store");
		else params.set("store", code);
		params.delete("page");
		for (const name of drop) params.delete(name);
		const query = params.toString();
		router.get(`${window.location.pathname}${query === "" ? "" : `?${query}`}`, {}, { preserveScroll: true });
	};
	return /* @__PURE__ */ jsx(SelectField, {
		id: "store-filter",
		label: t("admin.store.label"),
		value: value ?? "",
		onValueChange: choose,
		className,
		"data-test": "store-filter",
		options: [...all ? [{
			value: "",
			label: t("admin.store.all")
		}] : [], ...stores.map((store) => ({
			value: store.code,
			label: store.isActive ? store.name : t("admin.store.option_off", { store: store.name })
		}))]
	});
}
export { StoreFilter as t };
