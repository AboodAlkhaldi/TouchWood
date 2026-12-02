import { t as cn } from "./cn-BONm1L8G.js";
import "react";
import { jsx } from "react/jsx-runtime";
// resources/js/components/ui/input.tsx
function Input({ className, type, ...props }) {
	return /* @__PURE__ */ jsx("input", {
		type,
		"data-slot": "input",
		className: cn("h-control w-full min-w-0 rounded-md border border-input bg-background px-2.5 py-1 text-sm outline-none hover-control:border-gray-alpha-500 file:inline-flex file:h-7 file:border-0 file:bg-background file:text-sm file:font-medium file:text-foreground placeholder:text-gray-700", "focus-visible:border-focus focus-visible:shadow-focus-input", "aria-invalid:border-red-800 aria-invalid:shadow-error-input", "disabled:pointer-events-none disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-700 dark:disabled:bg-gray-alpha-200", className),
		...props
	});
}
export { Input as t };
