# Sidebar, Top Bar and Person Menu

**Read when:** adding, moving or gating a panel menu entry, a count, anything in the top bar, or the person menu.
**Owns:** where the panel's menu comes from, menu counts, and how the panel's shell looks.
**See also:** [permissions.md](permissions.md) · [pages.md](pages.md) · [storefront.md](storefront.md) (the shop's frame) · [docs/modules/frontend.md](../../../../docs/modules/frontend.md) §2.2

The shell is `AdminLayout` with `AppSidebar`, `PanelHomeLink`, `AdminSearch`, `ViewStoreButton`, the bell and `AppUserMenu`.

## Entries

- The menu is data: each module registers its entries in Platform's menu registry, and every panel page receives the person's own `menu`, holding only what they may use.
- An entry has a `label`, an `href`, an `icon` name (drawn by `MenuIcon`) and an optional `count`. An entry with no permission yet is "coming soon", shown to Super Admins only.
- A module adds or moves an entry in its own registration, never in React. PHP names the icon from `MenuIcon`'s list; an area is named by its key.
- Home is the first item.
- A business area is one row with its icon and a chevron, its screens under it. One area open at a time: the area holding the page opens by itself; opening another closes it.
- An area with one screen for this person is that screen's link, with no chevron. A group with nothing the person may use is not shown.

## The current entry and counts

- The current entry is the one whose `href` holds the path most closely (`entryHere`, `@/lib/menu-here`).
- A count is how many wait behind an entry, written with `figure()` and said to a screen reader in words. An area around waiting entries carries their sum.

## Look

- **Sidebar header:** `PanelHomeLink`, a link to Home showing the logo and "TouchWood" only.
- **Rows:** `bg-sidebar`; rows `h-sidebar-row` in `text-label` (sub-rows `h-sidebar-subrow`), hover `gray-alpha-200` with navy text, no transition.
- **The current page** is navy semibold (`text-primary`) on a soft navy fill (`bg-navy-700/12`) with a 2px navy bar on its start edge (owner 2026-12-03, shop-design.md §18). **The area holding it** is semibold `gray-1000`, with no fill and no navy.
- **Collapsing:** the sidebar collapses to hidden (`collapsible="offcanvas"`), never to a rail of icons. Below 1024px it is an overlay sheet from the inline start that closes on navigation; the page column keeps `min-w-0` so wide tables scroll in their own box.
- The list scrolls with a thin scrollbar in the theme's colours. The rail sits on the sidebar's edge in both directions (`ShadcnEditsTest`).
- **Top bar:** `h-topbar`, `bg-background`, the sidebar toggle at the inline start. At the end, groups split by 20px vertical `Separator`s with 12px each side: the tools (search, View Store), the bell, the person menu. Icon buttons are 36px with 20px icons; an empty group is left out with its divider.
- **Person menu** (`AppUserMenu`): a pill with the avatar, a down chevron and a hover fill. It holds the account, the language (named in that language, one press), the theme (`ThemeMenuSwitcher`: System, Light, Dark) and Sign Out.
- **Search** (Ctrl K, ⌘K on a Mac) opens a dialog over the pages the person may open, from the menu on the page; it loads on first use.
- **View Store** opens a store's shop as this staff member; with several stores, a short menu of them, an off one marked Off.
- Printing leaves the sidebar and top bar off the paper (`app.css`).

## Verify

```bash
./vendor/bin/pest tests/Architecture/ShadcnEditsTest.php
grep -rn 'collapsible="icon"' resources/js --include='*.tsx'   # prints nothing: the sidebar collapses to hidden
```
