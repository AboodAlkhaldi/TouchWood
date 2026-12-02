import { t as cn } from "./cn-BONm1L8G.js";
import "react";
import { jsx } from "react/jsx-runtime";
import { Popover } from "radix-ui";
// resources/js/components/ui/popover.tsx
function Popover$1({ ...props }) {
	return /* @__PURE__ */ jsx(Popover.Root, {
		"data-slot": "popover",
		...props
	});
}
function PopoverTrigger({ ...props }) {
	return /* @__PURE__ */ jsx(Popover.Trigger, {
		"data-slot": "popover-trigger",
		...props
	});
}
function PopoverContent({ className, align = "center", sideOffset = 4, collisionPadding = 8, ...props }) {
	return /* @__PURE__ */ jsx(Popover.Portal, { children: /* @__PURE__ */ jsx(Popover.Content, {
		"data-slot": "popover-content",
		align,
		sideOffset,
		collisionPadding,
		className: cn("z-50 flex w-72 max-w-(--radix-popover-content-available-width) origin-(--radix-popover-content-transform-origin) flex-col gap-4 rounded-lg bg-popover p-4 text-sm text-popover-foreground shadow-menu outline-hidden", className),
		...props
	}) });
}
function PopoverAnchor({ ...props }) {
	return /* @__PURE__ */ jsx(Popover.Anchor, {
		"data-slot": "popover-anchor",
		...props
	});
}
export { PopoverTrigger as i, PopoverAnchor as n, PopoverContent as r, Popover$1 as t };
