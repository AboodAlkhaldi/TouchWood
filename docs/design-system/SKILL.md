---
name: touchwood-ui
description: "Apply this skill for anything a TouchWood page shows or how it looks: Inertia + React pages and components under resources/js, the shadcn parts in components/ui, Tailwind classes and the design tokens in resources/css/themes.css and app.css, and the admin panel, customer account, sign-in and shop screens. Trigger for 'build a page', 'add a component', 'which component', 'colours', 'badge', 'typography', 'styling', 'dark mode', 'right to left', 'review this UI', and before creating any new component. Backend layers (handlers, domain, repositories, migrations) are the project's own rules in docs/CONVENTIONS.md."
license: MIT
metadata:
  author: touchwood
---

# TouchWood UI

**Read when:** building, changing or reviewing anything a TouchWood page shows: the admin panel, the customer's account, the sign-in pages or the shop.
**Owns:** the order to work in, the checks, and where each UI rule lives.
**See also:** [DESIGN.md](DESIGN.md) · [rules/README.md](rules/README.md) · [docs/modules/frontend.md](../../../docs/modules/frontend.md) (SSR, links, page data, forms, history, budgets, accessibility) · [docs/CONVENTIONS.md](../../../docs/CONVENTIONS.md)

## Basics

- One system for every screen: Inertia 3, React 19, shadcn/ui on radix-ui, Tailwind 4. The panel and the shop share every token and component; the shop changes only what [rules/design.md](rules/design.md#areas) lists.
- For how things look, this skill wins over `docs/modules/frontend.md` §1.8, §1.10 and §1.11, a code comment citing Geist, a memory, and the generic `tailwindcss-development` skill.

## Before building

1. **Look.** Read [DESIGN.md's Components](DESIGN.md#components) and search `resources/js/components/` by name.
2. **Use what exists** ([rules/components.md](rules/components.md#use-what-exists)).
3. **Build only with approval.** Name the closest component and why it does not fit, then ask the person. A job in [Not built yet](DESIGN.md#not-built-yet) is built to its description there. Build it in `resources/js/components/` (or add a shadcn part with its CLI) from the tokens. In the same change, add its row to DESIGN.md's Components and drop its Not built yet row. A rename or a move updates its row.
4. **Check** (below).
5. **Look at it** in Arabic and English, light and dark, at phone width, and in its empty, loading, error and disabled states.

## Checks

| Command | Fails on |
|---|---|
| `npm run types` | a TypeScript error |
| `./vendor/bin/pest tests/Architecture/UiConventionsTest.php` | **run after every UI change:** a raw `<button>`, `<input>`, `<select>`, `<textarea>` or `<table>`; a physical side (`ml-2`, `left-0`, `text-right`); an arbitrary size (`h-[38px]`; a bracket may hold only `var(--…)`, `env(…)` or a percentage); a weight other than medium or semibold; an icon library other than Tabler; opacity on a colour token other than black, white and `gray-alpha-*`; `shadow-sm` to `shadow-2xl` |
| `tests/Architecture/ThemeTokensTest.php` | a colour value outside `themes.css` and `app.css` |
| `tests/Architecture/TypeTokensTest.php` | a type class `app.css` does not define |
| `tests/Architecture/ClassMergeTest.php` | `cn` not knowing a type class or shadow `app.css` defines |
| `tests/Architecture/ShadcnEditsTest.php` | a lost edit to shadcn's code |
| `npm run build && ./vendor/bin/pest tests/Architecture/JavaScriptBudgetTest.php` | a page over its JavaScript budget |
| `./vendor/bin/pest --exclude-testsuite=Browser` | any of the above, and the rest of the suite |
| `composer check` / `composer check:browser` | everything before a commit / the browser tests |

`components/ui/` is outside UiConventionsTest: shadcn's parts define the controls.

## Where things live

| What | Where |
|---|---|
| Colour, shadow and backdrop values, light and dark | `resources/css/themes.css` |
| Tailwind names, sizes, type, corners, motion, `shop-box`, the shop area | `resources/css/app.css` |
| Token values and every component with its props | [DESIGN.md](DESIGN.md) |
| Rules, one topic per file | [rules/](rules/README.md) |
| shadcn parts | `resources/js/components/ui/` (its CLI; `components.json`) |
| Shared components | `resources/js/components/`; Geist pieces shadcn lacks in `components/geist-only/`; the shop's in `components/shop/` |
| A module's own components | `resources/js/components/<module>/` |
| Pages | `resources/js/pages/{Module}/{Admin,Storefront}/` |
| Layouts | `resources/js/layouts/` |
| Helpers (`t()`, `useLink()`, checks, digits, money) | `resources/js/lib/` |
| Page data types | `resources/js/types/generated/` (generated, never by hand); the shared envelope in `types/page.ts` |
| Words | `lang/{ar,en}/` and each module's `Presentation/lang/{ar,en}/` |
| The shop's design decisions | [docs/modules/shop-design.md](../../../docs/modules/shop-design.md) |

## Quick lookup

| Task | Go to |
|---|---|
| Pick a component | [rules/components.md](rules/components.md) |
| Pick a form field's control | [rules/inputs.md](rules/inputs.md) |
| A form: checks, errors, saving | [rules/forms.md](rules/forms.md) |
| Colours, areas, type, sizes, motion, icons, RTL, money and dates | [rules/design.md](rules/design.md) |
| Lay out a page, a form or a table | [rules/layouts.md](rules/layouts.md) |
| A list page | [rules/lists.md](rules/lists.md) |
| A record page | [rules/records.md](rules/records.md) |
| Statuses and their colours | [rules/workflows.md](rules/workflows.md) |
| A page's controller call, data, links, errors | [rules/pages.md](rules/pages.md) |
| Words and translations | [rules/translations.md](rules/translations.md) |
| Permissions on a page | [rules/permissions.md](rules/permissions.md) |
| A report or the home's cards | [rules/reports.md](rules/reports.md) |
| The panel's sidebar, top bar and person menu | [rules/shell.md](rules/shell.md) |
| A shop page | [rules/storefront.md](rules/storefront.md) |
