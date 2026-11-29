<?php

declare(strict_types=1);

/*
| Colours live in resources/css/themes.css (and app.css, which maps them to Tailwind's names) and nowhere else: one
| hard-coded colour in one component is a component that ignores dark mode and every later palette change.
*/

/** The one file allowed to hold colour values, plus the file that maps them to Tailwind's names. */
const THEME_FILES = ['resources/css/themes.css', 'resources/css/app.css'];

/**
 * Whether a file may contain a colour value. Named so the rule itself can be tested rather than
 * only applied — a guard whose rule is wrong passes over everything.
 */
function mayHoldColours(string $path): bool
{
    return in_array($path, THEME_FILES, true);
}

/**
 * Colour values written directly: #0b3b63, rgb(...), rgba(...), hsl(...), oklch(...).
 *
 * One exception, shadcn's Chart (`components/ui/chart.tsx`, as its CLI writes it; dashboard.md §4): a Tailwind
 * selector that **finds** Recharts' own default lines by the value they carry (`[stroke='#ccc']`) to paint them
 * with a token. The value there is matched, never painted.
 *
 * @return list<string>
 */
function colourLiteralsIn(string $code, bool $isShadcnChart = false): array
{
    $found = [];

    if ($isShadcnChart) {
        $code = (string) preg_replace("/\\[(stroke|fill)='#[0-9a-fA-F]{3,8}'\\]/", '', $code);
    }

    foreach (['/#[0-9a-fA-F]{3,8}\b/', '/\b(rgb|rgba|hsl|hsla|oklch|lab)\s*\(/'] as $pattern) {
        if (preg_match_all($pattern, $code, $matches) > 0) {
            array_push($found, ...$matches[0]);
        }
    }

    return $found;
}

it('detects a colour written into code', function (string $code) {
    expect(colourLiteralsIn($code))->not->toBeEmpty();
})->with([
    'a hex colour' => ['background: #0B3B63;'],
    'a short hex colour' => ['color: #fff'],
    'a hex colour in a class' => ['className="bg-[#0B3B63]"'],
    'rgb' => ['border: 1px solid rgb(11, 59, 99)'],
    'rgba with spaces' => ['box-shadow: 0 0 0 rgba (0,0,0,.4)'],
    'oklch' => ['--x: oklch(0.7 0.1 250)'],
]);

it('ignores a selector that finds Recharts\' default lines by their value, and still sees a colour painted beside it', function () {
    expect(colourLiteralsIn("className=\"[&_.recharts-cartesian-grid_line[stroke='#ccc']]:stroke-border/50\"", true))->toBeEmpty()
        ->and(colourLiteralsIn("className=\"[&_line[stroke='#ccc']]:stroke-[#ccc]\"", true))->toBe(['#ccc'])
        ->and(colourLiteralsIn('stroke="#ccc"', true))->toBe(['#ccc'])
        // Only in shadcn's Chart: anywhere else the same selector is a colour like any other.
        ->and(colourLiteralsIn("className=\"[&_line[stroke='#ccc']]:stroke-border\""))->toBe(['#ccc']);
});

it('ignores code that names a token instead of a colour', function () {
    expect(colourLiteralsIn('className="bg-primary text-muted-foreground bg-red-100 rounded-lg shadow-border-small"'))->toBeEmpty();
});

it('keeps every colour in the theme files, so a campaign theme is data', function () {
    $root = dirname(__DIR__, 2);
    $offenders = [];
    $scanned = 0;

    foreach ([$root.'/resources/js', $root.'/resources/css'] as $directory) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if (! in_array($file->getExtension(), ['ts', 'tsx', 'css'], true)) {
                continue;
            }

            $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

            if (mayHoldColours($path)) {
                continue;
            }

            $scanned++;
            $literals = colourLiteralsIn((string) file_get_contents($file->getPathname()), $path === 'resources/js/components/ui/chart.tsx');

            if ($literals !== []) {
                $offenders[] = $path.': '.implode(', ', array_unique($literals));
            }
        }
    }

    // A moved directory must not make this pass over nothing.
    expect($scanned)->toBeGreaterThan(15)
        ->and($offenders)->toBe([]);
});

it('allows colours in the theme files and nowhere else', function (string $path, bool $allowed) {
    expect(mayHoldColours($path))->toBe($allowed);
})->with([
    'the themes file' => ['resources/css/themes.css', true],
    'the token map' => ['resources/css/app.css', true],
    'a page' => ['resources/js/pages/Access/Admin/SignIn.tsx', false],
    'a layout' => ['resources/js/layouts/AdminLayout.tsx', false],
    'a shadcn component' => ['resources/js/components/ui/button.tsx', false],
    'another css file' => ['resources/css/print.css', false],
]);

it('gives light and dark the same tokens, so neither can forget one', function () {
    $css = (string) file_get_contents(dirname(__DIR__, 2).'/resources/css/themes.css');
    $css = (string) preg_replace('#/\*.*?\*/#s', '', $css);

    preg_match_all('/(?<selector>[^{}]+)\{(?<body>[^{}]*)\}/s', $css, $blocks, PREG_SET_ORDER);

    $modes = [];

    foreach ($blocks as $block) {
        $selector = trim($block['selector']);

        if (str_contains($selector, "data-mode='")) {
            preg_match_all('/--[a-z0-9-]+(?=\s*:)/', $block['body'], $names);
            $modes[$selector] = array_values(array_unique($names[0]));
            sort($modes[$selector]);
        }
    }

    expect($modes)->toHaveCount(2);

    [$light, $dark] = array_values($modes);

    // A step missing from one mode silently keeps the other's value, which is how one badge ends up unreadable.
    expect(count($light))->toBeGreaterThan(100)
        ->and(array_values(array_diff($light, $dark)))->toBe([], 'defined in light only')
        ->and(array_values(array_diff($dark, $light)))->toBe([], 'defined in dark only');
});
