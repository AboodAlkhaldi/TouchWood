import { t as cn } from "./cn-BONm1L8G.js";
import "react";
import { jsx } from "react/jsx-runtime";
import { Switch } from "radix-ui";
// resources/js/components/ui/switch.tsx
function Switch$1({ className, size = "default", ...props }) {
	return /* @__PURE__ */ jsx(Switch.Root, {
		"data-slot": "switch",
		"data-size": size,
		className: cn("peer group/switch relative inline-flex shrink-0 items-center rounded-full p-0.5 shadow-xs transition-all outline-none after:absolute after:-inset-x-3 after:-inset-y-2 focus-visible:focus-ring aria-invalid:shadow-error-input data-[size=default]:h-5 data-[size=default]:w-9 data-[size=sm]:h-4 data-[size=sm]:w-7 data-[state=checked]:bg-switch-on data-[state=unchecked]:bg-gray-600 data-[state=unchecked]:hover:bg-gray-700 hover:shadow-[0_0_0_3px_var(--gray-alpha-300)] data-disabled:cursor-not-allowed data-disabled:opacity-50", className),
		...props,
		children: /* @__PURE__ */ jsx(Switch.Thumb, {
			"data-slot": "switch-thumb",
			className: "pointer-events-none block rounded-full bg-background shadow-xs ring-0 transition-transform group-data-[size=default]/switch:size-4 group-data-[size=sm]/switch:size-3 data-[state=unchecked]:translate-x-0 group-data-[size=default]/switch:data-[state=checked]:translate-x-4 group-data-[size=sm]/switch:data-[state=checked]:translate-x-3 rtl:group-data-[size=default]/switch:data-[state=checked]:-translate-x-4 rtl:group-data-[size=sm]/switch:data-[state=checked]:-translate-x-3 dark:data-[state=checked]:bg-white dark:data-[state=unchecked]:bg-foreground"
		})
	});
}
export { Switch$1 as t };
