import { n as useTranslator } from "./t-Da8CTZFi.js";
import { t as Button } from "./button-TsiZLxs7.js";
import { t as DialogError } from "./FormError-DzV3M_sX.js";
import { a as DialogFooter, i as DialogDescription, o as DialogHeader, r as DialogContent, s as DialogTitle, t as Dialog } from "./dialog-C7AHonlm.js";
import { t as useReturnFocus } from "./use-return-focus-Dv6FFK6A.js";
import { a as AlertDialogFooter, i as AlertDialogDescription, n as AlertDialogCancel, o as AlertDialogHeader, r as AlertDialogContent, s as AlertDialogTitle, t as AlertDialog } from "./alert-dialog-Duw3XEnz.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/components/PanelDialog.tsx
function PanelDialog({ open, onOpenChange, destructive = false, wide = false, title, description, busy, confirm, children, returnFocusTo, cancelLabel }) {
	const t = useTranslator();
	const returnFocus = useReturnFocus(open, returnFocusTo);
	const change = (next) => busy && !next ? void 0 : onOpenChange(next);
	const dialogWidth = wide ? "sm:max-w-2xl" : "sm:max-w-md";
	const alertWidth = wide ? "data-[size=default]:sm:max-w-2xl" : "data-[size=default]:sm:max-w-md";
	const body = /* @__PURE__ */ jsxs("div", {
		className: "grid max-h-[70vh] gap-4 overflow-y-auto p-6",
		children: [
			destructive ? /* @__PURE__ */ jsxs(AlertDialogHeader, { children: [/* @__PURE__ */ jsx(AlertDialogTitle, {
				className: "wrap-anywhere text-foreground",
				children: title
			}), /* @__PURE__ */ jsx(AlertDialogDescription, {
				className: "text-copy-14 text-muted-foreground",
				children: description
			})] }) : /* @__PURE__ */ jsxs(DialogHeader, { children: [/* @__PURE__ */ jsx(DialogTitle, {
				className: "wrap-anywhere text-foreground",
				children: title
			}), /* @__PURE__ */ jsx(DialogDescription, {
				className: "text-copy-14 text-muted-foreground",
				children: description
			})] }),
			/* @__PURE__ */ jsx(DialogError, { open }),
			children
		]
	});
	return destructive ? /* @__PURE__ */ jsx(AlertDialog, {
		open,
		onOpenChange: change,
		children: /* @__PURE__ */ jsxs(AlertDialogContent, {
			onCloseAutoFocus: returnFocus,
			className: `bg-popover rounded-2xl shadow-modal gap-0 overflow-hidden border-0 p-0 text-start ${alertWidth}`,
			children: [body, /* @__PURE__ */ jsxs(AlertDialogFooter, {
				className: "border-t border-border bg-gray-100 px-6 py-4",
				children: [/* @__PURE__ */ jsx(AlertDialogCancel, {
					disabled: busy,
					"data-test": "modal-cancel",
					children: cancelLabel ?? t("ui.cancel")
				}), confirm]
			})]
		})
	}) : /* @__PURE__ */ jsx(Dialog, {
		open,
		onOpenChange: change,
		children: /* @__PURE__ */ jsxs(DialogContent, {
			showCloseButton: false,
			onCloseAutoFocus: returnFocus,
			className: `bg-popover rounded-2xl shadow-modal gap-0 overflow-hidden border-0 p-0 text-start ${dialogWidth}`,
			children: [body, /* @__PURE__ */ jsxs(DialogFooter, {
				className: "border-t border-border bg-gray-100 px-6 py-4",
				children: [/* @__PURE__ */ jsx(Button, {
					type: "button",
					variant: "outline",
					disabled: busy,
					onClick: () => onOpenChange(false),
					"data-test": "modal-cancel",
					children: cancelLabel ?? t("ui.cancel")
				}), confirm]
			})]
		})
	});
}
export { PanelDialog as t };
