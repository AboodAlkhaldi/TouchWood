import { IconChevronDown } from "@tabler/icons-react";
import { Jt as CollapsibleTrigger, Kt as Collapsible, Mn as ThemeToggle, at as LanguageSwitch, qt as CollapsibleContent, rt as ContentLink } from "../ssr.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/components/shop/FooterParts.tsx
/** On a phone each column folds under its title, so the links are never a heap. */
function FooterFolds({ columns, store, locale, fallbackTitle }) {
	return /* @__PURE__ */ jsx("div", {
		className: "grid border-t border-border sm:hidden",
		"data-test": "footer-folds",
		children: columns.map((column, index) => /* @__PURE__ */ jsxs(Collapsible, {
			className: "border-b border-border",
			children: [/* @__PURE__ */ jsxs(CollapsibleTrigger, {
				className: "group flex min-h-12 w-full items-center justify-between text-label-14 font-semibold text-foreground hover:text-primary",
				"data-test": "footer-fold",
				children: [column.title || fallbackTitle, /* @__PURE__ */ jsx(IconChevronDown, {
					"aria-hidden": "true",
					className: "size-4 transition-transform group-data-[state=open]:rotate-180"
				})]
			}), /* @__PURE__ */ jsx(CollapsibleContent, { children: /* @__PURE__ */ jsx("nav", {
				"aria-label": column.title || fallbackTitle,
				className: "pb-3",
				children: /* @__PURE__ */ jsx("ul", {
					className: "grid",
					children: column.links.map((item) => /* @__PURE__ */ jsx("li", { children: /* @__PURE__ */ jsx(ContentLink, {
						link: item.link,
						store,
						locale,
						className: "flex min-h-10 items-center text-copy-14 text-muted-foreground hover:text-foreground hover:underline underline-offset-4",
						children: item.text
					}) }, item.link + item.text))
				})
			}) })]
		}, index))
	});
}
/** The theme switch and the language, for everybody, signed in or not (the account menu and the drawer keep theirs). */
function FooterPreferences({ shop, locale, url, alternate }) {
	return /* @__PURE__ */ jsxs("div", {
		className: "flex flex-wrap items-center gap-3",
		"data-test": "footer-preferences",
		children: [/* @__PURE__ */ jsx(ThemeToggle, {
			to: "/preferences",
			size: "small"
		}), /* @__PURE__ */ jsx(LanguageSwitch, {
			shop,
			locale,
			url,
			alternate,
			test: "footer-language"
		})]
	});
}
export { FooterPreferences, FooterFolds as default };
