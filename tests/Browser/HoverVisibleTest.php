<?php

declare(strict_types=1);

use Database\Seeders\PlatformSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Modules\Access\Support\AccessFixtures as Fx;
use Tests\Modules\Access\Support\FakeBreachList;
use Tests\Modules\Access\Support\RecordingSecurityMessages;

use function Pest\Laravel\seed;

/*
| Hover that can be seen (owner, 2026-12-03, shop-design.md §17): every enabled part a person can press changes under
| the pointer by at least 1.15 in contrast, or changes its text, border, shadow, underline, opacity or place. The
| measuring script reads each part's :hover rules from the page's own CSS - its own, or a card's or row's around it -
| and compares the background they give with the one at rest, in light and in dark. A selected or current part, a
| disabled one and a field's label are left out.
*/

// Deliberately no RefreshDatabase: the served application opens its own connection (PanelFrameTest).
beforeEach(function () {
    config(['session.driver' => 'database']);
    seed(PlatformSeeder::class);
    FakeBreachList::install();
    RecordingSecurityMessages::install();
});

const HOVER_MEASURE = <<<'JS'
(() => {
  const rules = [];
  const walk = (list) => { for (const r of list) { if (r.selectorText && r.selectorText.includes(':hover')) rules.push(r); if (r.cssRules) walk(r.cssRules); } };
  for (const sheet of document.styleSheets) { try { walk(sheet.cssRules); } catch (e) {} }
  const parse = (c) => { const m = c.match(/rgba?\(([^)]+)\)/); if (m) { const p = m[1].split(/[\s,/]+/).filter(Boolean).map(Number); return [p[0], p[1], p[2], p.length > 3 ? p[3] : 1]; } const x = c.match(/color\(srgb ([^)]+)\)/); if (!x) return null; const p = x[1].split(/[\s/]+/).map(Number); return [p[0] * 255, p[1] * 255, p[2] * 255, p.length > 3 ? p[3] : 1]; };
  const mix = (t, b) => [0, 1, 2].map((i) => t[i] * t[3] + b[i] * (1 - t[3])).concat(1);
  const ground = (el) => { const stack = []; for (let n = el; n && n.nodeType === 1; n = n.parentElement) { const c = parse(getComputedStyle(n).backgroundColor); if (c && c[3] > 0) { stack.push(c); if (c[3] >= 1) break; } } let b = document.documentElement.dataset.mode === 'dark' ? [0, 0, 0, 1] : [255, 255, 255, 1]; for (let i = stack.length - 1; i >= 0; i--) b = mix(stack[i], b); return b; };
  const lum = (c) => { const f = (v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; }; return 0.2126 * f(c[0]) + 0.7152 * f(c[1]) + 0.0722 * f(c[2]); };
  const ratio = (a, b) => { const x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); };
  const resolve = (el, value) => { const p = document.createElement('span'); p.style.position = 'absolute'; p.style.backgroundColor = value; el.appendChild(p); const v = getComputedStyle(p).backgroundColor; p.remove(); return v; };
  const OTHER = ['color', 'border-color', 'border-top-color', 'border-inline-start-color', 'box-shadow', '--tw-shadow', '--tw-ring-shadow', 'text-decoration-line', 'opacity', 'translate', '--tw-translate-y', 'outline-color'];
  const seen = (el) => {
    for (const r of rules) {
      for (const s of r.selectorText.split(',')) {
        if (!/(?<!\\):hover/.test(s)) continue;
        const own = (s.includes(':where(:hover)') ? s.slice(0, s.indexOf(':where(:hover)')) : s.replace(/(?<!\\):hover/g, '')).trim();
        const pseudo = /::?(?:after|before)$/.test(own);
        let match = false; try { match = el.matches(own.replace(/::?(?:after|before)$/, '')); } catch (e) {}
        if (!match) continue;
        if (pseudo || OTHER.some((p) => r.style.getPropertyValue(p))) return true;
        const bg = r.style.getPropertyValue('background-color');
        if (bg) { const h = parse(resolve(el.parentElement || el, bg)); const rest = ground(el); if (h && ratio(rest, mix(h, el.parentElement ? ground(el.parentElement) : rest)) >= 1.15) return true; }
      }
    }
    return false;
  };
  const skip = (el) => el.matches(':disabled, [aria-disabled=true], [data-disabled], [aria-current=page], [aria-selected=true], [aria-pressed=true], [data-state=active], [data-state=on], [data-active=true], label, [role=tab][aria-selected=true]');
  const failing = [];
  for (const el of document.querySelectorAll('a[href], button, [role=tab], [role=menuitem], summary')) {
    const box = el.getBoundingClientRect();
    if (box.width === 0 || box.height === 0 || skip(el)) continue;
    let ok = false;
    for (let n = el, up = 0; n && up < 5 && !ok; n = n.parentElement, up++) ok = seen(n);
    if (!ok) failing.push((el.dataset.test || el.getAttribute('aria-label') || el.textContent || el.tagName).trim().replace(/\s+/g, ' ').slice(0, 40));
  }
  return failing;
})()
JS;

/** @return list<string> */
function hoverFailingIn(mixed $page, string $mode): array
{
    $page->script("document.documentElement.dataset.mode = '{$mode}'");

    return $page->script(HOVER_MEASURE);
}

function hoverSignInStaff(): mixed
{
    $email = (string) DB::table('access.staff_users')->where('id', Fx::staff(superAdmin: true))->value('email');

    return visit('/admin/sign-in')
        ->type('#email', $email)
        ->type('#password', Fx::STAFF_PASSWORD)
        ->click('button[type="submit"]')
        ->assertPathIs('/admin/sign-in/code')
        ->type('input[autocomplete="one-time-code"]', RecordingSecurityMessages::installed()->lastCode())
        ->click('button[type="submit"]')
        ->assertPathIs('/admin');
}

it('shows a hover on every part of the shop a person can press, light and dark', function (string $path) {
    $page = visit($path);

    expect(hoverFailingIn($page, 'light'))->toBe([])
        ->and(hoverFailingIn($page, 'dark'))->toBe([]);
})->with(['/sa/ar', '/sa/en/sign-in', '/sa/ar/register']);

it('shows a hover on every part of the panel a person can press, light and dark', function () {
    $page = hoverSignInStaff();

    foreach (['/admin', '/admin/products', '/admin/orders', '/admin/coupons/new'] as $path) {
        $page->navigate($path, BROWSER_SLOW_PAGE_LOAD);

        expect(hoverFailingIn($page, 'light'))->toBe([], "{$path} light")
            ->and(hoverFailingIn($page, 'dark'))->toBe([], "{$path} dark");
    }
});

it('finds a part with no hover, so the measure is not blind', function () {
    $page = visit('/sa/en/sign-in');
    $page->script("document.body.insertAdjacentHTML('beforeend', '<a href=\"#x\" class=\"bare\" data-test=\"bare-link\" style=\"display:block;width:40px;height:20px\">x</a>')");

    expect(hoverFailingIn($page, 'light'))->toContain('bare-link');
});
