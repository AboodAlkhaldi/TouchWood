import { t as cn } from "./cn-BONm1L8G.js";
import { t as Checkbox$1 } from "./checkbox-DuIlC1iI.js";
import "react";
import { IconCheck } from "@tabler/icons-react";
import { jsx, jsxs } from "react/jsx-runtime";
import { DropdownMenu } from "radix-ui";
// resources/js/components/ui/dropdown-menu.tsx
var menuRow = "relative flex min-h-control cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-sm outline-hidden select-none focus:bg-gray-alpha-100 focus:text-accent-foreground data-[disabled]:pointer-events-none data-[disabled]:opacity-50 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4";
function DropdownMenu$1({ ...props }) {
	return /* @__PURE__ */ jsx(DropdownMenu.Root, {
		"data-slot": "dropdown-menu",
		...props
	});
}
function DropdownMenuTrigger({ ...props }) {
	return /* @__PURE__ */ jsx(DropdownMenu.Trigger, {
		"data-slot": "dropdown-menu-trigger",
		...props
	});
}
function DropdownMenuContent({ className, sideOffset = 4, ...props }) {
	return /* @__PURE__ */ jsx(DropdownMenu.Portal, { children: /* @__PURE__ */ jsx(DropdownMenu.Content, {
		"data-slot": "dropdown-menu-content",
		sideOffset,
		className: cn("z-50 max-h-(--radix-dropdown-menu-content-available-height) w-max max-w-80 min-w-40 origin-(--radix-dropdown-menu-content-transform-origin) overflow-x-hidden overflow-y-auto rounded-lg bg-popover p-2 text-popover-foreground shadow-menu data-[state=closed]:overflow-hidden", className, "max-sm:max-h-[85dvh] max-sm:w-full max-sm:max-w-none max-sm:min-w-0 max-sm:rounded-t-2xl max-sm:rounded-b-none max-sm:pb-[calc(env(safe-area-inset-bottom,0px)+--spacing(2))] max-sm:shadow-modal max-sm:data-[state=closed]:animate-sheet-out max-sm:data-[state=open]:animate-sheet-in"),
		...props
	}) });
}
function DropdownMenuGroup({ ...props }) {
	return /* @__PURE__ */ jsx(DropdownMenu.Group, {
		"data-slot": "dropdown-menu-group",
		...props
	});
}
function DropdownMenuItem({ className, inset, variant = "default", ...props }) {
	return /* @__PURE__ */ jsx(DropdownMenu.Item, {
		"data-slot": "dropdown-menu-item",
		"data-inset": inset,
		"data-variant": variant,
		className: cn(menuRow, "group/dropdown-menu-item max-sm:min-h-11 data-[inset]:ps-8 data-[variant=destructive]:text-destructive data-[variant=destructive]:focus:bg-destructive/10 data-[variant=destructive]:focus:text-destructive dark:data-[variant=destructive]:focus:bg-destructive/20 data-[variant=destructive]:*:[svg]:text-destructive not-data-[variant=destructive]:focus:**:text-accent-foreground", className),
		...props
	});
}
function DropdownMenuCheckboxItem({ className, children, checked, ...props }) {
	return /* @__PURE__ */ jsxs(DropdownMenu.CheckboxItem, {
		"data-slot": "dropdown-menu-checkbox-item",
		className: cn(menuRow, "gap-2.5", className),
		checked,
		...props,
		children: [/* @__PURE__ */ jsx(Checkbox$1, {
			checked: checked ?? false,
			tabIndex: -1,
			"aria-hidden": "true",
			className: "pointer-events-none"
		}), children]
	});
}
function DropdownMenuRadioGroup({ ...props }) {
	return /* @__PURE__ */ jsx(DropdownMenu.RadioGroup, {
		"data-slot": "dropdown-menu-radio-group",
		...props
	});
}
function DropdownMenuRadioItem({ className, children, ...props }) {
	return /* @__PURE__ */ jsxs(DropdownMenu.RadioItem, {
		"data-slot": "dropdown-menu-radio-item",
		className: cn(menuRow, "ps-8", className),
		...props,
		children: [/* @__PURE__ */ jsx("span", {
			className: "pointer-events-none absolute start-2 flex items-center justify-center",
			children: /* @__PURE__ */ jsx(DropdownMenu.ItemIndicator, { children: /* @__PURE__ */ jsx(IconCheck, {}) })
		}), children]
	});
}
function DropdownMenuLabel({ className, inset, ...props }) {
	return /* @__PURE__ */ jsx(DropdownMenu.Label, {
		"data-slot": "dropdown-menu-label",
		"data-inset": inset,
		className: cn("px-2 py-1.5 text-label-12 font-medium text-muted-foreground data-[inset]:ps-8", className),
		...props
	});
}
function DropdownMenuSeparator({ className, ...props }) {
	return /* @__PURE__ */ jsx(DropdownMenu.Separator, {
		"data-slot": "dropdown-menu-separator",
		className: cn("-mx-2 my-2 h-px bg-border", className),
		...props
	});
}
export { DropdownMenuItem as a, DropdownMenuRadioItem as c, DropdownMenuGroup as i, DropdownMenuSeparator as l, DropdownMenuCheckboxItem as n, DropdownMenuLabel as o, DropdownMenuContent as r, DropdownMenuRadioGroup as s, DropdownMenu$1 as t, DropdownMenuTrigger as u };
