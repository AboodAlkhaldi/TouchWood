import { t as cn } from "./cn-BONm1L8G.js";
import { jsx } from "react/jsx-runtime";
// resources/js/components/Money.tsx
function Money({ value, className }) {
	return /* @__PURE__ */ jsx("bdi", {
		dir: "ltr",
		className: cn("tabular-nums", className),
		"data-minor": value.minor,
		children: value.text
	});
}
export { Money as t };
