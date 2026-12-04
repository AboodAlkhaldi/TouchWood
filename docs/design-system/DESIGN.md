# TouchWood — Style Reference

> A dense, calm work tool for staff, and a shop built from the same parts. One navy action per screen, hairline shadows instead of borders. Arabic first, right to left; English mirrors it.

**Stack:** Inertia 3 + React 19 + shadcn/ui on radix-ui + Tailwind 4. Icons: Tabler (`@tabler/icons-react`) only.
**Values:** `resources/css/themes.css` holds every colour, shadow and backdrop, light and dark; `resources/css/app.css` maps them to Tailwind's names and sets sizes, type, corners, motion and the shop area.
**This file:** token values and the component catalogue. How to use them is in [rules/](rules/README.md), which wins where the two disagree. The order to build in is [SKILL.md](SKILL.md#before-building).

## Tokens — Colors

| Name | Token | Use |
|---|---|---|
| Brand navy | `primary` = `navy-700` | the one navy button per screen, the current sidebar row, the list selection bar |
| Ink on navy | `primary-foreground` (`--navy-ink`) | text on navy: white in light, deep navy in dark |
| Copper | `copper-*` | the logo's second colour; the shop's accent, never a buy action ([storefront.md](rules/storefront.md#colour)) |
| Text | `foreground` = `gray-1000` | body text and titles |
| Muted text | `muted-foreground` = `gray-900` | hints, captions, icons |
| Page | `bg-page` | behind the cards: cool grey in the panel, white (`background-100`) in the shop |
| Card | `bg-card` = `background-100` | cards, sidebar, top bar, the shop's header |
| Muted | `bg-muted` = `background-200` | a settings box's footer |
| Raised | `bg-popover` = `background-raised` | menus, selects, dialogs, sheets, toasts |
| Backdrop | `bg-backdrop` | behind dialogs and sheets: black at 50% |
| Border | `border` / `input` = `gray-alpha-400` | dividers / field edges; in dark `border` is `gray-alpha-300` |
| Hover | `gray-alpha-200` + navy text; `gray-alpha-300` | hover on neutral surfaces; selected, open or pressed ([rules](rules/design.md#focus-and-states)) |
| Danger | `destructive` = `red-700` | the destructive confirm |
| Success, Warning, Info | `success` = `green-700`, `warning` = `orange-700`, `info` = `blue-700` | done; needs attention; explanations |
| Link | `--link` = `blue-800`, hover `blue-900` | text links |
| Focus | `--focus` = `blue-700` (dark `blue-900`) | the focus ring |
| Switch on | `switch-on` | a switch that is on |
| Table head | `table-head` | the grey head of record and report tables |
| Sand | `bg-sand`, `text-sand-ink`, `border-line-warm` | the shop's warm bands |
| Charts | `chart-1` (navy) … `chart-8` | chart series |

**Fixed in both modes:** `logo-navy`, `logo-cream`, `logo-copper-deep`, `logo-copper-light` (the logo, the shop's top bar and footer) and `on-photo-ink` (an icon on a white button over a photo).

**Scales:** `gray`, `gray-alpha`, `navy`, `copper`, `red`, `orange`, `green`, `teal`, `blue`, `purple`, `sky`, `brown`, ten steps each; `yellow-700` and `cyan-700` (and their 100 and 900) for statuses. Each step has one job:

| Step | Job |
|---|---|
| 100 | tinted background: an alert, an error cell, a badge |
| 200 / 300 | hover / pressed on a tint |
| 400 | quiet border |
| 500 / 600 | border on hover / when active or focused |
| 700 | solid fill with white text: the navy button, the destructive confirm, a chart series; never a badge, except the shop's two urgency badges (the percent off, Last pieces; shop-design.md §19) |
| 800 | solid fill on hover |
| 900 | secondary text and icons on a tint; a badge's text |
| 1000 | primary text |

Status colours: [rules/workflows.md](rules/workflows.md#status-colours).

## Tokens — Typography

Fonts: **Noto Sans Arabic** and **Noto Sans English**, served from our domain, and **TouchWood Riyal**, which holds only the riyal sign (U+20C1) and loads only on a page that shows it. `font-sans` lists the riyal face, then Arabic, then English. Faces exist for 500, 600 and 700 only.

| Role | Class | Size / line | Weight |
|---|---|---|---|
| Shop display heading | `text-heading-48`, `-40` | 48 / 72, 40 / 64 | 600 |
| Big number | `text-heading-32` | 32 / 56 | 600 |
| Large heading | `text-heading-24` | 24 / 40 | 600 |
| Heading | `text-heading-20` | 20 / 36 | 600 |
| Section title, page title | `text-heading-16` | 16 / 28 | 600 |
| Small title | `text-heading-14` | 14 / 24 | 600 |
| Content size: label, body, button | `text-label`, `text-copy`, `text-button`, `text-sm` | 13 / 22 in the panel, 15 / 26 in the shop | 500 |
| Fixed label sizes | `text-label-20`, `-18`, `-16`, `-14`, `-13`, `-12`, `-11` | 20 … 11 | 500 |
| Fixed body sizes | `text-copy-24`, `-20`, `-18`, `-16`, `-14`, `-13` | 24 … 13 | 500 |
| Fixed button sizes | `text-button-16`, `-14`, `-12`, `-11` | 16 … 11 | 500 |
| Tables and their caption; captions | `text-label-12` | 12 / 22 | 500 (600 on heads) |
| Badges | `text-label-11` | 11 / 22 | 600 |

The other Tailwind sizes keep line heights near 1.7×.

## Tokens — Spacing & Shapes

| Token | Panel | Shop | Used by |
|---|---|---|---|
| `h-control`, `min-h-control` | 32px (40px on touch) | 44px | buttons, inputs, selects; the floor of menu rows |
| `h-control-sm` | 28px (36px on touch) | 36px | small and icon-small buttons |
| `h-topbar`, `top-topbar` | 56px | — | the panel's top bar and anything sticky under it |
| `h-sidebar-row` / `h-sidebar-subrow` | 36 / 32px | — | sidebar rows |
| `p-card` / `gap-card` | 16px | 16px | card padding and gap |
| `h-5` | 20px | 20px | badges and pills |
| `shop-box` | — | 1400px at most; 40 / 24 / 16px sides | the shop's content box |

| Corner | Panel | Shop |
|---|---|---|
| `rounded-xs` / `-sm` / `-md` | 4 / 6 / 8px | 4 / 6 / 8px |
| `rounded-lg` | 10px | 10px |
| `rounded-xl` | 12px | 12px |
| `rounded-2xl` | 16px | 16px |
| `rounded-3xl` | 20px | 20px |
| `rounded-full` | round | round |

Corners come from `--corner-*` in `app.css`: since 2026-12-02 the panel's are the shop's, on the reference's scale (shop-design.md §16 point 5). Which surface takes which corner and shadow: [rules/design.md](rules/design.md#materials). Motion: [rules/design.md](rules/design.md#motion).

## Components

Props are the ones a page sets most; the file has the rest. A module's own components live in `components/<module>/` and are listed here only when other modules use them.

### shadcn parts (`@/components/ui/<name>`)

| Part | Use it for | Notes |
|---|---|---|
| `button` | every action | `variant`: `default` (navy), `outline`, `ink`, `secondary`, `ghost`, `destructive`, `link`, `dashed`; `size`: `lg`, `default`, `sm`, `xs`, `icon`, `icon-sm`, `icon-xs`, `icon-lg`; an icon takes `data-icon="inline-start"` / `"inline-end"` ([rules](rules/components.md#buttons)) |
| `spinner` | a busy button, a search box, a small count | pages use `ActionButton loading` |
| `badge` | a short soft label | `variant`: `default` (soft navy), `secondary`, `success`, `warning`, `info`, `destructive`, `outline`, `ghost`, `link` |
| `alert` | a message in the page | pages use `Note` |
| `alert-dialog`, `dialog` | a decision on top of the page | `DialogContent size` (`sm`, `md`, `lg`, `xl`), `instant`, `showCloseButton`; pages use `PanelDialog` or `DestructiveActionDialog` |
| `sheet` | content beside or under the page | `SheetContent side`, `size`, `edge` (flush on its edge, sliding in: the shop's drawers); pages use `SizeDrawer` |
| `popover`, `hover-card`, `tooltip` | a floating panel; more on hover; naming an icon button | |
| `dropdown-menu` | actions from a button | a bottom sheet under 640px |
| `command` | a search palette or searchable list | under `SearchCombobox`, `CountryCombobox`, `AdminSearchDialog` |
| `input`, `textarea`, `input-group`, `input-otp`, `label`, `field` | form controls and their frame | pages use the fields in `Fields.tsx` |
| `checkbox`, `radio-group`, `switch`, `toggle`, `toggle-group` | choices | |
| `calendar` | a day or a range | through `DateCalendar` / `DateRangeCalendar` |
| `card` | one section of a page | `CardHeader`, `CardTitle`, `CardDescription`, `CardContent`, `CardFooter` |
| `table` | table parts | [rules](rules/layouts.md#tables) |
| `tabs` | the segmented control | `TabsList`, `TabsTrigger`, `TabsContent` |
| `accordion`, `collapsible` | sections that fold; show more | |
| `breadcrumb` | the trail | through `PageHeader` |
| `pagination` | Previous and Next | through `Pager` |
| `sidebar` | the panel's sidebar | through `AppSidebar` |
| `navigation-menu` | links with panels | the shop's category row |
| `item` | a row with media, title, actions | `ItemMedia`, `ItemContent`, `ItemTitle`, `ItemDescription`, `ItemActions` |
| `empty` | a whole section with nothing to show | `EmptyDescription` |
| `skeleton` | a value still loading | sized to the value |
| `progress` | upload or job progress | `value` (0–100) |
| `avatar` | a person's picture | `AvatarImage`, `AvatarFallback` |
| `separator` | a quiet divider | `orientation` |
| `scroll-area` | a fixed-height box with a thin scrollbar | |
| `carousel` | one item at a time | the shop's banners (Embla) |
| `chart` | line, bar or area charts | `ChartContainer` with `chart-*` |
| `attachment` | a file as a tile | media library, product photos |
| `kbd` | a shortcut | |
| `sonner` | the toaster | mounted by `Toasts` |
| `direction` | Radix's direction | mounted by `Providers` |

### Shared components (`@/components/<Name>`)

| Component | Use it for | Key props |
|---|---|---|
| `ActionButton` | a button that sends a request or may be out of reach | Button's props, `loading`, `disabledReason` |
| `PageHeader` | every panel page's first row | `items: Crumb[]` (the page last, its `h1`), `phoneTrail` (`page` \| `lastTwo`), `badge`, `actions`; `AdminLayout` draws it from `title`, `breadcrumbs`, `action` |
| `TextField`, `TextareaField`, `SelectField` (`Fields.tsx`) | one labelled field: label, control, hint, error | `id`, `label`, `helper`, `error`, `check`, the control's props; `SelectField` wraps `StaticSelect` |
| `StaticSelect` | one of a fixed list, searchable from ten options | `options: StaticOption[]`, `value`, `onValueChange`, `placeholder`, `size`, `name`; `preloadStaticSelect()` |
| `FormError` / `DialogError` | the form's refusal (`errors.form`) on a page / in a dialog | `DialogError open` |
| `PasswordInput` | a password with a show button | `id`, `label`, `helper`, `error`, `check`, `labelEnd` |
| `CodeInput` | an SMS code, one box per digit | `id`, `label`, `length`, `value`, `onChange`, `helper`, `error` |
| `SearchField` | a search box with no visible label | `id`, `label`, `placeholder`, `value`, `onValueChange`, `onClear` |
| `SearchCombobox` | one value from a long list, typed to filter | `id`, `label`, `options`, `value`, `onChange`, `words`, `helper`, `error`, `ltr` |
| `CountryCombobox` | a country, ours first | `id`, `label`, `countries`, `value`, `onChange`, `error`, `words` |
| `DateTimeField` | a day and a 24-hour time in the store's clock | `id`, `label`, `kind`, `value`, `onChange`, `zone`, `after`, `check`, `required`, `refusesPast` |
| `DateRangeField` | a range of days to filter by | `id`, `label`, `from`, `until`, `onChange`, `words`, `timeZone` |
| `VideosField` | YouTube links with a title per language | see the file |
| `RoleChoice`, `RoleStores`, `PermissionPicker` | a role, where it reaches, what it allows | see the files |
| `StoreFilter` | a screen's own store filter (`?store=sa`) | `stores`, `value`, `all`, `drop` |
| `Note` | a message in the page | `variant` (`default`, `secondary`, `success`, `warning`, `error`), `label`, `action`, `size`, `alert` |
| `Toasts` | the toaster and the flash | none |
| `PanelDialog` | a short decision on a panel page | `open`, `onOpenChange`, `title`, `description`, `confirm`, `busy`, `destructive`, `wide`, `cancelLabel`, `returnFocusTo` |
| `DestructiveActionDialog` | a destruction gated by typing a name | `title`, `description`, `verificationPhrase`, `verificationLabel`, `irreversibleDescription`, `confirmLabel`, `loading`, `error`, `onConfirm` |
| `SizeDrawer` | details beside the page, 480px | `open`, `onClose`, `title`, `description`, `loading`, `returnFocusTo`; `useAddressDrawer(key, only)` |
| `SaveBar`, `ChangedMark`, `useLeaveGuard` | unsaved rows: the count, Cancel, Save; the changed mark; asking before a visit | `count`, `message`, `saveLabel`, `saving`, `onSave`, `onCancel` |
| `RowMenu` (`MoreButton`, `Guarded`) | a row's ⋯ menu; an item out of reach with its reason | `MoreButton name busy`; `Guarded label reason onSelect destructive` |
| `PhoneCards` | a list's rows as cards under 640px | `cards: PhoneCard[]`, `test` |
| `LoadMoreButton` | **Show More** under a keyset list | `loading`, `onClick`, `shop` |
| `Pager` | «1–20 of 142» between Previous and Next | `from`, `to`, `total`, `previousHref`, `nextHref` |
| `TabCount` | the count beside a tab's name | `count` |
| `Steps` | a form's steps | `names`, `current`, `label`, `doneLabel`, `upcomingLabel` |
| `Money` | an amount as the server wrote it | `value: MoneyData` |
| `Time` | a moment in the store's clock | `value`, `mode` (`relative` \| `absolute`), `focusable`, `inSentence`; `useMoments()`, `formatDate()`, `formatMoment()` |
| `AddressLines` | an address, one isolated line each | `text` |
| `StoreOffBadge` | the Off mark beside a switched-off store | none |
| `AllowedActions`, `PermissionsByRole` | what a role allows; roles side by side | see the files |
| `Logo` | the TouchWood mark | `tone` (`mark`, `navy`, `auto`), `decorative` |
| `MenuIcon` | the icon of a menu entry | `name` |
| `AppSidebar`, `PanelHomeLink`, `AppUserMenu`, `AdminSearch`, `AdminSearchDialog`, `ViewStoreButton` | the panel's shell ([rules](rules/shell.md)) | none |
| `Preferences` (`ThemeToggle`, `LanguageToggle`, `choosePreference`) | the theme and the language, saved by the server | `to` |
| `Providers`, `SyncDocument` | Radix's direction and tooltips; `<html>`'s `lang`, `dir`, `data-mode` and `data-area` after a visit | none |
| `ShopCard` | the card a shop sign-in form sits in | `title`, `subtitle` |

### Geist pieces shadcn lacks (`@/components/geist-only/<Name>`)

| Component | Use it for | Key props |
|---|---|---|
| `CopyButton` | copying a string, and saying so | `text`, `label` |
| `Description` | label-over-value facts | `items: DescriptionItem[]`, `columns` (1–3) |
| `MiddleTruncate` | a file name cut in the middle | `value` |
| `ProgressStops` | a bar with marked stops | `value`, `max`, `stops`, `label`, `valueText` |
| `ThemeSwitcher`, `ThemeMenuSwitcher` | System, Light, Dark | `value`, `onChange` |

### The shop (`@/components/shop/<Name>`)

| Component | Use it for | Key props |
|---|---|---|
| `ProductCards`, `FlagBadge`, `flagsOf`, `useCardFacts` | the product grid and its flags | `cards`, `facts`, `columns` |
| `ShopPrice`, `CardPrice`, `percentOff` | a price, the old one struck through, the −% | `now`, `before` |
| `ShopPhoto` | a product photo at a named size | `photo`, `size`, `alt`, `eager` |
| `PhotoViewer`, `VideoTile` | the gallery; a video's tile | see the files |
| `CategoryMenu` (`CategoryMenuBar`), `CategoryTree` | the category row; the phone's tree | `menu`, `words`, `wholesale` |
| `SearchBox`, `SearchSuggest` | the header's search and its suggestions | `words` |
| `ShopTrail` | the shop's breadcrumb | `path`, `current` |
| `ContentBlocks`, `RichText`, `PolicySentence` | Content's text blocks | see the files |

### Hooks and helpers

| Helper | Use it for |
|---|---|
| `useTranslator()`, `translate()` (`@/lib/t`) | every word ([rules](rules/translations.md)) |
| `useLink()` (`@/lib/routes`) | every URL ([rules](rules/pages.md)) |
| `useChecks()` (`@/lib/use-checks`) | checks as typed ([rules](rules/forms.md)) |
| `figure()`, `toLatinDigits()` (`@/lib/digits`) | a count in Latin digits; typed Arabic digits to 0–9 |
| `isolate()` (`@/lib/bidi`) | a value kept in its own direction in a sentence |
| `useList()` (`@/lib/list`) | names joined with «، » or ", " |
| `useInLanguage()` (`@/lib/in-language`) | the Arabic or English of a pair |
| `useLoadMore()` (`@/lib/use-load-more`) | Show More that appends, kept on Back |
| `tone()` (`@/lib/tones`) | Badge classes by status colour (`amber` is orange) |

## Not built yet

These are not built yet. A page that needs one asks first ([rules/components.md](rules/components.md#shared-components)) and builds it to the description here. The last column is what does the job today.

| Component | What it does | Today |
|---|---|---|
| `StatusBadge` | a status in its colour, from `{ value, label, color }` | a page's own map to `tone()` |
| `DataTable` | widths by kind, skeleton and empty rows, sortable heads, selection, column groups | `Table` parts, `PhoneCards` |
| `FilterBar`, `FilterChip` | a list's filter card, four per row, Clear and Search | each page's filters |
| `NoFilterResults` | "No results for these filters" with Clear filters | none |
| `ListTabs` | a list's tab row | `Tabs` with `TabCount` |
| `PerPageSelect` | rows per page | none |
| `BulkActionBar` | the sticky selection bar | none |
| `ExportDialog` | export language, direction, format, columns | none |
| `BulkSearchDialog` | searching a list by pasted values | none |
| `SkeletonText` | a skeleton bar in a one-line box | `Skeleton` |
| `RowActions` | a row's icons, then its ⋯ menu | `RowMenu` |
| `PersonCell`, `RecordLink` | a person in a cell; a link only when permitted | none |
| `LinkedText` | a translated sentence with its records as links | none |
| `RecordAlerts`, `AlertWithAction` | a record's notices; an alert with actions | `Note` |
| `RecordTabs`, `RelatedList` | a record's tabs; its latest related records with View all | `Tabs`; none |
| `PageSection` | a card-like accordion section with a count and actions | `Card`, `Accordion` |
| `ReadOnlyField`, `FactsText` | a record's facts; its free text under them | `Description` |
| `FormSheet`, `FormActions` | an add or edit form in a side sheet; its pinned footer | `SizeDrawer` (details only) |
| `ConfirmDialog` | asking before an action | `PanelDialog`, `DestructiveActionDialog` |
| `ReasonDialog` | a required reason before cancel, delete or reject | `ReasonDialog` in `components/sales/admin.tsx` |
| `FormBox`, `FieldsBox`, `SettingsPage` | a box that saves itself; the settings page | each page's cards |
| `FormSection` | a form's section card | `Card` |
| `RemoteSelect`, `RemoteMultiSelect` | a record found by a server search | none |
| `SwitchField`, `SwitchRows`, `RevealedFields` | a yes / no in a form; several in one box; revealed fields | `Switch`; `Toggle` in `components/promotions/fields.tsx` |
| `NumberInput`, `MoneyInput` | a number with its unit; an amount | `TextField` with `inputMode` and a check |
| `PhoneField`, `IdField`, `IbanField` | a phone; an ID; an IBAN | `TextField` with a helper |
| `TranslatableFields` | Arabic and English behind language tabs | `PairFields` in `components/content/parts.tsx` |
| `DatePicker`, `TimePicker`, `MonthPicker`, `MonthRangeBar` | a date; a time; a month; a report's months | `DateTimeField`, `DateRangeField` |
| `RepeatRows` | repeating items with Add | none |
| `FileUpload`, `ImageBox`, `ImageCropDialog` | uploading; one self-saving image; cropping | `ImageBox` in `components/content/image-box.tsx` |
| `AttachmentList`, `AttachmentsCell`, `FileCard`, `RemoveButton` | a record's files | `attachment` |
| `Timeline` | a status history | none |
| `ImageViewer` | an image or a gallery | `PhotoViewer` (shop) |
| `StatTile` | a number with its change | the home's cards |
| `Chart`, `ChartDownloadButton` | charts; saving one as PNG | `components/home/charts.tsx` |
| `Balance` | a balance in its sign's colour | none |
| `ResponsivePopover` | a popover that is a bottom sheet on phones | none |
| `DraftNotice`, `DraftSavedStatus`, `useFormDraft` | a draft kept on the device | none |
| `ScopeChoice` | all, only these, all except | `RoleStores` |
| `Checklist` family | grouped checkboxes | `PermissionPicker` |
| `Kanban` | draggable cards in columns | none |
| `Select`, `Combobox`, `Slider`, `ButtonGroup`, `Drawer`, `ContextMenu`, `Menubar`, `Stepper`, `Resizable`, `AspectRatio`, `TagsInput`, `NumberField`, `InlineEdit` (shadcn) | other base parts | `StaticSelect`, `command`, `Steps`; the rest none |
