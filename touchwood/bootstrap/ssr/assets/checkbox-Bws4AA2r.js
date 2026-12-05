import { t as cn } from "./cn-BONm1L8G.js";
import "react";
import { IconCheck, IconMinus } from "@tabler/icons-react";
import { jsx, jsxs } from "react/jsx-runtime";
import { Checkbox } from "radix-ui";
// resources/js/components/ui/checkbox.tsx
function Checkbox$1({ className, ...props }) {
	return /* @__PURE__ */ jsx(Checkbox.Root, {
		"data-slot": "checkbox",
		className: cn("peer group/checkbox relative flex size-4 shrink-0 items-center justify-center rounded-sm border border-gray-alpha-700 bg-background transition-shadow outline-none after:absolute after:-inset-x-3 after:-inset-y-2 group-has-disabled/field:opacity-50 focus-visible:focus-ring disabled:cursor-not-allowed disabled:opacity-50", "data-[state=unchecked]:hover:border-primary data-[state=checked]:border-primary data-[state=checked]:bg-primary data-[state=checked]:hover:border-primary-hover data-[state=checked]:hover:bg-primary-hover data-[state=checked]:text-primary-foreground dark:data-[state=checked]:bg-primary", "data-[state=indeterminate]:border-primary data-[state=indeterminate]:bg-primary data-[state=indeterminate]:text-primary-foreground", "aria-invalid:border-red-800 aria-invalid:shadow-error-input aria-invalid:aria-checked:border-primary", className),
		...props,
		children: /* @__PURE__ */ jsxs(Checkbox.Indicator, {
			forceMount: true,
			"data-slot": "checkbox-indicator",
			className: "grid place-content-center text-current transition-none data-[state=unchecked]:invisible",
			children: [/* @__PURE__ */ jsx(IconMinus, {
				className: "hidden size-3 stroke-primary-foreground group-data-[state=indeterminate]/checkbox:block",
				strokeWidth: 2.5
			}), /* @__PURE__ */ jsx(IconCheck, {
				className: "size-3 stroke-primary-foreground group-data-[state=indeterminate]/checkbox:hidden",
				strokeWidth: 2.5
			})]
		})
	});
}
export { Checkbox$1 as t };
