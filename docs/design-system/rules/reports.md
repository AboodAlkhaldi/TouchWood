# Reports and the Home

**Read when:** building a report, a statistics page or a card on the panel's home.
**Owns:** the report page, charts, number tiles, drilling into a number, the home.
**See also:** [lists.md](lists.md) · [design.md](design.md#money-numbers-and-dates) · [workflows.md](workflows.md#status-colours) · [docs/modules/frontend.md](../../../../docs/modules/frontend.md) §2.2

## The report page

- Top to bottom: `PageHeader` with Export → the filters card (`DateRangeField`, `StoreFilter`; [lists.md](lists.md#filters)) → the summary tiles → the table with its totals ([lists.md](lists.md#totals-and-paging)), its head in `table-head` grey.

## Charts and tiles

- Charts are shadcn's `ChartContainer` on Recharts, coloured `chart-1` … `chart-8`; no other chart library. The home's charts (`components/home/charts.tsx`) load only on the home.
- A number is a tile (`StatTile`, not built): the label above, the number under it, in a grid of two to five per row as the page widens; the number shrinks before it wraps; never full width.
- A tile that filters the list below is a button; one that counts a list links to it. Hover draws a 1px `gray-alpha-500` ring, a selected tile a 2px navy ring; the background never changes.
- A change from the previous period is a chip: ▲ green, ▼ red, grey when flat, the period named on hover. A status tile uses its status colour. A loading number is a skeleton of the same height.
- Figures go through `figure()`; amounts are `<Money>`.

## Drilling into a number

- A count or amount links to the list of the rows it counts, with the same filters. A popover only for a breakdown of about six rows or fewer.

## The home

- Home is the menu's first item. Under the page header: what waits for this person, then one card per thing a module reports, each shown only to someone holding its permission.
- The store switcher sits in the header's action slot and changes only the home's figures: **All Stores** where the person's reach allows, then each of their stores, in the address (`/admin?store=sa`). One store and no All Stores means no switcher.
- Each card has its own period control; there is no page-wide period.
