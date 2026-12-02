# Components

**Read when:** picking the component for a button, dialog, badge, tab, message, toast, empty state or loading state.
**Owns:** using what exists, the shared components list, buttons, dialogs, badges, tabs, accordions, messages, toasts, empty and loading states.
**See also:** [inputs.md](inputs.md) (form controls) · [design.md](design.md) · [layouts.md](layouts.md) · [../DESIGN.md](../DESIGN.md#components)

## Use what exists

- Look in `components/ui/` and [DESIGN.md](../DESIGN.md#components) before writing markup.
- A page or a module's component never renders a raw `<button>`, `<input>`, `<select>`, `<textarea>` or `<table>` (a hidden `type="file"` or `type="hidden"` input aside), nor a hand-made dialog or badge. It uses `Button`, the fields in [inputs.md](inputs.md), `StaticSelect`, the `Table` parts and the dialogs below. `UiConventionsTest` holds it.
- A missing control becomes a shared component in `components/` (or a shadcn part from its CLI), never a one-off in a page, after the person approves it ([SKILL.md](../SKILL.md#before-building)).
- shadcn's code stays as its CLI writes it, plus this system's look and the edits `ShadcnEditsTest` checks.

## Shared components

A job on this list has one shared component; a page never builds its own copy. One marked *not built* is in [Not built yet](../DESIGN.md#not-built-yet): the first page that needs it asks the person, and it is built before that page uses it.

| Component | Job |
|---|---|
| `ActionButton` | a button that sends a request or may be out of reach |
| `PageHeader` | every panel page's first row ([layouts.md](layouts.md#page-header)) |
| `TextField`, `TextareaField`, `SelectField`, `StaticSelect`, `PasswordInput`, `CodeInput`, `SearchField`, `SearchCombobox`, `CountryCombobox`, `DateTimeField`, `DateRangeField` | the inputs ([inputs.md](inputs.md)) |
| `Note` | a message in the page ([below](#messages-colour-by-meaning)) |
| `PanelDialog`, `DestructiveActionDialog` | a decision; a destruction gated by typing the name |
| `SizeDrawer` | a record's details beside the page |
| `SaveBar`, `useLeaveGuard` | unsaved rows; asking before a visit drops them ([forms.md](forms.md#leaving-a-form)) |
| `RowMenu` | a row's ⋯ menu ([lists.md](lists.md#the-table)) |
| `PhoneCards` | a list's rows under 640px |
| `LoadMoreButton`, `Pager` | a list's paging ([lists.md](lists.md#totals-and-paging)) |
| `TabCount` | the only count inside a tab |
| `Money`, `Time` | amounts and moments ([design.md](design.md#money-numbers-and-dates)) |
| `StoreFilter` | a screen's own store filter |
| `StatusBadge` (*not built*) | a status in its colour ([workflows.md](workflows.md#status-colours)) |
| `DataTable`, `FilterBar`, `NoFilterResults` (*not built*) | a list's table, filters and empty result ([lists.md](lists.md)) |
| `ConfirmDialog`, `ReasonDialog` (*not built*) | asking before an action; a required reason ([workflows.md](workflows.md#reasons)) |
| `FormSheet`, `FormActions` (*not built*) | an add or edit form in a side sheet ([layouts.md](layouts.md#add-and-edit-forms-dialog-sheet-or-page)) |
| `PageSection`, `RecordTabs`, `RelatedList` (*not built*) | a record page's sections and tabs ([records.md](records.md)) |
| `StatTile` (*not built*) | a report or dashboard number ([reports.md](reports.md)) |

## Buttons

- One navy (`default`) button per screen, for the action that commits it (usually Save). A page of boxes that each save themselves gives each box its own navy Save.
- Working actions (add a row, import, duplicate) are `outline`, however often they are used.
- A filter's Search is `ink`, text only.
- A delete in a toolbar is `outline` with `text-red-900`; solid `destructive` is only the confirm step.
- Sizes: `lg` in the page header, `sm` in toolbars by a table, `icon-sm` for row actions.
- Text buttons keep `min-w-28` at `default` and `lg` sizes. `sm`, `xs`, `link`, `dashed` and icon-only buttons have no minimum width.
- An icon inside a text button carries `data-icon="inline-start"` or `"inline-end"`, which sets that side's padding.
- A button that sends a request is `ActionButton loading` while it runs: it stays focusable, shows the spinner before its own label and ignores presses. The form's other buttons are disabled meanwhile, without a spinner. The label never changes ("Please wait").
- An action that cannot be done now is shown out of reach with its reason: `ActionButton disabledReason` (its tooltip), or `Guarded` in a menu.
- A `DropdownMenuContent` fits its longest item between 160 and 320px; a page sets no menu width. Only a panel (the person menu, the bell) has a fixed width.

## Dialogs and confirms

- **Pick the layer by the task.** A record's add or edit form goes where [layouts.md](layouts.md#add-and-edit-forms-dialog-sheet-or-page) says. A record's details, or a list to read or pick from, is a side sheet. A question about a record (a confirm, a reason, a status change, options) is a centred dialog. One thing seen large (a photo) is an `lg` or `xl` dialog. A confirm is never a sheet.
- **Closing follows the content.** A layer that only shows something also closes on a backdrop click. A layer holding input closes only through its buttons or Escape, at once, without asking. `DestructiveActionDialog dirty` keeps a typed reason.
- **Look:** `bg-backdrop` (no blur), `rounded-2xl`, `shadow-modal`.
- **Sizes:** `size="sm"` 384px, `md` 512px (default), `lg` 704px, `xl` 960px, 20px padding; never a page's own `max-w-*`. At most the window height less 32px, scrolling inside with its title and buttons. A side sheet is 480px (`SizeDrawer`), full width under 640px.
- The panel's dialogs have no close button (`showCloseButton={false}`). Focus returns to the opener, or to `returnFocusTo`.
- The footer is an `outline` Cancel, then the action at the inline end, repeating the title's verb ("Delete Role" → **Delete Role**), never «نعم» or "OK".
- A dialog never opens on another; a second step replaces its body, with a way back. A side sheet never opens another sheet or a dialog with a form; a picker or confirm inside it is fine.
- Ask with `PanelDialog`: red (`destructive`) only when the action deletes or cannot be undone. A refusal is said inside the dialog, which stays open. Destroying something with a name is `DestructiveActionDialog`: the confirm wakes once the name is typed.
- Floating layers keep 8px from the window edge (`collisionPadding`, the default).
- A menu, popover or select trigger is never wrapped in a `Tooltip` (they share one anchor and the menu opens off screen); it is named with `aria-label` (`MoreButton name`).

## Badges, tabs and accordions

- A badge is soft: its colour's 100 tint with its 900 text, `text-label-11` semibold, `h-5`, `rounded-full`, through `Badge`'s variants or `tone()`. Never a solid 700 fill with white text, never a hand-made span.
- A column of status badges shares one width (`min-w-24`).
- A plain label beside a value (a prefix, a kind) is `Badge variant="outline"`: `gray-alpha-100` fill, `gray-900` text, `rounded-md`, no border.
- A badge says its meaning in words; colour never carries it alone.
- Tabs are the segmented control (a grey track one control tall, the active tab a raised white segment) everywhere; no underline tabs.
- A count inside a tab is `TabCount` only.
- An accordion opens from its arrow at the end of the header row; section actions sit beside the arrow.

## Messages: colour by meaning

| Meaning | `Note` variant | Example |
|---|---|---|
| State of the page, or information | `default` / `secondary` | read-only, filters applied |
| Needs attention, does not block | `warning` | a store switched off |
| Blocks saving or acting | `error` | a payment provider not set up |
| Done, worth saying in place | `success` | a connection checked |
| A result the person cannot see in place | toast | «تم حفظ الإعدادات» |

### Actions inside a note

- A record the text names is a link in the sentence, with no separate "open" button.
- At most one action (`action`): `Button variant="outline" size="sm"` at the end side; never navy, red or `xs`.
- No close (×): the note stays until its cause is gone. A control that picks a value sits under the note.

### Toasts

- A toast reports a result the person cannot see where they are looking: a save that leaves the page, an action from a dialog or menu whose effect is elsewhere, a bulk action, a copy, an export.
- The controller flashes it: `status` for a success, `warning` for what a success left to do. `errors.form` is shown as [forms.md](forms.md#server-feedback) says. A page raises one itself with Sonner's `toast` only for a result that needs no visit (a copy, a heart that failed to save).
- No toast for a result visible in place, a decision (a dialog or a `Note`), or loading.
- One line, no description ([wording](translations.md#writing-rules)). Tinted by kind like `Note` (100 fill, 900 text), `rounded-lg`, `shadow-menu`, at the top centre under the top bar, never over the `SaveBar` or the sidebar, with a × that closes it.

## Empty and loading states

- A table with no rows keeps its header and shows one muted row across every column: "No … yet", or "No results for these filters" with **Clear filters** under it when filters are on.
- A section or list with nothing to show is `Empty`, centred muted text. In the panel it is a card; on the shop, empty and error pages show `Empty` without the card frame.
- Loading shows `Skeleton`s in the exact box of each value still loading, so nothing moves when the data lands. Titles, labels, headers, tab names, units and buttons stay drawn.
- A bar for a line of text sits in a box one line tall (`flex h-lh items-center`).
- A shared component that loads takes a loading prop and draws its own skeleton (`SizeDrawer loading`).
- A deferred prop (`Inertia::defer`) shows its skeleton until it lands; a reload asks only for the props it changes (`only: [...]`).
- A click answers at once: the control shows its new state before the request goes and undoes itself if it fails (the heart).
- `Spinner` only inside a button, a search box or a small count. No overlay ever covers the page while loading or saving.

## Verify

```bash
./vendor/bin/pest tests/Architecture/UiConventionsTest.php tests/Architecture/ShadcnEditsTest.php tests/Architecture/NoHandBuiltGeistTest.php
grep -rnE "(^|[^.[:alnum:]_])alert\(|window\.(alert|confirm|prompt)\(" resources/js --include='*.tsx' --include='*.ts'   # prints nothing
grep -rn -A2 "<TooltipTrigger" resources/js --include='*.tsx' | grep -E "(DropdownMenu|Popover|HoverCard)Trigger"   # prints nothing
grep -rn 'variant="line"' resources/js --include='*.tsx' | grep -v components/ui   # prints nothing: tabs are the segmented control
```
