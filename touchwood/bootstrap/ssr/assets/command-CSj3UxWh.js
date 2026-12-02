import { t as cn } from "./cn-BONm1L8G.js";
import "./dialog-CVIpTh4b.js";
import "react";
import { IconSearch } from "@tabler/icons-react";
import { jsx, jsxs } from "react/jsx-runtime";
import { Command } from "cmdk";
// resources/js/components/ui/command.tsx
function Command$1({ className, ...props }) {
	return /* @__PURE__ */ jsx(Command, {
		"data-slot": "command",
		className: cn("flex size-full flex-col overflow-hidden rounded-xl bg-popover text-popover-foreground", className),
		...props
	});
}
function CommandInput({ className, ...props }) {
	return /* @__PURE__ */ jsxs("div", {
		"data-slot": "command-input-wrapper",
		className: "flex h-14 shrink-0 items-center gap-3 border-b px-4",
		children: [/* @__PURE__ */ jsx(IconSearch, { className: "size-5 shrink-0 text-gray-700" }), /* @__PURE__ */ jsx(Command.Input, {
			"data-slot": "command-input",
			className: cn("h-full w-full bg-transparent text-copy-16 outline-hidden placeholder:text-gray-700 disabled:cursor-not-allowed disabled:opacity-50", className),
			...props
		})]
	});
}
function CommandList({ className, ...props }) {
	return /* @__PURE__ */ jsx(Command.List, {
		"data-slot": "command-list",
		className: cn("max-h-[min(56svh,28rem)] scroll-py-2 overflow-x-hidden overflow-y-auto p-2 outline-none [scrollbar-width:none]", className),
		...props
	});
}
function CommandEmpty({ className, ...props }) {
	return /* @__PURE__ */ jsx(Command.Empty, {
		"data-slot": "command-empty",
		className: cn("px-4 py-6 text-center text-copy text-muted-foreground", className),
		...props
	});
}
function CommandGroup({ className, ...props }) {
	return /* @__PURE__ */ jsx(Command.Group, {
		"data-slot": "command-group",
		className: cn("overflow-hidden p-1 text-foreground [&_[cmdk-group-heading]]:px-2 [&_[cmdk-group-heading]]:py-1.5 [&_[cmdk-group-heading]]:text-xs [&_[cmdk-group-heading]]:font-medium [&_[cmdk-group-heading]]:text-muted-foreground", className),
		...props
	});
}
function CommandItem({ className, ...props }) {
	return /* @__PURE__ */ jsx(Command.Item, {
		"data-slot": "command-item",
		className: cn("group/command-item relative flex min-h-10 cursor-pointer items-center gap-2 rounded-md px-2 text-sm outline-hidden select-none data-[disabled=true]:pointer-events-none data-[disabled=true]:opacity-50 data-[selected=true]:bg-gray-alpha-100 data-[selected=true]:text-foreground data-[selected=true]:**:[svg]:text-foreground in-data-[slot=dialog-content]:rounded-lg [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4", className),
		...props
	});
}
export { CommandItem as a, CommandInput as i, CommandEmpty as n, CommandList as o, CommandGroup as r, Command$1 as t };
