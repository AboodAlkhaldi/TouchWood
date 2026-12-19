import { useState } from "react";
import { IconX } from "@tabler/icons-react";
import { Dn as FieldLegend, Fn as useTranslator, Nn as Button, On as FieldSet, Q as ImageBox, Tn as FieldError, et as SortableList, wn as FieldDescription } from "../ssr.js";
import { jsx, jsxs } from "react/jsx-runtime";
// resources/js/components/content/photos-field.tsx
/** The photos: a grid dragged into order, a new one uploaded into the box under it, each removable. */
function PhotosField({ photos, onChange, kind, store, error, helper }) {
	const t = useTranslator();
	const [round, setRound] = useState(0);
	return /* @__PURE__ */ jsxs(FieldSet, {
		className: "min-w-0",
		"data-test": "photos",
		children: [
			/* @__PURE__ */ jsx(FieldLegend, {
				variant: "label",
				children: t("content::admin_projects.fields.photos")
			}),
			/* @__PURE__ */ jsx(FieldDescription, { children: helper ?? t("content::admin_projects.fields.photos_helper") }),
			photos.length === 0 ? /* @__PURE__ */ jsx("p", {
				className: "text-copy-14 text-muted-foreground",
				children: t("content::admin_projects.fields.no_photos")
			}) : /* @__PURE__ */ jsx(SortableList, {
				layout: "grid",
				testPrefix: "photo",
				items: photos.map((photo, index) => ({
					id: photo.id,
					label: t("content::admin_projects.fields.photo", { number: index + 1 }),
					content: photo.thumbnail ? /* @__PURE__ */ jsx("img", {
						src: photo.thumbnail,
						alt: "",
						className: "aspect-square w-full rounded-md object-cover"
					}) : /* @__PURE__ */ jsx("span", {
						className: "text-copy-13 break-all text-muted-foreground",
						children: photo.name
					}),
					extra: /* @__PURE__ */ jsx(Button, {
						type: "button",
						variant: "ghost",
						size: "icon-sm",
						"aria-label": t("content::admin_documents.fields.remove_named", { name: t("content::admin_projects.fields.photo", { number: index + 1 }) }),
						onClick: () => onChange(photos.filter((each) => each.id !== photo.id)),
						"data-test": `remove-photo-${index}`,
						children: /* @__PURE__ */ jsx(IconX, { "aria-hidden": "true" })
					})
				})),
				onChange: (ids) => onChange(ids.flatMap((id) => photos.filter((photo) => photo.id === id)))
			}),
			error ? /* @__PURE__ */ jsx(FieldError, { children: error }) : null,
			photos.length >= 20 ? /* @__PURE__ */ jsx("p", {
				className: "text-copy-14 text-muted-foreground",
				children: t("content::admin_projects.fields.photos_full")
			}) : /* @__PURE__ */ jsx(ImageBox, {
				id: "add-photo",
				label: t("content::admin_projects.fields.add_photo"),
				kind,
				store,
				image: null,
				onChange: (image) => {
					if (image !== null && !photos.some((photo) => photo.id === image.id)) onChange([...photos, image]);
					setRound((was) => was + 1);
				}
			}, round)
		]
	});
}
export { PhotosField };
