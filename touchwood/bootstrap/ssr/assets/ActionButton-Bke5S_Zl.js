import { t as cn } from "./cn-BONm1L8G.js";
import { n as useTranslator } from "./t-Da8CTZFi.js";
import { t as Button } from "./button-C0PVgaNw.js";
import { t as Spinner } from "./spinner-DN0tLeet.js";
import * as React from "react";
import { useState } from "react";
import { jsx, jsxs } from "react/jsx-runtime";
import { Tooltip } from "radix-ui";
// resources/js/components/ui/tooltip.tsx
function TooltipProvider({ delayDuration = 400, ...props }) {
	return /* @__PURE__ */ jsx(Tooltip.Provider, {
		"data-slot": "tooltip-provider",
		delayDuration,
		...props
	});
}
function Tooltip$1({ ...props }) {
	return /* @__PURE__ */ jsx(Tooltip.Root, {
		"data-slot": "tooltip",
		...props
	});
}
function TooltipTrigger({ ...props }) {
	return /* @__PURE__ */ jsx(Tooltip.Trigger, {
		"data-slot": "tooltip-trigger",
		...props
	});
}
function useMultiline() {
	const [multiline, setMultiline] = React.useState(false);
	const observer = React.useRef(null);
	return [React.useCallback((node) => {
		observer.current?.disconnect();
		observer.current = null;
		if (node === null || typeof ResizeObserver === "undefined") return;
		observer.current = new ResizeObserver(() => setMultiline(node.offsetHeight > 30));
		observer.current.observe(node);
	}, []), multiline];
}
function TooltipContent({ className, sideOffset = 6, collisionPadding = 8, children, ref, ...props }) {
	const [measure, multiline] = useMultiline();
	const setRef = React.useCallback((node) => {
		measure(node);
		if (typeof ref === "function") ref(node);
		else if (ref) ref.current = node;
	}, [measure, ref]);
	return /* @__PURE__ */ jsx(Tooltip.Portal, { children: /* @__PURE__ */ jsx(Tooltip.Content, {
		ref: setRef,
		"data-slot": "tooltip-content",
		"data-multiline": multiline || void 0,
		sideOffset,
		collisionPadding,
		className: cn("z-50 inline-flex w-fit max-w-64 origin-(--radix-tooltip-content-transform-origin) items-center gap-1.5 rounded-md bg-gray-1000 px-2 py-1 text-label-12 font-medium text-wrap text-background-100 shadow-tooltip data-multiline:px-2.5 data-multiline:py-1.5 has-data-[slot=kbd]:pe-1 **:data-[slot=kbd]:h-5 **:data-[slot=kbd]:bg-background-100/15 **:data-[slot=kbd]:text-current **:data-[slot=kbd]:shadow-none", className),
		...props,
		children
	}) });
}
// resources/js/components/ActionButton.tsx
function ActionButton({ loading = false, disabledReason, disabled = false, onClick, children, ...rest }) {
	const t = useTranslator();
	const [tip, setTip] = useState(false);
	const unavailable = disabled || disabledReason !== void 0;
	const inert = unavailable || loading;
	const button = /* @__PURE__ */ jsxs(Button, {
		...rest,
		"aria-disabled": inert || void 0,
		"aria-busy": loading || void 0,
		"data-loading": loading || void 0,
		className: unavailable ? `${rest.className ?? ""} cursor-not-allowed opacity-50` : rest.className,
		onClick: (event) => {
			if (inert) {
				event.preventDefault();
				if (disabledReason !== void 0) setTip(true);
				return;
			}
			onClick?.(event);
		},
		children: [loading ? /* @__PURE__ */ jsx(Spinner, { "aria-label": t("ui.loading") }) : null, children]
	});
	return /* @__PURE__ */ jsxs(Tooltip$1, {
		open: disabledReason !== void 0 && tip,
		onOpenChange: setTip,
		children: [/* @__PURE__ */ jsx(TooltipTrigger, {
			asChild: true,
			children: button
		}), disabledReason === void 0 ? null : /* @__PURE__ */ jsx(TooltipContent, { children: disabledReason })]
	});
}
export { TooltipTrigger as a, TooltipProvider as i, Tooltip$1 as n, TooltipContent as r, ActionButton as t };
