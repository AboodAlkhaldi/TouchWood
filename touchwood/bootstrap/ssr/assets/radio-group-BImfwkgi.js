import { t as cn } from "./cn-BONm1L8G.js";
import "react";
import { IconCircle } from "@tabler/icons-react";
import { jsx } from "react/jsx-runtime";
import { RadioGroup } from "radix-ui";
// resources/js/components/ui/radio-group.tsx
function RadioGroup$1({ className, ...props }) {
	return /* @__PURE__ */ jsx(RadioGroup.Root, {
		"data-slot": "radio-group",
		className: cn("grid w-full gap-3", className),
		...props
	});
}
function RadioGroupItem({ className, ...props }) {
	return /* @__PURE__ */ jsx(RadioGroup.Item, {
		"data-slot": "radio-group-item",
		className: cn("group/radio-group-item peer relative flex aspect-square size-4 shrink-0 rounded-full border border-gray-alpha-700 bg-background outline-none after:absolute after:-inset-x-3 after:-inset-y-2 focus-visible:focus-ring disabled:cursor-not-allowed disabled:opacity-50", "data-[state=unchecked]:hover:border-primary data-[state=checked]:border-primary data-[state=checked]:bg-primary data-[state=checked]:hover:border-primary-hover data-[state=checked]:hover:bg-primary-hover data-[state=checked]:text-primary-foreground dark:data-[state=checked]:bg-primary", "aria-invalid:border-red-800 aria-invalid:shadow-error-input aria-invalid:aria-checked:border-primary", className),
		...props,
		children: /* @__PURE__ */ jsx(RadioGroup.Indicator, {
			"data-slot": "radio-group-indicator",
			className: "flex size-4 items-center justify-center",
			children: /* @__PURE__ */ jsx(IconCircle, { className: "absolute top-1/2 start-1/2 size-2 -translate-x-1/2 rtl:translate-x-1/2 -translate-y-1/2 rounded-full bg-primary-foreground" })
		})
	});
}
export { RadioGroupItem as n, RadioGroup$1 as t };
