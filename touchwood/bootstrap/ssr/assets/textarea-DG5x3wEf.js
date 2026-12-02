import { t as cn } from "./cn-BONm1L8G.js";
import "react";
import { jsx } from "react/jsx-runtime";
// resources/js/components/ui/textarea.tsx
function Textarea({ className, ...props }) {
	return /* @__PURE__ */ jsx("textarea", {
		"data-slot": "textarea",
		className: cn("flex field-sizing-content min-h-16 w-full rounded-md border border-input bg-background px-2.5 py-2 text-sm outline-none hover-control:border-gray-alpha-500 placeholder:text-gray-700", "focus-visible:border-focus focus-visible:shadow-focus-input", "aria-invalid:border-red-800 aria-invalid:shadow-error-input", "disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-700 dark:disabled:bg-gray-alpha-200", className),
		...props
	});
}
export { Textarea as t };
