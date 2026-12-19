import { ar } from "react-day-picker/locale/ar";
import { t as Calendar } from "./calendar-CLqi9eEA.js";
import { jsx } from "react/jsx-runtime";
// resources/js/components/DateRangeCalendar.tsx
function DateRangeCalendar({ selected, defaultMonth, today, onSelect, arabic }) {
	return /* @__PURE__ */ jsx(Calendar, {
		mode: "range",
		selected,
		defaultMonth,
		endMonth: today,
		onSelect,
		disabled: { after: today },
		today,
		numberOfMonths: 2,
		locale: arabic ? ar : void 0,
		dir: arabic ? "rtl" : "ltr",
		numerals: "latn"
	});
}
export { DateRangeCalendar as default };
