# Design Foundations

**Read when:** choosing a colour, surface, size, corner, shadow, type style, weight, motion or icon, or showing numbers, money or dates.
**Owns:** how the tokens are used: colour rules, the two areas, surfaces and materials, type and weights, focus and states, motion, sizes, icons, theme and dark mode, text direction, numbers, money and dates. The values are in [../DESIGN.md](../DESIGN.md).
**See also:** [components.md](components.md) · [layouts.md](layouts.md) · [storefront.md](storefront.md)

## Colour

- Colours only through tokens: a semantic name (`bg-primary`, `text-muted-foreground`) or a scale step (`bg-red-100`). No colour value outside `themes.css` and `app.css`.
- Pick a step by its job ([the step table](../DESIGN.md#tokens--colors)), not by how it looks.
- Opacity only on black, white and `gray-alpha-*`. Any other colour uses its step: `bg-red-100`, not `bg-destructive/10`.
- Navy is the brand; copper is the logo's second colour and the shop's accent. `accent` is a neutral hover, never copper.
- A fixed token (`logo-*`, `on-photo-ink`) is only for the logo, the shop's top bar and footer, and over photos; never for text or a surface that follows the mode.
- A new step or scale needs the person's approval, and goes in `themes.css` for both modes, mapped in `app.css`.

## Areas

`<html data-area>` is `shop` on every page whose component sits under `Storefront/` (the shop, the customer's account, the shop's sign-in) and `panel` elsewhere. `resources/views/app.blade.php` writes it; `SyncDocument` keeps it right after each visit.

- The area swaps CSS variables in `app.css`; the classes stay the same. The shop gets larger content text, finger-sized controls and a white page (its corners are the panel's since 2026-12-02); the values are in [DESIGN.md](../DESIGN.md#tokens--typography).
- `text-sm` is the content size (13px in the panel, 15px in the shop), not Tailwind's 14px.
- A page never sets these sizes itself: `h-control`, `text-copy`, `rounded-xl`, and the area gives the value.

## Surfaces

- Panel: content sits on cards (`bg-card rounded-xl shadow-border-small p-card`) on the grey `bg-page`. Shop: the page is white; a band brings its own ground ([storefront.md](storefront.md#the-frame)).
- Floating layers (menus, dialogs, sheets, toasts) are `bg-popover`.
- In dark mode height reads as lightness: the page (`background-200`) is darkest, one step off true black; cards (`background-100`) are lighter; raised layers lighter again.

## Materials

A shadow carries its own hairline ring, so a surface never adds `border` on top.

| Surface | Corner | Shadow |
|---|---|---|
| Control (button, input, select, checkbox), menu row | `rounded-md` | `shadow-border`, or a 1px `border-input` |
| Tooltip | `rounded-md` | `shadow-tooltip` |
| Menu, popover, select list, date picker, toast, `SaveBar` | `rounded-lg` | `shadow-menu` on `bg-popover`; `p-2` in menus and lists, `p-3` around a calendar |
| Card, panel, table | `rounded-xl` | `shadow-border-small`; `shadow-border-medium` raised, `shadow-border-large` floating |
| Dialog, confirm, panel side sheet | `rounded-2xl` | `shadow-modal` over `bg-backdrop` |
| Badge, switch, avatar | `rounded-full` | none |
| A focused / an invalid field | — | `shadow-focus-input` / `shadow-error-input` |

- `shadow-xs` and the `shadow-sm` … `-2xl` family are for shadcn's code only.
- Where the browser draws `corner-shape` (Chrome, Edge), every rounded part is a squircle with a larger radius, set once in
  `app.css`; a page never sets `corner-shape` itself, and `rounded-full` stays a circle (shop-design.md §19).
- A track holding buttons (segmented tabs, the pager) is as tall as the controls beside it, with 2px padding; its corner is the buttons' corner plus that padding.

## Type

- Use a preset (`text-heading-16`, `text-label`, `text-copy`), not `text-sm font-medium` pairs. `body` is `text-copy font-medium`.
- Every section title (card, accordion section, settings box, dialog, sheet) is `text-heading-16`. `text-heading-48` and `-40` are for the shop's display headings only.
- Tables and captions use `text-label-12`; badges `text-label-11`.
- Line heights stay about 1.7× the size, Arabic or not: Arabic letters (`ع`, `ق`, the mark under `إ`) reach far below the line, and a shorter box with `overflow: hidden` cuts them.
- Arabic is never letter-spaced; the heading presets tighten English only.

## Font weights

- Medium (500) is the lightest weight and is the body's; there is no 400 face. Never `font-normal`, `font-light` or `font-thin`, and never `font-medium` on text that inherits it.
- Semibold (600) marks headings, table heads, links and badges.
- Buttons stay medium (`text-button`). Bold (700) is not used.

## Focus and states

- Buttons, links, triggers: `focus-visible:focus-ring`.
- Text inputs and boxed selects: `focus-visible:border-focus focus-visible:shadow-focus-input`, at once, with no transition. In the panel the edge is `gray-alpha-500` and hover darkens it to `gray-alpha-600` (shop-design.md §18); in the shop `border-input`, hover `gray-alpha-500`. A field with an icon is an `InputGroup`, which draws the one border.
- A field's own hover is `hover-control:`, never `hover:`: the browser marks a control hovered while its `<label>` is.
- Hover on neutral surfaces (ghost and outline buttons, menu items, tabs, sidebar rows, rows that open a record) is
  `hover:bg-gray-alpha-200`, and a label's text turns navy (`hover:text-primary`); pressed, open and selected take
  `gray-alpha-300` (owner 2026-12-03, shop-design.md §17).
- The navy and destructive buttons darken and rise 1 px (`hover:-translate-y-px`, none with reduced motion); the grey
  button takes `gray-300` and navy text.
- A card or tile that opens something: `hover:border-navy-500 hover:shadow-border-medium hover:-translate-y-0.5`.
- Never a hover that equals the rest (`hover:bg-transparent` on a button, `hover:bg-white/90` on white, `hover:bg-muted`):
  every enabled clickable part changes by at least 1.15 in contrast or changes colour (`HoverVisibleTest`).
- Invalid: `aria-invalid:border-red-800 aria-invalid:shadow-error-input`. Disabled: `gray-100` fill, `gray-700` text, no hover.
- Every enabled button, link, tab, option and menu item shows a pointer (`app.css`).
- Text links are `--link`, semibold, no underline: the `link` utility, `Button variant="link"`, or a bare `<a href>`. Navigation links (sidebar, breadcrumbs, menu rows) keep their own colours.
- Blue means the click goes to another page. A value that opens a popover, dialog or sheet in place ("3 stores") is `Button variant="dashed"`; any other in-page action keeps a button's shape (`outline` "Clear filters", `ghost` with an icon for "Show all").
- Focus moved by a script that should be seen passes `{ focusVisible: true }`.

## Motion

Layers open and close at once unless the motion tells the person something.

| Layer | Open | Close |
|---|---|---|
| Menus, selects, popovers, comboboxes, hover cards, search palette | instant | instant |
| Bottom sheet (menus under 640px, the shop's filter and sort) | `animate-sheet-in`: up 450ms on `ease-sheet` | `animate-sheet-out`: down 300ms |
| Panel side sheet | `animate-sheet-side-in`: fades in 200ms where it stands | fades 200ms while moving toward its edge |
| Shop drawer (`SheetContent edge`) | slides in from its edge, 250ms on `ease-sheet` | slides back out with a fade, 200ms |
| Backdrop | `animate-backdrop-in` 150ms | `animate-backdrop-out` 150ms |
| Tooltip | after 400ms; instant while moving across triggers | instant |
| Dialog, confirm | `animate-dialog-in`: fades in 200ms, growing from 96% | `animate-dialog-out`: 150ms back to 96% |
| Toast | slides in with a fade, 350ms | fades, 150ms |
| Fields a switch reveals | `animate-reveal-open` 250ms | `animate-reveal-close` 200ms |
| Text waiting for an answer | `animate-shimmer`, `text-shimmer` | |

- Time a fade with `animation-duration-*`, never `duration-*`, which also sets `transition-duration`.
- A dialog opened from the keyboard many times a day passes `instant` to `DialogContent` (the admin search).
- `prefers-reduced-motion` turns the fades off and stops moving bands (`app.css`).

## Sizes

- Heights come from the tokens (`h-control`, `h-control-sm`, `p-card`; [values](../DESIGN.md#tokens--spacing--shapes)), never a fixed height.
- A stacked field puts `gap-2` between label and control; fields side by side use `gap-3`.
- A checkbox or radio sits on its label's first line: `<Field orientation="horizontal">`.
- Menu and list rows are `min-h-control` with `py-1.5`, 44px on phones (`max-sm:min-h-11`).
- Badges are `h-5`. Switches are 36×20 with a 16px thumb (`sm` 28×16), `switch-on` when on, `gray-600` when off.
- On touch screens text fields render at 16px (`app.css`), because iOS Safari zooms into anything smaller.

## Icons

- Tabler only, as `IconX` from `@tabler/icons-react`. A menu entry names its icon through `MenuIcon`, because PHP names the icon.
- 16px in buttons, fields, rows, tabs, chevrons and sort arrows; 14px beside 12px text (badges, captions); 12px for the ✕ in a 20px round button and a checkbox tick; 20px in the top bar.
- Direction icons flip with `rtl:rotate-180`; a clock or a logo does not.
- When Tabler has nothing for the meaning, ask before drawing one, on Tabler's 24px grid with a 2px round stroke.

## Theme

- `themes.css` defines the values for `:root, [data-mode='light']` and `[data-mode='dark']`; `app.css` maps them in `@theme inline` and makes `dark:` match `[data-mode='dark']`. Every step swaps, so a class never needs a `dark:` twin.
- The semantic names are defined on every `[data-mode]`, so an element can carry `data-mode="dark"` inside a light page (the shop's footer).
- The server renders the mode into `<html data-mode>`. Light is the default; System follows the device only once the person chooses it, through a line in the head that runs before the first paint.
- `SyncDocument` keeps `lang`, `dir`, `data-mode` and `data-area` right after every visit. A component never reads the mode from `document`.
- A campaign theme sets only image properties, never a colour, corner or shadow token ([storefront.md](storefront.md#the-theme-artwork-from-content)).
- The root size is 16px.

## Text direction

- `Providers` wraps the app in Radix's `DirectionProvider` from the page's `direction`. Arabic pages are `lang="ar" dir="rtl"`, English pages `lang="en" dir="ltr"`.
- Logical sides only: `ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`, `text-start`.
- Two inline Arabic pieces side by side (a label and a name) join their letters across a margin: put them in a `flex items-baseline gap-*` row, or keep a real space.
- Every email, code and English-text input is `dir="ltr"`; on an Arabic page it still starts from the right (`app.css`).

## Money, numbers and dates

- **Digits:** Latin (0–9) everywhere. Typed Arabic-Indic digits become 0–9 (`toLatinDigits()`). `LatinDigitsTest` keeps them out of the lang files and formatters.
- **Amounts:** the server writes them (`MoneyData.text`); the page shows them with `<Money>` and never formats an amount again. Money columns sit at `ltr:text-end`.
- **Counts:** every count a person reads goes through `figure(locale, n)`, never `String(n)`. IDs, codes, phones, years and field values keep raw digits.
- **Moments:** `Time`, in the store's clock: relative in a list, full on hover; the full moment on a detail page. `useMoments()` and `formatDate()` inside a sentence. Never `Intl.DateTimeFormat` or `toLocaleString` in a component.
- **Direction:** phones, emails, IDs and codes sit in `<bdi dir="ltr">` on the value, never on the cell around it. `isolate()` keeps a value in its own direction inside a sentence.
- **Empty:** a muted em dash (—).
- **File sizes:** in the page's language, Latin digits (`lib/file-size.ts`).

## Verify

```bash
./vendor/bin/pest tests/Architecture/UiConventionsTest.php tests/Architecture/ThemeTokensTest.php tests/Architecture/TypeTokensTest.php tests/Architecture/LatinDigitsTest.php
grep -rnE '<(TableCell|TableHead|td|th)\b[^>]*dir="ltr"' resources/js --include='*.tsx'   # prints nothing: dir="ltr" goes on the value
```
