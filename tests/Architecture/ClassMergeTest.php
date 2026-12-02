<?php

declare(strict_types=1);

/*
| shadcn's class merger knows the type scale and the shadow names app.css defines (resources/js/lib/cn.ts).
|
| Told nothing, the merger read `text-label-12` as a colour: a green badge lost its green. Three things keep it
| right, and each is checked here: the bundler and the type checker point the bare `cn` import at our configured
| copy, and that copy's lists cover every type class and shadow `resources/css/app.css` defines.
*/

function classMergeFile(string $relative): string
{
    $path = dirname(__DIR__, 2).'/'.$relative;

    expect(is_file($path))->toBeTrue("{$relative} is missing");

    return (string) file_get_contents($path);
}

/**
 * The type scale's pattern in lib/cn.ts, as PHP reads a pattern.
 */
function classMergeTypePattern(): string
{
    if (preg_match('#const TYPE_SCALE = /(.+)/;#', classMergeFile('resources/js/lib/cn.ts'), $match) !== 1) {
        throw new RuntimeException('lib/cn.ts no longer declares TYPE_SCALE as one pattern.');
    }

    return '#'.$match[1].'#';
}

it('points the bundler at the configured merger, for the bare name only', function () {
    $vite = classMergeFile('vite.config.ts');

    expect($vite)->toContain('find: /^cn$/')
        ->and($vite)->toContain("new URL('./resources/js/lib/cn.ts', import.meta.url)");
});

it('points the type checker at the same file', function () {
    $paths = json_decode(classMergeFile('tsconfig.json'), true, flags: JSON_THROW_ON_ERROR)['compilerOptions']['paths'];

    expect($paths['cn'] ?? null)->toBe(['./resources/js/lib/cn.ts']);
});

it('reads every type class app.css defines as a font size', function () {
    preg_match_all('/@utility text-((?:heading|label|copy|button)(?:-[0-9]+)?)\s*\{/', classMergeFile('resources/css/app.css'), $matches);
    $sizes = $matches[1];

    expect(count($sizes))->toBeGreaterThan(20)
        ->and($sizes)->toContain('label-11', 'label', 'copy', 'button');

    foreach ($sizes as $size) {
        expect(preg_match(classMergeTypePattern(), $size))->toBe(1, "text-{$size} is not in lib/cn.ts's type scale");
    }
});

it('does not take a colour for a font size', function (string $colour) {
    expect(preg_match(classMergeTypePattern(), $colour))->toBe(0);
})->with(['foreground', 'muted-foreground', 'gray-900', 'red-100', 'primary-foreground', 'current']);

it('knows every shadow app.css defines', function () {
    $cn = classMergeFile('resources/js/lib/cn.ts');
    preg_match_all('/--shadow-([a-z-]+):/', classMergeFile('resources/css/app.css'), $defined);
    $ours = array_values(array_diff($defined[1], ['xs', 'sm', 'md', 'lg']));

    if (preg_match('/const SHADOWS = \[([^\]]*)\];/', $cn, $list) !== 1) {
        throw new RuntimeException('lib/cn.ts no longer declares SHADOWS as one list.');
    }

    preg_match_all("/'([a-z-]+)'/", $list[1], $known);

    expect($ours)->not->toBeEmpty()
        ->and($known[1])->toEqualCanonicalizing($ours)
        ->and($cn)->toContain('shadow: [{ shadow: SHADOWS }]');
});
