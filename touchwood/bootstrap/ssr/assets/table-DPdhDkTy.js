import { t as cn } from "./cn-BONm1L8G.js";
import "react";
import { jsx } from "react/jsx-runtime";
// resources/js/components/ui/table.tsx
function Table({ className, containerClassName, ...props }) {
	return /* @__PURE__ */ jsx("div", {
		"data-slot": "table-container",
		className: cn("relative w-full overflow-x-auto", containerClassName),
		children: /* @__PURE__ */ jsx("table", {
			"data-slot": "table",
			className: cn("w-full caption-bottom text-label-12 tabular-nums [&_td_[data-slot=badge]]:text-label-12 [&_td_[data-slot=button]]:text-button-12", className),
			...props
		})
	});
}
function TableHeader({ className, ...props }) {
	return /* @__PURE__ */ jsx("thead", {
		"data-slot": "table-header",
		className: cn("[&_tr]:border-b", className),
		...props
	});
}
function TableBody({ className, ...props }) {
	return /* @__PURE__ */ jsx("tbody", {
		"data-slot": "table-body",
		className: cn("[&_tr:last-child]:border-0", className),
		...props
	});
}
function TableRow({ className, ...props }) {
	return /* @__PURE__ */ jsx("tr", {
		"data-slot": "table-row",
		className: cn("border-b data-[state=selected]:bg-gray-alpha-200", className),
		...props
	});
}
function TableHead({ className, ...props }) {
	return /* @__PURE__ */ jsx("th", {
		"data-slot": "table-head",
		className: cn("h-11 bg-table-head px-3 text-start align-middle text-label-12 font-semibold whitespace-nowrap text-gray-1000 [&:has([role=checkbox])]:pe-0", className),
		...props
	});
}
function TableCell({ className, ...props }) {
	return /* @__PURE__ */ jsx("td", {
		"data-slot": "table-cell",
		className: cn("px-3 py-2.5 align-middle whitespace-nowrap in-[.table-fixed]:whitespace-normal in-[.table-fixed]:wrap-break-word [&:has([role=checkbox])]:pe-0", className),
		...props
	});
}
function TableCaption({ className, ...props }) {
	return /* @__PURE__ */ jsx("caption", {
		"data-slot": "table-caption",
		className: cn("mt-4 text-label-12 text-muted-foreground", className),
		...props
	});
}
export { TableHead as a, TableCell as i, TableBody as n, TableHeader as o, TableCaption as r, TableRow as s, Table as t };
