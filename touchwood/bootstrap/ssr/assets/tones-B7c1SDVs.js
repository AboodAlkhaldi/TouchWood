// resources/js/lib/tones.ts
var TONE = {
	gray: "bg-gray-100 text-gray-900",
	blue: "bg-blue-100 text-blue-900",
	green: "bg-green-100 text-green-900",
	amber: "bg-orange-100 text-orange-900",
	red: "bg-red-100 text-red-900",
	yellow: "bg-yellow-100 text-yellow-900",
	cyan: "bg-cyan-100 text-cyan-900",
	black: "bg-gray-200 text-gray-1000",
	"gray-subtle": "bg-gray-alpha-100 text-gray-900",
	"blue-subtle": "bg-blue-100 text-blue-900",
	"green-subtle": "bg-green-100 text-green-900",
	"amber-subtle": "bg-orange-100 text-orange-900",
	"red-subtle": "bg-red-100 text-red-900"
};
var SIZE = "h-5 rounded-full px-2.5 text-label-11 font-semibold";
function tone(name) {
	return `${TONE[name]} ${SIZE} border-transparent`;
}
export { tone as t };
