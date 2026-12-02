<?php

declare(strict_types=1);

/*
| shadcn's parts carry the look of the design system (docs/design-system), plus four edits a reinstall
| would silently take back out, so each is checked here rather than remembered:
|
|   2. Sonner reads the theme from the server's page data, not from next-themes.
|   3. DirectionProvider (and shadcn's TooltipProvider) wrap the app, in both entries.
|   4. The sidebar's rail is placed with -end-4 / start-0, so it follows the sidebar in Arabic.
|   5. shadcn's own screen-reader words read ours (the ui.php word files), not English only.
*/

const SHADCN_UI = 'resources/js/components/ui';

/**
 * The code without its comments: each edit's note names what it replaced ("upstream reads the theme
 * from next-themes"), and a note is not the code it describes.
 */
function withoutComments(string $code): string
{
    return (string) preg_replace(['#/\*.*?\*/#s', '#(^|\s)//[^\n]*#'], ['', '$1'], $code);
}

function shadcnSource(string $relative): string
{
    $path = dirname(__DIR__, 2).'/'.$relative;

    expect(is_file($path))->toBeTrue("{$relative} is missing");

    return withoutComments((string) file_get_contents($path));
}

it('lets the toasts read the theme the server chose (edit 2)', function () {
    $sonner = shadcnSource(SHADCN_UI.'/sonner.tsx');

    expect($sonner)->not->toContain('next-themes')
        ->and($sonner)->toContain('usePage<SharedProps>()')
        ->and($sonner)->toContain('theme={theme.choice}');

    $package = json_decode(shadcnSource('package.json'), true, flags: JSON_THROW_ON_ERROR);

    expect(array_keys($package['dependencies'] ?? []))->not->toContain('next-themes');
});

it('wraps the app in the direction and tooltip providers, in the browser and on the server (edit 3)', function (string $entry) {
    expect(shadcnSource($entry))->toContain('<Providers direction={firstDirection(props.initialPage.props)}>');
})->with(['resources/js/app.tsx', 'resources/js/ssr.tsx']);

it('gives the providers the page\'s direction', function () {
    $providers = shadcnSource('resources/js/components/Providers.tsx');

    expect($providers)->toContain('<DirectionProvider dir={dir}>')
        ->and($providers)->toContain('<TooltipProvider>')
        ->and($providers)->toContain("router.on('navigate'");
});

it('keeps the sidebar\'s rail on the sidebar\'s edge in Arabic (edit 4)', function () {
    $sidebar = shadcnSource(SHADCN_UI.'/sidebar.tsx');
    $rail = substr($sidebar, (int) strpos($sidebar, 'function SidebarRail'), 2500);

    expect($rail)->toContain('group-data-[side=left]:-end-4')
        ->and($rail)->toContain('group-data-[side=right]:start-0')
        ->and($rail)->not->toContain('group-data-[side=left]:-right-4')
        ->and($rail)->not->toContain('group-data-[side=right]:left-0');
});

it('lets the phone\'s sidebar say its name in the page\'s language (edit 5)', function () {
    $sidebar = shadcnSource(SHADCN_UI.'/sidebar.tsx');

    expect($sidebar)->toContain('<SheetTitle>{t("ui.sidebar")}</SheetTitle>')
        ->and($sidebar)->toContain('<SheetDescription>{t("ui.sidebar_description")}</SheetDescription>')
        ->and($sidebar)->not->toContain('<SheetTitle>Sidebar</SheetTitle>');

    foreach (['en', 'ar'] as $locale) {
        $words = require dirname(__DIR__, 2)."/lang/{$locale}/ui.php";

        expect($words)->toHaveKeys(['sidebar', 'sidebar_description']);
    }
});
