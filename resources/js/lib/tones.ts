/*
| A status's colour, as classes for the Badge. The colour follows the meaning, the same in every module: green new or
| live; yellow waiting (approval, payment, a date); cyan accepted, work not started; amber (orange) under way or needs
| a look; blue finished well; red ended badly; gray neutral; black cancelled or void. The word is always there.
| Badges are soft: the colour's tint with its strong text, never a solid fill with white text.
*/

export type Tone =
    | 'gray'
    | 'blue'
    | 'green'
    | 'amber'
    | 'red'
    | 'yellow'
    | 'cyan'
    | 'black'
    | 'gray-subtle'
    | 'blue-subtle'
    | 'green-subtle'
    | 'amber-subtle'
    | 'red-subtle';

const TONE: Record<Tone, string> = {
    gray: 'bg-gray-100 text-gray-900',
    blue: 'bg-blue-100 text-blue-900',
    green: 'bg-green-100 text-green-900',
    amber: 'bg-orange-100 text-orange-900',
    red: 'bg-red-100 text-red-900',
    yellow: 'bg-yellow-100 text-yellow-900',
    cyan: 'bg-cyan-100 text-cyan-900',
    black: 'bg-gray-200 text-gray-1000',
    'gray-subtle': 'bg-gray-alpha-100 text-gray-900',
    'blue-subtle': 'bg-blue-100 text-blue-900',
    'green-subtle': 'bg-green-100 text-green-900',
    'amber-subtle': 'bg-orange-100 text-orange-900',
    'red-subtle': 'bg-red-100 text-red-900',
};

const SIZE = 'h-5 rounded-full px-2.5 text-label-11 font-semibold';

export function tone(name: Tone): string {
    return `${TONE[name]} ${SIZE} border-transparent`;
}
