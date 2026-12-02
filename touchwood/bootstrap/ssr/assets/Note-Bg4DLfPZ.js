import { t as cn } from "./cn-BONm1L8G.js";
import "react";
import { IconAlertCircle, IconAlertTriangle, IconCircleCheck, IconInfoCircle } from "@tabler/icons-react";
import { jsx, jsxs } from "react/jsx-runtime";
import { cva } from "class-variance-authority";
// resources/js/components/ui/alert.tsx
var alertVariants = cva("relative flex w-full flex-wrap items-center gap-x-4 gap-y-2 rounded-md border px-3 py-2.5 text-start text-sm", {
	variants: { variant: {
		default: "border-gray-alpha-400 bg-background text-foreground",
		info: "border-blue-400 bg-blue-100 text-blue-900 **:data-[slot=alert-description]:text-current",
		warning: "border-orange-400 bg-orange-100 text-orange-900 **:data-[slot=alert-description]:text-current",
		destructive: "border-red-400 bg-red-100 text-red-900 **:data-[slot=alert-description]:text-current",
		success: "border-green-400 bg-green-100 text-green-900 **:data-[slot=alert-description]:text-current"
	} },
	defaultVariants: { variant: "default" }
});
var ICONS = {
	default: IconInfoCircle,
	info: IconInfoCircle,
	warning: IconAlertTriangle,
	destructive: IconAlertCircle,
	success: IconCircleCheck
};
function Alert({ className, variant, icon, action, children, ...props }) {
	const Icon = icon ?? ICONS[variant ?? "default"];
	return /* @__PURE__ */ jsxs("div", {
		"data-slot": "alert",
		role: "alert",
		className: cn(alertVariants({ variant }), className),
		...props,
		children: [/* @__PURE__ */ jsxs("div", {
			className: "flex min-w-0 grow basis-64 items-start gap-2",
			children: [/* @__PURE__ */ jsx(Icon, {
				"aria-hidden": "true",
				className: "mt-0.5 size-4 shrink-0"
			}), /* @__PURE__ */ jsx("div", {
				className: "grid min-w-0 flex-1 gap-0.5",
				children
			})]
		}), action === void 0 ? null : /* @__PURE__ */ jsx(AlertAction, { children: action })]
	});
}
function AlertTitle({ className, ...props }) {
	return /* @__PURE__ */ jsx("div", {
		"data-slot": "alert-title",
		className: cn("font-semibold [&_a]:hover:text-foreground", className),
		...props
	});
}
function AlertDescription({ className, ...props }) {
	return /* @__PURE__ */ jsx("div", {
		"data-slot": "alert-description",
		className: cn("text-sm text-balance text-muted-foreground md:text-pretty [&_a]:hover:text-foreground [&_p:not(:last-child)]:mb-4", className),
		...props
	});
}
function AlertAction({ className, ...props }) {
	return /* @__PURE__ */ jsx("div", {
		"data-slot": "alert-action",
		className: cn("ms-auto flex shrink-0 flex-wrap items-center gap-2", className),
		...props
	});
}
// resources/js/components/Note.tsx
var VARIANT = {
	default: "info",
	secondary: "default",
	success: "success",
	warning: "warning",
	error: "destructive"
};
function Note({ variant = "default", label, children, action, size = "medium", alert = false, className, ...rest }) {
	return /* @__PURE__ */ jsx(Alert, {
		...rest,
		variant: VARIANT[variant],
		role: alert ? "alert" : "note",
		action,
		className: cn(size === "small" ? "py-2" : void 0, className),
		children: /* @__PURE__ */ jsxs(AlertDescription, {
			className: size === "small" ? "text-copy-13" : "text-copy-14",
			children: [label === void 0 ? null : /* @__PURE__ */ jsxs("span", {
				className: "me-1 font-semibold",
				children: [label, ":"]
			}), children]
		})
	});
}
export { AlertTitle as i, Alert as n, AlertDescription as r, Note as t };
