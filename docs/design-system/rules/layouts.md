# Page Layouts

**Read when:** laying out a list, record, create, edit or settings page, its header, sections, field grids or tables.
**Owns:** the panel page frame and widths, `PageHeader`, field grids, sections, the table look, where an add or edit form goes, and the create, edit, settings, account and sign-in recipes.
**See also:** [lists.md](lists.md) · [records.md](records.md) · [inputs.md](inputs.md) · [components.md](components.md) · [storefront.md](storefront.md) (the shop's frame)

## Page frame

- A panel page is `flex flex-1 flex-col gap-5 p-4 md:p-5`, drawn by `AdminLayout`; a page passes `title`, `subtitle`, `action` and `breadcrumbs`.
- `<Head title>` is the page's `title`; `AdminLayout`, `StorefrontLayout`, `AccountLayout` and `SignInLayout` set it.
- Spacing inside a card and between list rows stays under the 20px between sections.
- Width follows the content. Lists, record pages and forms holding a table are full width. Other create and edit pages sit in a centred column: `max-w-2xl` (672px) for one section, `max-w-5xl` (1024px) for several. Settings pages use `max-w-4xl`.
- The shop's pages sit in `shop-box` instead ([storefront.md](storefront.md)).

## Page header

```tsx
<AdminLayout title={person.name} breadcrumbs={[{ label: t('access::staff.title'), href: link('access.staff.list') }]} action={actions}>
```

- The trail names the page: its last step is the page itself, unlinked, and is the page's `h1` in `text-heading-16` (`PageHeader`). Left out, `breadcrumbs` is worked out from the menu.
- The trail is Module › the record's code or name › the action (`Staff › Noura › Edit`); every step but the last links to a real page. It lines up with the start edge of the content.
- On a phone the trail shows the page only; `phoneTrail="lastTwo"` keeps the step above and folds the rest into a menu.
- Header actions are `size="lg"`; how they group: [records.md](records.md#header-and-actions).
- An optional status badge sits beside the title; an optional one-line subtitle under the row.

## Field grids

- A form page's fields are two per row (`grid gap-4 sm:grid-cols-2`), one on phones. A single-line field takes one column, even alone on its row. Only a multi-line field spans both (`sm:col-span-2`): a textarea, an editor, an upload area.
- Filters and a record's facts are four per row: `grid grid-cols-4 gap-4`, each `col-span-4 sm:col-span-2 lg:col-span-1`. A fact never spans; a long value wraps.
- Dialog and side-sheet fields stack one per row (`flex flex-col gap-4`).

## Sections

- A form's sections are `Card`s, each with a title and a one-line muted description above its fields. A form never puts fields in an accordion or behind tabs.
- A record page's sections are card-like accordion sections ([records.md](records.md#sections)).

## Tables

- A 44px head with `gray-1000` 12px semibold text (`TableHead`); 12px rows (`text-label-12`). A list's head has no fill; record and report tables use `table-head` (`[&_th]:bg-table-head` on `TableHeader`).
- Cells `px-3 py-2.5`. A row that opens its record carries one real link stretched over the row and `data-opens` on the row, which gives it the `gray-alpha-200` hover (`TableRow`); other rows have no hover.
- A column is as wide as its header on one line, or its widest value. Numbers `tabular-nums`, money at `ltr:text-end`, moments through `Time`, an empty value a muted —.
- A `#` column has equal padding on both sides; rows count `index + 1`, never zero-padded.
- A cell never cuts its text (no `truncate`, `line-clamp` or ellipsis): text wraps, badges, `<Money>` and moments stay on one line. A file name uses `MiddleTruncate`.
- Native scrolling only: a table wider than its card scrolls sideways inside it with the browser's scrollbar under the table, and the page never widens. No pinned scrollbar, no pinned copy of the header, no sticky footer row.
- Under 640px a list's rows are `PhoneCards` and the table is `hidden sm:block`.
- Row actions: [lists.md](lists.md#the-table).

## Add and edit forms: dialog, sheet or page

A record's add or edit form has one place:

1. **Page** when the work is long or structured, or a task of its own: several titled sections, a table of lines, a long text to write, more than about 8 boxes. It has its own address, so Back, refresh, a new tab and a shared link work.
2. **Side sheet** (`FormSheet`, not built; 480px) for every other add or edit form: the list or record behind stays in view.
3. **Dialog** is never an add or edit form; it asks one question or takes one decision.

- Adding and editing one kind of record use the same place, the one the longer form needs. Never two places for one form.
- A side sheet keeps itself in the address while open (`useAddressDrawer`), adding no history step.
- The form's options arrive as a deferred or partial prop when it first opens, and the page keeps them.
- In a sheet the fields sit on the sheet, one per row, no `Card`, with Cancel and the navy Add or Save in its footer. On a page they sit in `Card`s.
- A save error keeps the form filled in: the error beside its field, a refusal inside the sheet or dialog, which stays open.

## Create and edit pages

Top to bottom, in the column width above, with no steps, tabs or section index (a long sign-up may show `Steps`):

1. `PageHeader` with the trail.
2. The sections, each a `Card`: first what says who or what the record is, then the rest in the order they are filled.
3. A row under the last card: the navy action (`size="lg"`) at the inline end, the form's refusal at the start. No Cancel: the trail leaves the page.

- The action reads **Add** on create and **Save** on edit, with its noun in English ("Add Product").
- A page of rows of boxes that each change (prices, counts) uses `SaveBar`, pinned while any box is changed.
- A page of several forms that each save (settings) gives each its own box ([below](#settings-pages)), with no Save row under them.

## Settings pages

- A value saved on its own sits in a box: a title, a muted help line, the controls, and a `bg-muted` footer with an optional note at the start and the navy Save at the end.
- Boxes stack `gap-5` apart in a centred `max-w-4xl` column. Parts of one thing share a box; a box with one control uses its title as the label.
- A store's settings carry the screen's `StoreFilter`.
- The help line says what the value is and affects; the note beside Save is one short fact read when saving. Leave either out when it adds nothing; both end with a period, titles, labels and buttons never.

## Account and sign-in pages

- The customer's account is `AccountLayout` (one page) or `AccountTabsLayout` (tabs in the address) inside the shop's frame.
- Sign-in is `SignInLayout` for the panel and `ShopCard` in the shop's frame for customers: one column, a card with title and description over the form. Email links land on `EmailLinkLayout`.

## Verify

```bash
grep -rnE "padStart\(2, '0'\)" resources/js --include='*.tsx'   # check each hit is a clock time, not a row number
grep -rnE '\b(truncate|line-clamp-[0-9])\b' resources/js/pages --include='*.tsx'   # check each hit is outside a table cell
grep -rnE '<(h[1-6]|DialogTitle|SheetTitle)[^>]*className="[^"]*text-label' resources/js --include='*.tsx'   # prints nothing: no title in a label size
```
