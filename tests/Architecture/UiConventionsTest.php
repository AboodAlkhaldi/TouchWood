<?php

declare(strict_types=1);

/*
| The touchwood-ui skill's class and markup rules, held by a test. Tailwind draws whatever it is given and the types do
| not read class names, so a physical side, a size outside the scale or a raw <button> passes every other check and is
| only seen on the screen, often only in Arabic or in dark mode.
|
| shadcn's parts (components/ui/) are left out: they define the controls, and ShadcnEditsTest holds their edits.
*/

/**
 * @return array<string, array{pattern: string, use: string}>
 */
function uiConventionRules(): array
{
    return [
        'a physical side' => [
            'pattern' => '/(?<![\w-])-?(?:m[lr]|p[lr]|left|right|scroll-[mp][lr])-(?!1\/2(?!\d))(?:\d|px(?![\w-])|auto(?![\w-])|full(?![\w-])|\[|\()'
                .'|(?<![\w-])(?:border|rounded)-(?:l|r|tl|tr|bl|br)(?!\w)'
                .'|(?<![\w-])text-(?:left|right)(?![\w-])/',
            'use' => 'the logical class: ms/me, ps/pe, start/end, border-s/e, rounded-s/e (ss/se/es/ee), text-start/end',
        ],
        'an arbitrary size' => [
            'pattern' => '/(?<![\w-])-?(?:text|leading|tracking|size|[hw]|min-[hw]|max-[hw]|p[xytbse]?|m[xytbse]?|gap(?:-[xy])?|space-[xy]|top|bottom|start|end|left|right|inset(?:-[xy])?|basis|translate-[xy]|rounded(?:-[a-z]+)?)-\[(?<value>[^\]\s]+)\]/',
            'use' => 'the nearest scale step (min-w-136, max-w-105) or a size token (h-control, p-card, top-topbar, text-copy-13); a bracket holds only var(--…), --spacing(…), env(…), %, viewport or lh units',
        ],
        'a weight other than medium or semibold' => [
            'pattern' => '/(?<![\w-])font-(?:normal|light|thin|extralight|bold|extrabold|black)(?![\w-])/',
            'use' => 'font-medium (the body, already inherited) or font-semibold (titles, links, badges)',
        ],
        'an icon library other than Tabler' => [
            'pattern' => '/\b(?:from\s+|import\s*\(\s*)[\'"](?:lucide(?:-react)?|react-icons(?:\/[^\'"]*)?|react-feather|@heroicons\/[^\'"]+|@radix-ui\/react-icons|@fortawesome\/[^\'"]+|@mdi\/[^\'"]+|@phosphor-icons\/[^\'"]+|@iconify\/[^\'"]+|@tabler\/icons(?:-webfont)?)[\'"]/',
            'use' => '@tabler/icons-react',
        ],
        'opacity on a semantic token' => [
            'pattern' => '/(?<![\w-])(?:bg|text|border(?:-[xytbse])?|ring(?:-offset)?|outline|divide|fill|stroke|from|via|to|decoration|shadow|placeholder|caret|accent)-(?<colour>[a-z][a-z0-9-]*)\/(?:\d+|\[[^\]]*\])/',
            'use' => 'the scale step (bg-red-100, not bg-destructive/10); a semantic token takes no opacity, black, white and gray-alpha-* may',
        ],
        'a shadcn shadow' => [
            'pattern' => '/(?<![\w-])shadow-(?:sm|md|lg|xl|2xl)(?![\w-])/',
            'use' => 'shadow-border, shadow-border-small, shadow-menu or shadow-modal',
        ],
        // Hover that cannot be seen (owner, 2026-12-03, shop-design.md §17): muted and card are near the page's own white,
        // gray-alpha-100 changed a row by 1.13, and white over white changes nothing.
        'a hover that cannot be seen' => [
            'pattern' => '/(?<![\w-])(?:hover|focus|group-hover):bg-(?:muted|card|background|gray-alpha-100|white\/\d+)(?![\w-])/',
            'use' => 'hover:bg-gray-alpha-200 with hover:text-primary on a row or button; a card\'s navy-500 border, shadow-border-medium and lift (rules/design.md, Focus and states)',
        ],
    ];
}

const UI_RAW_CONTROL = '/<(?<tag>button|input|select|textarea|table)(?=[\s>\/])/';

/**
 * @var array<string, array{count: int, why: string}>
 */
const UI_RAW_CONTROL_EXCEPTIONS = [
    'resources/js/components/StaticSelect.tsx' => [
        'count' => 1,
        'why' => 'StaticSelect is the select part: its <button role="combobox"> is what the pages use instead of <select>.',
    ],
    'resources/js/components/StaticSelectList.tsx' => [
        'count' => 1,
        'why' => 'StaticSelect\'s listbox: its search box is the select\'s own part, drawn inside the bordered row around it.',
    ],
    'resources/js/components/AllowedActions.tsx' => [
        'count' => 1,
        'why' => 'A Badge drawn as a button (asChild) so its tooltip opens from the keyboard; Button would lay its height, padding and hover over the badge.',
    ],
    'resources/js/components/ops/BellRows.tsx' => [
        'count' => 1,
        'why' => 'An Item drawn as a button (asChild), like the link rows beside it; Button would lay its height, centring and nowrap over the row.',
    ],
    'resources/js/components/PhoneCards.tsx' => [
        'count' => 1,
        'why' => 'A card\'s title is its one control, stretched over the card as the Link shape beside it is; Button would draw a box around a title.',
    ],
];

/**
 * A bracket value built from a token, the device's insets, or a share of the parent, the screen or the line is not a
 * size of its own; a length in px, rem, em or ch, or a bare number, is.
 */
function uiIsTokenBracket(string $value): bool
{
    if (str_contains($value, 'var(--') || str_contains($value, '--spacing(') || str_contains($value, 'env(')) {
        return true;
    }

    return preg_match('/\d(?:px|rem|em|ch|ex|cm|mm|in|pt|pc)(?![a-z])/', $value) !== 1
        && preg_match('/^-?\d*\.?\d+$/', $value) !== 1;
}

/**
 * A scale step may take opacity, and black, white and gray-alpha are made of it; a semantic token (primary, foreground,
 * ring, card…) has a step for each job instead. A text size before a line height (`text-sm/6`) is not a colour.
 */
function uiMayTakeOpacity(string $colour): bool
{
    return preg_match('/^(?:black|white|transparent|current|inherit|gray-alpha-\d+|[a-z]+-\d+|xs|sm|base|lg|\d?xl)$/', $colour) === 1;
}

/** The opening tag starting at $offset, read past the `=>` of an arrow function inside it. */
function uiOpeningTag(string $code, int $offset): string
{
    return preg_match('/\G<[a-z]+(?:=>|[^>])*>?/s', $code, $match, 0, $offset) === 1 ? $match[0] : '';
}

/**
 * A hidden `type="file"` picker (the button beside it is the control) and a `type="hidden"` value are not controls a
 * person sees, so they are no raw control.
 *
 * @return list<array{line: int, rule: string, found: string}>
 */
function uiConventionBreaksIn(string $code): array
{
    $breaks = [];
    $lineAt = static fn (int $offset): int => substr_count($code, "\n", 0, $offset) + 1;

    if (preg_match_all(UI_RAW_CONTROL, $code, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) > 0) {
        foreach ($matches as $match) {
            $tag = uiOpeningTag($code, $match[0][1]);

            if ($match['tag'][0] === 'input' && preg_match('/\btype="(?:file|hidden)"/', $tag) === 1) {
                continue;
            }

            $breaks[] = ['line' => $lineAt($match[0][1]), 'rule' => 'a raw control', 'found' => '<'.$match['tag'][0]];
        }
    }

    foreach (uiConventionRules() as $name => $rule) {
        if (preg_match_all($rule['pattern'], $code, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) === 0) {
            continue;
        }

        foreach ($matches as $match) {
            if (isset($match['value']) && $match['value'][1] >= 0 && uiIsTokenBracket($match['value'][0])) {
                continue;
            }

            if (isset($match['colour']) && $match['colour'][1] >= 0 && uiMayTakeOpacity($match['colour'][0])) {
                continue;
            }

            $breaks[] = ['line' => $lineAt($match[0][1]), 'rule' => $name, 'found' => $match[0][0]];
        }
    }

    usort($breaks, static fn (array $a, array $b): int => $a['line'] <=> $b['line']);

    return $breaks;
}

/** @return list<string> */
function uiRulesBrokenIn(string $code): array
{
    return array_values(array_unique(array_column(uiConventionBreaksIn($code), 'rule')));
}

/**
 * @return array<string, string>
 */
function uiConventionSources(): array
{
    static $sources = null;

    if ($sources !== null) {
        return $sources;
    }

    $root = dirname(__DIR__, 2);
    $sources = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/resources/js', FilesystemIterator::SKIP_DOTS)) as $file) {
        $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

        if (in_array($file->getExtension(), ['ts', 'tsx'], true) && ! str_starts_with($path, 'resources/js/components/ui/')) {
            $sources[$path] = (string) file_get_contents($file->getPathname());
        }
    }

    ksort($sources);

    return $sources;
}

it('finds a raw control, and leaves the library parts and hidden inputs alone', function () {
    expect(uiRulesBrokenIn('<button type="button" onClick={() => go()}>'))->toBe(['a raw control'])
        ->and(uiRulesBrokenIn("<input\n    value={query}\n/>"))->toBe(['a raw control'])
        ->and(uiRulesBrokenIn('<select name="x">'))->toBe(['a raw control'])
        ->and(uiRulesBrokenIn('<textarea rows={3} />'))->toBe(['a raw control'])
        ->and(uiRulesBrokenIn('<table className="w-full">'))->toBe(['a raw control'])
        ->and(uiRulesBrokenIn('<Button type="button"><Input /><Textarea /><Table><TableRow><InputGroup><SelectTrigger>'))->toBe([])
        ->and(uiRulesBrokenIn("<input\n    ref={picker}\n    onChange={(event) => pick(event)}\n    type=\"file\"\n    className=\"sr-only\"\n/>"))->toBe([])
        ->and(uiRulesBrokenIn('<input type="hidden" name={name} value={value} />'))->toBe([]);
});

it('finds a physical side, with or without a variant', function (string $class) {
    expect(uiRulesBrokenIn("className=\"flex {$class}\""))->toBe(['a physical side']);
})->with([
    'ml-2', 'mr-auto', '-ml-1', 'pl-3', 'pr-px', 'left-0', 'right-2', 'sm:left-4', 'rtl:mr-1', 'hover:pl-[var(--x)]',
    'text-left', 'md:text-right', 'border-l', 'border-r-2', 'border-l-transparent', 'rounded-l-md', 'rounded-r', 'rounded-tl-lg',
]);

it('leaves the logical sides and the classes that only look alike', function () {
    expect(uiRulesBrokenIn('className="ms-2 me-auto ps-3 pe-px start-0 end-2 text-start text-end border-s border-e-2 rounded-s-md rounded-ee-lg"'))->toBe([])
        ->and(uiRulesBrokenIn('className="left-1/2 -translate-x-1/2 rounded-lg border-red-400 rounded-t-md data-[side=left]:slide-in-from-right-2"'))->toBe([])
        ->and(uiRulesBrokenIn('const side = "left"; style={{ paddingLeft: 4 }} const left = rect.left - 2;'))->toBe([]);
});

it('finds a bracket size of its own', function (string $class) {
    expect(uiRulesBrokenIn("className=\"{$class}\""))->toBe(['an arbitrary size']);
})->with([
    'text-[13px]', 'h-[38px]', 'w-[220px]', 'min-h-[120px]', 'max-w-[40rem]', 'top-[57px]', 'sm:size-[18px]', 'gap-[6px]',
    'px-[0.625rem]', '-mt-[2px]', 'rounded-[10px]', 'leading-[1.2]', 'p-[0.3em]', 'max-w-[34ch]', 'w-[calc(100%-2rem)]', 'w-[min(24rem,90vw)]',
]);

it('leaves bracket values built from a token, the insets or a share of the parent, the screen or the line', function () {
    expect(uiRulesBrokenIn('className="h-[calc(var(--control-height)+0.25rem)] w-[var(--radix-popover-trigger-width)] pb-[env(safe-area-inset-bottom)] top-[50%] w-[calc(100%-var(--sidebar-width))] max-h-[70vh] top-[12svh] min-h-[2lh] py-[calc(--spacing(4)-1px)]"'))->toBe([])
        ->and(uiRulesBrokenIn('className="h-control top-topbar p-card text-copy-13 w-(--sidebar-width) grid-cols-[1fr_auto]"'))->toBe([]);
});

it('finds a weight below medium or above semibold', function (string $class) {
    expect(uiRulesBrokenIn("className=\"{$class}\""))->toBe(['a weight other than medium or semibold']);
})->with(['font-normal', 'font-light', 'font-thin', 'font-bold', 'font-extrabold', 'font-black', 'sm:font-bold']);

it('leaves the two weights the interface uses', function () {
    expect(uiRulesBrokenIn('className="font-medium sm:font-semibold font-mono font-sans"'))->toBe([]);
});

it('finds an icon from any library but Tabler', function (string $import) {
    expect(uiRulesBrokenIn($import))->toBe(['an icon library other than Tabler']);
})->with([
    "import { X } from 'lucide-react';",
    "import { FaUser } from 'react-icons/fa';",
    "import { XMarkIcon } from '@heroicons/react/24/outline';",
    'import { Cross2Icon } from "@radix-ui/react-icons";',
    "import { IconX } from '@tabler/icons';",
    "const icons = import('lucide-react');",
]);

it('leaves Tabler and the app\'s own drawings', function () {
    expect(uiRulesBrokenIn("import { IconX } from '@tabler/icons-react';\nimport { Riyal } from '@/components/icons/Riyal';"))->toBe([]);
});

it('finds opacity on a semantic token', function (string $class) {
    expect(uiRulesBrokenIn("className=\"{$class}\""))->toBe(['opacity on a semantic token']);
})->with(['bg-primary/50', 'text-foreground/70', 'hover:bg-destructive/10', 'border-border/60', 'focus-visible:ring-ring/50', 'bg-card/90', 'text-muted-foreground/80', 'bg-logo-navy/80', 'bg-muted/[0.4]']);

it('leaves opacity on black, white, gray-alpha and the scale steps, and the slashes that are not opacity', function () {
    expect(uiRulesBrokenIn('className="bg-black/50 bg-white/90 bg-gray-alpha-100/50 bg-navy-100/40 border-green-600/30 text-sm/6 w-1/2 -translate-x-1/2 bg-transparent"'))->toBe([]);
});

it('finds shadcn\'s shadows, and leaves the materials', function () {
    expect(uiRulesBrokenIn('className="shadow-sm"'))->toBe(['a shadcn shadow'])
        ->and(uiRulesBrokenIn('className="hover:shadow-lg"'))->toBe(['a shadcn shadow'])
        ->and(uiRulesBrokenIn('className="shadow-2xl"'))->toBe(['a shadcn shadow'])
        ->and(uiRulesBrokenIn('className="shadow-border shadow-border-small shadow-menu shadow-modal shadow-tooltip shadow-none"'))->toBe([]);
});

it('finds a hover that cannot be seen, and leaves the ones that can', function (string $class) {
    expect(uiRulesBrokenIn("className=\"{$class}\""))->toBe(['a hover that cannot be seen']);
})->with(['hover:bg-muted', 'focus:bg-muted', 'hover:bg-card', 'hover:bg-gray-alpha-100', 'hover:bg-white/90', 'group-hover:bg-background']);

it('leaves the hovers that can be seen', function () {
    expect(uiRulesBrokenIn('className="hover:bg-gray-alpha-200 hover:text-primary hover:border-navy-500 hover:shadow-border-medium bg-muted bg-card"'))->toBe([]);
});

it('gives each break its line', function () {
    expect(uiConventionBreaksIn("<div>\n<p className=\"ml-2 font-bold\">\n<button>"))->toBe([
        ['line' => 2, 'rule' => 'a physical side', 'found' => 'ml-2'],
        ['line' => 2, 'rule' => 'a weight other than medium or semibold', 'found' => 'font-bold'],
        ['line' => 3, 'rule' => 'a raw control', 'found' => '<button'],
    ]);
});

function uiRawControlsIn(string $code): int
{
    return count(array_keys(array_column(uiConventionBreaksIn($code), 'rule'), 'a raw control', true));
}

it('keeps the raw-control exceptions as many as the files still hold', function () {
    $sources = uiConventionSources();
    $stale = [];

    foreach (UI_RAW_CONTROL_EXCEPTIONS as $path => $exception) {
        $found = isset($sources[$path]) ? uiRawControlsIn($sources[$path]) : 0;

        if ($found < $exception['count']) {
            $stale[] = "{$path}: listed {$exception['count']}, found {$found}";
        }
    }

    expect($stale)->toBe([]);
});

it('keeps resources/js to the touchwood-ui rules', function (string $rule) {
    $sources = uiConventionSources();
    $offenders = [];

    // A moved directory must not make this pass over nothing.
    expect(count($sources))->toBeGreaterThan(100);

    foreach ($sources as $path => $code) {
        $breaks = array_values(array_filter(uiConventionBreaksIn($code), static fn (array $break): bool => $break['rule'] === $rule));

        if ($rule === 'a raw control' && count($breaks) <= (UI_RAW_CONTROL_EXCEPTIONS[$path]['count'] ?? 0)) {
            continue;
        }

        foreach ($breaks as $break) {
            $offenders[] = "{$path}:{$break['line']} {$break['found']}";
        }
    }

    $use = $rule === 'a raw control' ? 'Button, Input, StaticSelect, Textarea or the Table parts' : uiConventionRules()[$rule]['use'];

    expect($offenders)->toBe([], "{$rule}: use {$use}");
})->with(['a raw control', ...array_keys(uiConventionRules())]);
