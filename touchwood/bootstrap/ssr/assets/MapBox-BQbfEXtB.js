import { useState } from "react";
import { Nn as Button } from "../ssr.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/components/shop/MapBox.tsx
function MapBox({ map, link, words }) {
	const [shown, setShown] = useState(false);
	if (map === null) return link === null ? null : /* @__PURE__ */ jsx("a", {
		href: link,
		target: "_blank",
		rel: "noopener noreferrer",
		className: "inline-flex w-fit items-center gap-1 text-label-14 text-primary underline-offset-4 hover:underline",
		"data-test": "map-link",
		children: words.open
	});
	return shown ? /* @__PURE__ */ jsx("span", {
		className: "relative block aspect-[4/3] w-full overflow-hidden rounded-lg bg-gray-100",
		"data-test": "map-frame",
		children: /* @__PURE__ */ jsx("iframe", {
			src: map,
			title: words.title,
			referrerPolicy: "strict-origin-when-cross-origin",
			loading: "lazy",
			allowFullScreen: true,
			className: "absolute inset-0 size-full border-0",
			"data-test": "map-iframe"
		})
	}) : /* @__PURE__ */ jsxs("span", {
		className: "grid aspect-[4/3] w-full place-content-center justify-items-center gap-3 rounded-lg bg-gray-100 p-4 text-center",
		"data-test": "map-box",
		children: [
			/* @__PURE__ */ jsx(Button, {
				type: "button",
				variant: "outline",
				onClick: () => setShown(true),
				"data-test": "show-map",
				children: words.show
			}),
			/* @__PURE__ */ jsx("span", {
				className: "max-w-64 text-copy-13 text-muted-foreground",
				children: words.note
			}),
			link === null ? null : /* @__PURE__ */ jsx("a", {
				href: link,
				target: "_blank",
				rel: "noopener noreferrer",
				className: "text-label-13 text-primary underline-offset-4 hover:underline",
				"data-test": "map-link",
				children: words.open
			})
		]
	});
}
export { MapBox };
