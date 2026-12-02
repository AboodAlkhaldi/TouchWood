import { createCn } from "cn/config";
// resources/js/lib/cn.ts
var TYPE_SCALE = /^(heading|label|copy|button)(-\d+)?$/;
var cn = createCn({ extend: {
	theme: { spacing: [
		"control",
		"control-sm",
		"topbar",
		"card",
		"sidebar-row",
		"sidebar-subrow"
	] },
	classGroups: {
		"font-size": [{ text: [(value) => TYPE_SCALE.test(value)] }],
		shadow: [{ shadow: [
			"border",
			"border-small",
			"border-medium",
			"border-large",
			"tooltip",
			"bar",
			"menu",
			"modal",
			"focus-input",
			"error-input"
		] }]
	}
} });
export { cn as t };
