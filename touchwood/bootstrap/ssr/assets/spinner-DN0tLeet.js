import { t as cn } from "./cn-BONm1L8G.js";
import { jsx } from "react/jsx-runtime";
// resources/js/components/ui/spinner.tsx
var BARS = Array.from({ length: 12 }, (_, index) => ({
	transform: `rotate(${index * 30}deg) translate(146%)`,
	animationDelay: `${(index - 12) / 10}s`
}));
function Spinner({ className, ...props }) {
	return /* @__PURE__ */ jsx("span", {
		"data-slot": "spinner",
		role: "status",
		"aria-label": "Loading",
		dir: "ltr",
		className: cn("relative inline-block size-4 shrink-0", className),
		...props,
		children: /* @__PURE__ */ jsx("span", {
			className: "absolute top-1/2 start-1/2 size-full",
			children: BARS.map((style, index) => /* @__PURE__ */ jsx("span", {
				className: "absolute top-[-3.9%] start-[-10%] h-[8%] w-[24%] animate-spinner-bar rounded-full bg-current",
				style
			}, index))
		})
	});
}
export { Spinner as t };
