# List Pages

**Read when:** building a list page: its filters, tabs, table, row actions, selection, totals or paging.
**Owns:** the list page recipe: filters, tabs, sorting, row actions, phone rows, selection, totals, paging.
**See also:** [layouts.md](layouts.md#tables) (table look) · [workflows.md](workflows.md) · [components.md](components.md#shared-components) · [docs/modules/frontend.md](../../../../docs/modules/frontend.md) §5 (keyset paging)

## The page

- Top to bottom: `PageHeader` with its actions (Add navy, Export outline) → tabs, when the module has them → the filters `Card` → the table `Card` → `LoadMoreButton` or `Pager` → the totals card.
- Rows may arrive deferred (`Inertia::defer`), so the page shows at once with skeleton rows.
- A row that opens its record (staff, customers, companies, roles) has its title as one real link stretched over the row; the ⋯ menu stays reachable above it.

## Filters

- Every filter is visible, in one field grid of four per row (two on tablets, one on phones), with **Clear filters** (`outline`) and **Search** (`ink`) at the inline end of a `border-t` footer. Until `FilterBar` is built, a page builds it from `Card` and the shared fields.
- A record is found by its own filter (number, phone, name); a free-text search is `SearchField` with a scoped placeholder ("Search staff").
- A range of days is `DateRangeField`, writing `from` and `until`.
- Every filter lives in the address (`?store=sa&status=…`). A store filter with one store to offer is not drawn ([permissions.md](permissions.md#what-the-page-does)).

## Tabs

- A module worked as a queue (orders, approvals, requests) gets tabs above the filters; any other list filters with a field.
- At most six tabs: All first, then the queues in the order they are worked.
- A tab is a preset of the same filter: it sets the address, and the filter shows the same value.
- Each trigger is a `<Link>` keeping the page's state. Counts are `TabCount`, from the same base filters on every tab, so they never change with the tab picked.
- A page never stacks two tab rows.

## The table

- Date, amount and code columns sort from their header (an arrow shows the order); the server sorts by `sort` and `dir` in the address; newest first by default. Drag to reorder only where the order is data.
- Row actions are the last column, the same buttons in the same places on every row:
  - **Icons** (ghost `icon-sm` in `Tooltip`s, each shown only when the page data allows it), in order: View, Edit, the action run most from the list, Delete last (trash in `text-destructive`, asking with `PanelDialog`). An icon that does not apply stays in place, disabled, its tooltip saying why.
  - **The ⋯ menu** (`RowMenu`: `MoreButton` named for its row, `Guarded` items) holds only the other actions; a row with none has no ⋯. An item that does not apply stays, out of reach, with its reason under it; one the person may not use is left out. Destructive items last.
- A person or company in a cell links to their page when the person may open it, plain text otherwise.
- A status badge in a row may open the record's named status actions ([workflows.md](workflows.md#changing-a-status)).
- An empty table: [components.md](components.md#empty-and-loading-states).

## Phone rows

- Under 640px each row is one `PhoneCards` card: title, badge, two or three key fields, its ⋯ menu. The page passes each row to both shapes. A card that opens its record has its title as the one control, stretched over the card.

## Selection and bulk actions

- A list with bulk actions has a checkbox column; the selection resets when the filters change.
- A sticky bar at the window's bottom shows "N selected", Clear and the bulk actions, on `navy-100` with a `navy-700` border (`BulkActionBar`, not built).
- Bulk buttons: [workflows.md](workflows.md#bulk-status-actions).

## Totals and paging

- A list with money shows a totals card under the paging, at the inline end: one row per total (label, `<Money>`), headed with the count it covers. Totals cover every row the filters match, not just the rows shown.
- **Keyset lists** (the default): **Show More** (`LoadMoreButton`, full width) appends the next page. Back brings every row shown and the place on the page back, with no request (`useLoadMore`); a refresh starts at the first page.
- **Counted lists** use `Pager`: «1–20 of 142» between Previous and Next, a missing end left out rather than greyed; its links are Inertia visits.
- Export opens from the page header and keeps one verb from button to confirm; on an empty list it stays, disabled, saying there is nothing to export (`ExportDialog`, not built).

## Verify

```bash
grep -rLn 'PhoneCards' $(grep -rl '<Table\b' resources/js/pages --include='*.tsx')   # list pages without phone rows; check each is not a list
```
