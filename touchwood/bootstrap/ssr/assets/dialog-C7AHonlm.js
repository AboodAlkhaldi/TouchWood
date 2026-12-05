import { t as cn } from "./cn-BONm1L8G.js";
import { n as useTranslator } from "./t-Da8CTZFi.js";
import { t as Button } from "./button-TsiZLxs7.js";
import "react";
import { IconX } from "@tabler/icons-react";
import { jsx, jsxs } from "react/jsx-runtime";
import { Dialog } from "radix-ui";
// resources/js/components/ui/dialog.tsx
var dialogSizes = {
	sm: "sm:max-w-sm",
	md: "sm:max-w-lg",
	lg: "sm:max-w-176",
	xl: "sm:max-w-240"
};
function Dialog$1({ ...props }) {
	return /* @__PURE__ */ jsx(Dialog.Root, {
		"data-slot": "dialog",
		...props
	});
}
function DialogPortal({ ...props }) {
	return /* @__PURE__ */ jsx(Dialog.Portal, {
		"data-slot": "dialog-portal",
		...props
	});
}
function DialogClose({ ...props }) {
	return /* @__PURE__ */ jsx(Dialog.Close, {
		"data-slot": "dialog-close",
		...props
	});
}
function DialogOverlay({ className, instant = false, ...props }) {
	return /* @__PURE__ */ jsx(Dialog.Overlay, {
		"data-slot": "dialog-overlay",
		className: cn("fixed inset-0 isolate z-50 bg-backdrop", !instant && "data-[state=closed]:animate-backdrop-out data-[state=open]:animate-backdrop-in", className),
		...props
	});
}
function DialogContent({ className, children, showCloseButton = true, size = "md", instant = false, closeClassName, ...props }) {
	const t = useTranslator();
	return /* @__PURE__ */ jsxs(DialogPortal, {
		"data-slot": "dialog-portal",
		children: [/* @__PURE__ */ jsx(DialogOverlay, { instant }), /* @__PURE__ */ jsxs(Dialog.Content, {
			"data-slot": "dialog-content",
			className: cn("fixed top-1/2 start-1/2 z-50 grid max-h-[calc(100dvh-2rem)] w-full max-w-[calc(100%-2rem)] -translate-x-1/2 rtl:translate-x-1/2 -translate-y-1/2 gap-5 overflow-y-auto rounded-2xl bg-popover p-5 text-sm text-popover-foreground shadow-modal outline-none", dialogSizes[size], !instant && "data-[state=closed]:animate-dialog-out data-[state=open]:animate-dialog-in", className),
			...props,
			children: [children, showCloseButton && /* @__PURE__ */ jsx(Dialog.Close, {
				asChild: true,
				children: /* @__PURE__ */ jsxs(Button, {
					"data-slot": "dialog-close",
					variant: "ghost",
					size: "icon-sm",
					className: cn("absolute top-5 end-5", closeClassName),
					children: [/* @__PURE__ */ jsx(IconX, {}), /* @__PURE__ */ jsx("span", {
						className: "sr-only",
						children: t("ui.close")
					})]
				})
			})]
		})]
	});
}
function DialogHeader({ className, ...props }) {
	return /* @__PURE__ */ jsx("div", {
		"data-slot": "dialog-header",
		className: cn("flex flex-col gap-2", className),
		...props
	});
}
function DialogFooter({ className, showCloseButton = false, children, ...props }) {
	const t = useTranslator();
	return /* @__PURE__ */ jsxs("div", {
		"data-slot": "dialog-footer",
		className: cn("flex flex-col-reverse gap-2 sm:flex-row sm:justify-end", className),
		...props,
		children: [children, showCloseButton && /* @__PURE__ */ jsx(Dialog.Close, {
			asChild: true,
			children: /* @__PURE__ */ jsx(Button, {
				variant: "outline",
				children: t("ui.close")
			})
		})]
	});
}
function DialogTitle({ className, ...props }) {
	return /* @__PURE__ */ jsx(Dialog.Title, {
		"data-slot": "dialog-title",
		className: cn("text-heading-16", className),
		...props
	});
}
function DialogDescription({ className, ...props }) {
	return /* @__PURE__ */ jsx(Dialog.Description, {
		"data-slot": "dialog-description",
		className: cn("text-sm text-muted-foreground *:[a]:hover:text-foreground", className),
		...props
	});
}
export { DialogFooter as a, DialogDescription as i, DialogClose as n, DialogHeader as o, DialogContent as r, DialogTitle as s, Dialog$1 as t };
