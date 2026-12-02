import { t as cn } from "./cn-BONm1L8G.js";
import { Suspense, forwardRef, lazy, useState } from "react";
import { IconChevronDown } from "@tabler/icons-react";
import { Fragment as Fragment$1, jsx, jsxs } from "react/jsx-runtime";
// resources/js/components/StaticSelect.tsx
var SelectButton = forwardRef(function SelectButton({ chosen, placeholder, size = "default", value, disabled, className, ...button }, ref) {
	return /* @__PURE__ */ jsxs("button", {
		ref,
		type: "button",
		role: "combobox",
		"aria-haspopup": "listbox",
		"aria-expanded": false,
		"data-slot": "static-select",
		"data-size": size,
		"data-value": value ?? "",
		disabled,
		className: cn("flex w-full min-w-0 items-center gap-1 rounded-md border border-input bg-background px-3 text-start text-sm outline-none", "h-control data-[size=sm]:h-control-sm", "hover-control:border-gray-alpha-500 focus-visible:border-focus focus-visible:shadow-focus-input", "aria-invalid:border-red-800 aria-invalid:shadow-error-input", "disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-muted-foreground", className),
		...button,
		children: [/* @__PURE__ */ jsx("span", {
			className: cn("min-w-0 flex-1 truncate", chosen === void 0 && "text-muted-foreground"),
			children: chosen?.label ?? placeholder ?? ""
		}), disabled ? null : /* @__PURE__ */ jsx(IconChevronDown, {
			"aria-hidden": "true",
			className: "size-4 shrink-0 text-muted-foreground"
		})]
	});
});
var load = () => import("./StaticSelectList-BYr02bHa.js");
/** Fetches the list's code ahead of the first open, once the page has nothing else to do. */
function preloadStaticSelect() {
	(window.requestIdleCallback ?? ((run) => window.setTimeout(run, 1500)))(() => void load());
}
var StaticSelectList = lazy(load);
function StaticSelect(props) {
	const [wanted, setWanted] = useState("no");
	const { options, value, onValueChange, placeholder, size, name, contentClassName, ...button } = props;
	const chosen = options.find((option) => option.value === (value ?? ""));
	const plain = /* @__PURE__ */ jsxs(Fragment$1, { children: [/* @__PURE__ */ jsx(SelectButton, {
		...button,
		chosen,
		placeholder,
		size,
		value,
		onPointerEnter: (event) => {
			button.onPointerEnter?.(event);
			load();
		},
		onFocus: (event) => {
			button.onFocus?.(event);
			load();
		},
		onClick: (event) => {
			button.onClick?.(event);
			setWanted("open");
		},
		onKeyDown: (event) => {
			button.onKeyDown?.(event);
			if (event.key === "ArrowDown" || event.key === "ArrowUp") {
				event.preventDefault();
				setWanted("open");
			}
		}
	}), name === void 0 ? null : /* @__PURE__ */ jsx("input", {
		type: "hidden",
		name,
		value: value ?? ""
	})] });
	if (wanted === "no") return plain;
	return /* @__PURE__ */ jsx(Suspense, {
		fallback: plain,
		children: /* @__PURE__ */ jsx(StaticSelectList, {
			...props,
			defaultOpen: wanted === "open",
			autoFocus: true
		})
	});
}
export { StaticSelect as n, preloadStaticSelect as r, SelectButton as t };
