# Record Pages

**Read when:** building a record's own page (a staff member, a company, an order, a product) or a record split into tabs.
**Owns:** the record page recipe: header actions, facts, notices, sections, related records, record tabs, going back.
**See also:** [layouts.md](layouts.md#page-header) · [workflows.md](workflows.md) · [lists.md](lists.md)

Top to bottom: `PageHeader` (trail, status badge, actions) → notices → the facts `Card` → sections → history.

## Header and actions

- Every action is in the page header (`AdminLayout action`); never an action bar at the bottom.
- One main button, the rest in one ⋯ menu (`DropdownMenu`), destructive last. Without a main action the operations sit in one outline **Actions** button. A header menu is as wide as its button, or its longest item.
- The menu groups its items with separators: Edit · Status · Money · Documents · Danger. Destructive items use `variant="destructive"` and a confirm.
- An action that finishes the record (Publish a draft) is never in the menu: it stands alone as the navy button at the header's inline end.
- Several options of one kind open as one sub-menu named for the kind (`DropdownMenuSub`).
- An action's layer follows [components.md](components.md#dialogs-and-confirms). A dialog or sheet ships with the page and reads page data or JSON; its body is never HTML from the server.
- After an action saves, the page reloads the props it changed (`only: [...]`).

## Facts

- Label-over-value pairs, four per row, in a `Card` (`Description` today; `ReadOnlyField` not built), with the edit form's labels. Links keep `link`, statuses their badge, moments `Time`, amounts `Money`. Long values wrap.
- The description and notes close the same card under a divider, never in an accordion.

## Notices on a record

- `Note`s directly under the header, most severe first, all shown, none folded behind "more" ([variants](components.md#messages-colour-by-meaning)).

## Sections

- Tables and history follow as card-like accordion sections with a title, a count and actions beside the arrow (`PageSection`, not built; `Card` today). Open when it has data, closed and saying so inside when empty.
- Every record shows the same sections; one that does not apply to the record's kind is hidden.
- Related records are the latest few in a short table with **View all (n)** opening the filtered list (`RelatedList`, not built); never loaded whole.
- An order or a document ends its lines with subtotal, discount, tax, total, paid and due, amounts in one column aligned on their last digit.

## Records split into tabs

- The tab lives in the address: a route per tab (a product's Variants, Photos, Related) or a value (the customer's account), so a refresh keeps it and each tab can carry its own permission. The tabs sit under the header as the segmented tab row (`RecordTabs`, not built). A tab of fewer than about four fields merges into its neighbour.
- A tab is a noun ("Account Closure", not "Close Account").
- A record's page and its edit page are separate pages.
- An edit page whose tabs hold several forms is one page with `?tab=`; each form is a box with its own Save, and leaving a tab with unsaved edits asks first.

## Moving between records

- The trail is the way back; a panel page has no Back button. The shop's phone pages keep their compact top bar's back ([storefront.md](storefront.md)).

## Verify

```bash
grep -rn "dangerouslySetInnerHTML" resources/js/pages --include='*.tsx'   # check each hit is Content's rich text, never a dialog's body
```
