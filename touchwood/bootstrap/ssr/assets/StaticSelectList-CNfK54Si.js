import { t as cn } from "./cn-BONm1L8G.js";
import { n as useTranslator } from "./t-Da8CTZFi.js";
import { t as SelectButton } from "./StaticSelect-BJqf-7-v.js";
import { i as PopoverTrigger, r as PopoverContent, t as Popover } from "./popover-CUg4FefG.js";
import { useEffect, useId, useMemo, useRef, useState } from "react";
import { IconCheck, IconSearch } from "@tabler/icons-react";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/components/StaticSelectList.tsx
var SEARCHABLE_FROM = 10;
function StaticSelectList({ options, value, onValueChange, placeholder, size = "default", name, disabled, className, contentClassName, "aria-invalid": invalid, defaultOpen = false, ...button }) {
	const t = useTranslator();
	const [open, setOpen] = useState(defaultOpen);
	const [query, setQuery] = useState("");
	const chosen = options.find((option) => option.value === (value ?? ""));
	const searchable = options.length >= SEARCHABLE_FROM;
	const sections = useMemo(() => {
		const wanted = query.trim().toLowerCase();
		return (wanted === "" ? options : options.filter((option) => option.label.toLowerCase().includes(wanted))).reduce((all, option) => {
			const group = option.group ?? null;
			const last = all.at(-1);
			if (last !== void 0 && last.group === group) last.options.push(option);
			else all.push({
				group,
				options: [option]
			});
			return all;
		}, []);
	}, [options, query]);
	const listed = useMemo(() => sections.flatMap((section) => section.options).filter((option) => option.disabled !== true), [sections]);
	const [active, setActive] = useState(null);
	const list = useRef(null);
	const fallbackId = useId();
	const listId = `${button.id ?? fallbackId}-list`;
	useEffect(() => {
		if (open) setActive(listed.some((option) => option.value === (value ?? "")) ? value ?? "" : listed[0]?.value ?? null);
	}, [
		open,
		listed,
		value
	]);
	useEffect(() => {
		if (open && active !== null) list.current?.querySelector(`[data-option="${CSS.escape(active)}"]`)?.scrollIntoView({ block: "nearest" });
	}, [open, active]);
	const pick = (next) => {
		setOpen(false);
		setQuery("");
		if (next !== (value ?? "")) onValueChange(next);
	};
	const move = (event) => {
		const at = listed.findIndex((option) => option.value === active);
		const to = {
			ArrowDown: at + 1,
			ArrowUp: at - 1,
			Home: 0,
			End: listed.length - 1
		}[event.key];
		if (to !== void 0) {
			event.preventDefault();
			setActive(listed[Math.min(Math.max(to, 0), listed.length - 1)]?.value ?? null);
		} else if (event.key === "Enter" && active !== null) {
			event.preventDefault();
			pick(active);
		}
	};
	return /* @__PURE__ */ jsxs(Popover, {
		open,
		onOpenChange: (next) => {
			setOpen(next);
			if (!next) setQuery("");
		},
		children: [
			/* @__PURE__ */ jsx(PopoverTrigger, {
				asChild: true,
				disabled,
				children: /* @__PURE__ */ jsx(SelectButton, {
					...button,
					chosen,
					placeholder,
					size,
					value,
					disabled,
					className,
					"aria-invalid": invalid,
					"aria-expanded": open,
					"aria-controls": open ? listId : void 0
				})
			}),
			name === void 0 ? null : /* @__PURE__ */ jsx("input", {
				type: "hidden",
				name,
				value: value ?? ""
			}),
			/* @__PURE__ */ jsx(PopoverContent, {
				align: "start",
				sideOffset: 2,
				"data-slot": "static-select-content",
				className: cn("w-auto min-w-(--radix-popover-trigger-width) max-w-[calc(100vw-var(--spacing)*4)] gap-0 p-0", searchable ? "flex max-h-80 w-(--radix-popover-trigger-width) min-w-60 flex-col overflow-hidden" : null, contentClassName),
				children: /* @__PURE__ */ jsxs("div", {
					className: "flex min-h-0 flex-col",
					onKeyDown: move,
					children: [searchable ? /* @__PURE__ */ jsx("div", {
						className: "shrink-0 border-b p-2",
						children: /* @__PURE__ */ jsxs("div", {
							className: "flex h-control items-center gap-2 rounded-md border border-input bg-background px-2.5 focus-within:border-focus focus-within:shadow-focus-input",
							children: [/* @__PURE__ */ jsx(IconSearch, {
								"aria-hidden": "true",
								className: "size-4 shrink-0 text-muted-foreground"
							}), /* @__PURE__ */ jsx("input", {
								autoFocus: true,
								value: query,
								onChange: (event) => setQuery(event.target.value),
								placeholder: t("ui.select_search"),
								"aria-label": t("ui.select_search"),
								"aria-controls": listId,
								"aria-activedescendant": active === null ? void 0 : `${listId}-${active}`,
								className: "h-full min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-gray-700"
							})]
						})
					}) : null, sections.length === 0 ? /* @__PURE__ */ jsx("p", {
						className: "px-4 py-6 text-center text-copy text-muted-foreground",
						children: t("ui.select_no_results", { query: query.trim() })
					}) : /* @__PURE__ */ jsx("div", {
						ref: list,
						id: listId,
						role: "listbox",
						tabIndex: searchable ? -1 : 0,
						autoFocus: !searchable,
						"aria-activedescendant": active === null ? void 0 : `${listId}-${active}`,
						className: cn("space-y-0.5 p-2 outline-none", searchable ? "min-h-0 overflow-y-auto" : "max-h-80 overflow-y-auto"),
						children: sections.map((section, index) => /* @__PURE__ */ jsxs("div", {
							role: "group",
							"aria-label": section.group ?? void 0,
							className: "space-y-0.5",
							children: [section.group === null ? null : /* @__PURE__ */ jsx("div", {
								className: "px-2 pt-2 pb-1 text-label-12 text-muted-foreground",
								children: section.group
							}), section.options.map((option) => /* @__PURE__ */ jsxs("div", {
								id: `${listId}-${option.value}`,
								role: "option",
								"aria-selected": option.value === (value ?? ""),
								"aria-disabled": option.disabled || void 0,
								"data-option": option.value,
								"data-active": option.value === active || void 0,
								onPointerMove: () => option.disabled ? void 0 : setActive(option.value),
								onClick: () => option.disabled ? void 0 : pick(option.value),
								className: "flex min-h-control cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-sm select-none data-active:bg-gray-alpha-200 data-active:text-primary aria-disabled:cursor-not-allowed aria-disabled:opacity-50 max-sm:min-h-11",
								children: [/* @__PURE__ */ jsx("span", {
									className: "flex size-4 shrink-0 items-center justify-center",
									children: option.value === (value ?? "") ? /* @__PURE__ */ jsx(IconCheck, {
										"aria-hidden": "true",
										className: "size-4"
									}) : null
								}), /* @__PURE__ */ jsx("span", {
									className: "min-w-0 flex-1",
									children: option.label
								})]
							}, option.value))]
						}, section.group ?? `ungrouped-${index}`))
					})]
				})
			})
		]
	});
}
export { StaticSelectList as default };
