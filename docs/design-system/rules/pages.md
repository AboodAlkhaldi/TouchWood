# Pages

**Read when:** writing a controller action that returns an Inertia page, or the page component itself.
**Owns:** `Page::render`, page data, shared props, layouts, links, server rendering, history, error pages, the page budget.
**See also:** [forms.md](forms.md) · [permissions.md](permissions.md) · [translations.md](translations.md) · [docs/modules/frontend.md](../../../../docs/modules/frontend.md) §1.3–§1.6, §1.12, §2, §5

## The controller

```php
// ✅ the page's own data, then the words it reads
return $this->page->render('Access/Admin/Roles/Index', $this->pages->list($roles)->toArray(), self::WORDS);

// ❌ a raw model sent to the browser
return Inertia::render('Access/Admin/Roles/Index', ['roles' => $roles]);
```

- A page's data is a `spatie/laravel-data` class in the module's `Presentation/Http/Resource/`, built from the module's DTOs, never crossing a module boundary. Its TypeScript type is generated into `resources/js/types/generated/`.
- Send only the fields the page reads: every prop ships in the first load's HTML.
- A page field never takes a name every page already carries (`PagePropNamesTest`).
- A section that reads many rows loads after the page with `Inertia::defer()` and shows a `Skeleton` meanwhile.

## Shared props

Every page receives `SharedProps` (`resources/js/types/page.ts`):

| Prop | Content |
|---|---|
| `locale`, `direction` | `ar` or `en`; `rtl` or `ltr` |
| `theme` | `{ campaign, mode, choice, style }`: the mode rendered, the person's choice, a live theme's artwork |
| `translations` | the files the page named, plus `ui`, in the page's language |
| `routes` | Ziggy's routes for this area only |
| `viewer` | who is signed in to the panel, or `null` |
| `menu` | the panel's menu, only what the person may use ([shell.md](shell.md)) |
| `shop`, `shopper`, `staffView`, `accountMenu`, `shopperLines`, `frame` | the shop's store, customer, staff view, and what modules put in its frame |
| `panelFrame`, `viewStores`, `banners`, `panelTimezone`, `storeTimezone` | the panel's frame: the bell, View Store's stores, banners, the zones moments use |
| `sidebarOpen` | this browser's sidebar choice |
| `flash` | `{ status, warning }`, shown as toasts |
| `errors` | validation errors, and `form` for a business error |

A shared prop is added only when nearly every page of its area needs it, wrapped in a closure.

## Layouts

- A page wraps itself in its area's layout: `AdminLayout` (panel), `StorefrontLayout` (shop), `AccountLayout` / `AccountTabsLayout` (the customer's account, in the shop's frame), `SignInLayout` (panel sign-in), `EmailLinkLayout` (a page an email link opens). Error pages use their area's layout.
- Titles come from the layout's `title`; words from `t()` ([translations.md](translations.md)).
- `<html>` gets `lang`, `dir`, `data-mode` and `data-area` from the root view ([design.md](design.md#theme)). Changing the language or theme posts the choice (`Preferences`) and the server answers with the page in it.

## Links

- Every URL comes from `useLink()` (`@/lib/routes`, Ziggy): `link('access.staff.show', { staff: id })`, never a path by hand. A name the page was not sent throws.
- `<Link>` for another Inertia page; a plain `<a>` with `href` from `link()` for a file, a download, an export or an outside address. A file opens in a new tab.
- Routes are split by area: a shopper's page never carries the panel's addresses. Every route has a name in one group (`RouteGroupsTest`). Hiding a route is not protection: every route checks permission itself.
- A shop link carries the store and language (`/sa/ar/...`).
- A link to another record is a link when the person may open it, plain text otherwise.

## Server rendering

- Every page renders on the server: nothing reads `window` or `document` while rendering. If SSR is down, the page renders in the browser and the failure is logged.
- Anything heavy (a calendar, a chart, an editor, a rarely used dialog) loads when first opened, in its own chunk.

## History

- A page for someone signed in is kept in history encrypted; a page for nobody throws the key away (`KeepNoCopy`).
- A keyset list keeps its rows and place on Back (`useLoadMore`).

## Errors

- A page request failing with 403, 404, 409, 413, 415 or 422 renders `Admin/Error` in the panel's frame or `Storefront/Error` in the shop's: the title, one sentence, one button back (**Back to Home**, **Back to the Store**). Never a developer's message.
- A refused shop page (403) reads as a missing one (404).

## The page budget

- JavaScript: 200 KB gzipped shared, 60 KB per page (`JavaScriptBudgetTest`, which lists named exceptions).
- Queries: 8 for a shop page, 15 for a panel page's own reads, each page's count recorded in its test.

## Verify

```bash
grep -rnE "href=\{?[\`'\"]/(admin|sa|ae|eg)/" resources/js --include='*.tsx'   # prints nothing: addresses come from link()
./vendor/bin/pest tests/Architecture/RouteGroupsTest.php tests/Architecture/PagePropNamesTest.php tests/Architecture/GeneratedTypesTest.php
npm run build && ./vendor/bin/pest tests/Architecture/JavaScriptBudgetTest.php
```
