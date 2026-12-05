import { n as useTranslator } from "./t-Da8CTZFi.js";
import { Q as Skeleton } from "../ssr.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/lib/skeleton-shape.ts
/** The shape for an address: `/sa/ar/...` in the shop, `/admin/...` in the panel. */
function skeletonShape(path) {
	const parts = path.split("/").filter((part) => part !== "");
	if (parts[0] === "admin") {
		const rest = parts.slice(1);
		const last = rest[rest.length - 1] ?? "";
		if (rest.length === 0) return "list";
		if (last === "new" || rest.includes("edit") || /^[0-9a-z]{26}$/.test(last) || /^\d+$/.test(last)) return "form";
		return "list";
	}
	const rest = parts.slice(2);
	const first = rest[0] ?? "";
	if (rest.length === 0) return "home";
	if (first === "products") return "product";
	if (first === "cart" || first === "checkout") return "cart";
	if ([
		"categories",
		"brands",
		"search",
		"offers",
		"campaigns"
	].includes(first) || first === "account" && rest[1] === "wishlist") return "cards";
	return "page";
}
// resources/js/components/PageSkeleton.tsx
function Cards({ count }) {
	return /* @__PURE__ */ jsx("div", {
		className: "grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4",
		children: Array.from({ length: count }, (_, index) => /* @__PURE__ */ jsxs("div", {
			className: "grid gap-2 rounded-xl border border-border p-2",
			children: [
				/* @__PURE__ */ jsx(Skeleton, { className: "aspect-square w-full rounded-lg" }),
				/* @__PURE__ */ jsx(Skeleton, { className: "h-4 w-3/4" }),
				/* @__PURE__ */ jsx(Skeleton, { className: "h-4 w-1/3" }),
				/* @__PURE__ */ jsx(Skeleton, { className: "h-control w-full" })
			]
		}, index))
	});
}
function Lines({ count, className = "" }) {
	return /* @__PURE__ */ jsx("div", {
		className: `grid gap-2 ${className}`,
		children: Array.from({ length: count }, (_, index) => /* @__PURE__ */ jsx(Skeleton, { className: `h-4 ${index === count - 1 ? "w-2/3" : "w-full"}` }, index))
	});
}
function Shaped({ shape }) {
	switch (shape) {
		case "home": return /* @__PURE__ */ jsxs("div", {
			className: "grid gap-8",
			children: [
				/* @__PURE__ */ jsx(Skeleton, { className: "aspect-[16/6] w-full rounded-xl" }),
				/* @__PURE__ */ jsx(Skeleton, { className: "h-7 w-48" }),
				/* @__PURE__ */ jsx(Cards, { count: 4 })
			]
		});
		case "cards": return /* @__PURE__ */ jsxs("div", {
			className: "grid gap-5",
			children: [
				/* @__PURE__ */ jsx(Skeleton, { className: "h-4 w-40" }),
				/* @__PURE__ */ jsx(Skeleton, { className: "h-8 w-64" }),
				/* @__PURE__ */ jsx(Cards, { count: 8 })
			]
		});
		case "product": return /* @__PURE__ */ jsxs("div", {
			className: "grid gap-8 md:grid-cols-2",
			children: [/* @__PURE__ */ jsx(Skeleton, { className: "aspect-square w-full rounded-xl" }), /* @__PURE__ */ jsxs("div", {
				className: "grid content-start gap-4",
				children: [
					/* @__PURE__ */ jsx(Skeleton, { className: "h-4 w-24" }),
					/* @__PURE__ */ jsx(Skeleton, { className: "h-8 w-3/4" }),
					/* @__PURE__ */ jsx(Skeleton, { className: "h-24 w-full rounded-xl" }),
					/* @__PURE__ */ jsx(Skeleton, { className: "h-control w-full" }),
					/* @__PURE__ */ jsx(Lines, { count: 3 })
				]
			})]
		});
		case "cart": return /* @__PURE__ */ jsxs("div", {
			className: "grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]",
			children: [/* @__PURE__ */ jsxs("div", {
				className: "grid content-start gap-3",
				children: [/* @__PURE__ */ jsx(Skeleton, { className: "h-8 w-32" }), Array.from({ length: 3 }, (_, index) => /* @__PURE__ */ jsx(Skeleton, { className: "h-28 w-full rounded-xl" }, index))]
			}), /* @__PURE__ */ jsx(Skeleton, { className: "h-64 w-full rounded-xl" })]
		});
		case "list": return /* @__PURE__ */ jsxs("div", {
			className: "grid gap-5",
			children: [
				/* @__PURE__ */ jsx(Skeleton, { className: "h-7 w-56" }),
				/* @__PURE__ */ jsx(Skeleton, { className: "h-control w-full max-w-xl" }),
				/* @__PURE__ */ jsx("div", {
					className: "grid gap-2 rounded-xl border border-border p-card",
					children: Array.from({ length: 8 }, (_, index) => /* @__PURE__ */ jsx(Skeleton, { className: "h-9 w-full" }, index))
				})
			]
		});
		case "form": return /* @__PURE__ */ jsxs("div", {
			className: "grid gap-5",
			children: [/* @__PURE__ */ jsx(Skeleton, { className: "h-7 w-56" }), Array.from({ length: 2 }, (_, index) => /* @__PURE__ */ jsxs("div", {
				className: "grid gap-4 rounded-xl border border-border p-card",
				children: [/* @__PURE__ */ jsx(Skeleton, { className: "h-5 w-40" }), /* @__PURE__ */ jsxs("div", {
					className: "grid gap-4 sm:grid-cols-2",
					children: [/* @__PURE__ */ jsx(Skeleton, { className: "h-control w-full" }), /* @__PURE__ */ jsx(Skeleton, { className: "h-control w-full" })]
				})]
			}, index))]
		});
		default: return /* @__PURE__ */ jsxs("div", {
			className: "grid max-w-3xl gap-5",
			children: [/* @__PURE__ */ jsx(Skeleton, { className: "h-8 w-64" }), /* @__PURE__ */ jsx(Lines, { count: 6 })]
		});
	}
}
/** The page being opened, in grey. `role="status"` says it is loading, once, to a screen reader. */
function PageSkeleton({ path, className = "" }) {
	const t = useTranslator();
	const shape = skeletonShape(path);
	return /* @__PURE__ */ jsxs("div", {
		role: "status",
		"aria-live": "polite",
		className,
		"data-test": "page-skeleton",
		"data-shape": shape,
		children: [/* @__PURE__ */ jsx("span", {
			className: "sr-only",
			children: t("ui.loading")
		}), /* @__PURE__ */ jsx(Shaped, { shape })]
	});
}
export { PageSkeleton };
