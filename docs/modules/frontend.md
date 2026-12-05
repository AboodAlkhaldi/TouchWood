# Frontend foundation — Stage Specification

> **Read this first.** The body of this file was written with the owner on 2026-09-19, while Access
> was still being built. On **2026-09-22**, with Access finished and merged, it was checked against
> the merged code and the owner settled everything that had changed underneath it (§0). Sections the
> owner approved on 2026-09-19 and that nothing has invalidated stand as they are; they are not
> re-opened here.
>
> Facts recorded on 2026-09-19 that still carry a date — package versions, font coverage — were true
> then and are **verified again when the build starts**. Where this file and a module's own approved
> spec disagree, the module's spec wins.

**Status:** APPROVED for building, in the steps of §0.2. Written section by section with the owner
on 2026-09-19; revised with the owner on 2026-09-22 against the merged code.
**Stage:** 2b (handoff §17), after Access, before B2B. **Depends on:** Platform, Access.
**Source:** `docs/HANDOFF.md` §3, §4.1, §5.2, §14, §17; `docs/STRUCTURE.md`; `docs/modules/platform.md`
§3, §5.1, §9.3; `docs/modules/access.md` (header, §3); the owner's answers of 2026-09-19 (§8).

This stage is not one of the 15 modules, so it does not use the nine-section module template
(handoff §18). Its outline was agreed with the owner on 2026-09-19:

1. Foundation · 2. Layouts · 3. Screens · 4. New backend endpoints · 5. Performance budgets ·
6. Accessibility and RTL · 7. Test scenarios · 8. Questions

**What it delivers** (handoff §17, access.md header, platform.md §3 and §9.3): Inertia + React +
shadcn with SSR; the storefront's sign-in, registration and verification pages; the admin sign-in
with its SMS code; staff and role management, with their endpoints; Platform's admin screens
(stores, currencies, settings, media library, audit log); error pages for 409, 413, 415 and 422;
and the check that the Riyal and Dirham signs render in the chosen font.

Items marked **[DECIDED date]** are the owner's answers in the planning conversation of that date —
not final acceptance (see the notice above); each is confirmed again before it is built.

**Changes to a section after its approval** — each shown to the owner:

| Section | Change | Why |
|---|---|---|
| §1.7, §1.8 | Fonts, colours, digits and the first currency-sign check filled in from the design | The design arrived after §1 was approved; the digits rule is the owner's answer |
| §2.2 | The EN/AR toggle changes only the display; remembered per browser | Access amendment 16; the question asked before §2's approval had it wrong. Owner's answer, 2026-09-19 |
| §0 | Everything Access changed between 2026-09-19 and its merge, and the step list | Owner, 2026-09-22 |
| §1.8, §2.3, §8.3 | The design of record is the handoff of 2026-09-22, which includes a storefront | Owner, 2026-09-22 |
| §1.8 | A theme is data: campaign themes must be possible without touching a component | Owner, 2026-09-22 |
| §1.8, §3.6 F1 | **Geist is the design system**: its components, behaviour and all its rules (writing rules included), in TouchWood's look — today's colours a bit sharper, IBM Plex fonts, 10 px corners. Built before any new screen; every built screen moves to it. The store chooser and switchers list **on** stores only (platform.md §1.6) | Owner, 2026-10-01/02 (the new direction) |
| §1.10 (new) | **The Geist foundation**: colours set B (owner's pick); Geist's type scale, materials, sizes, components and writing rules; Light and Dark only — the provisional picks marked there | Owner's overnight run, 2026-10-02 |
| §1.10 | **Store time**: every moment in the zone of the store being worked in (owner's answer, 2026-10-02); Geist's `Time` (provisional) | Owner, 2026-10-02 (the "store time on panel screens" job) |
| §1.10, §1.11 (new) | **shadcn's real code, Geist's look and rules on top.** Components come from shadcn's CLI and stay unchanged, apart from the edits §1.11 lists; the hand-built `components/geist/` goes; where Geist's rule and shadcn's code disagree, Geist's rule wins; nothing is built that either system has, and anything neither has is put to the owner first | Owner, 2026-10-02, after seeing the Geist screens: "dont ever create something if they had it" |
| §1.10, §2.3, §3.4, §3.5 | The owner's answer for each piece neither system has (§1.11 table); the theme switch with System, once per area; SMS codes in shadcn's InputOTP | Owner, 2026-10-02, one by one with pictures |
| §1.10, §1.11 | §1.10's provisional picks settled (type, surfaces, store time stand); the overnight review's Geist rules applied in the rebuild; every module's error messages rewritten in Geist's form | Owner, 2026-10-03 |
| §1.11, §2.2 | **The owner's fix list after testing the rebuild**: the sidebar as `sidebar-07`'s main navigation (areas that fold, several open, a single screen as its link), thin themed scrollbars that keep the page's room, whole rows, the type lists' "#", the language switch laying the whole page out at once, sizes and counts in the page's digits; the builder's sidebar picks marked [ACCEPTED 2026-12-05] | Owner, 2026-10-04 |
| §1.10 | **Arabic is formal (فصحى) everywhere**, never colloquial: the company page's two colloquial lines, from the design, rewritten | Owner, 2026-10-05 |
| §3.3 C3, C6, C9, §3.4 D2, D5 | **Where It Reaches bounds every action** (Access amendment 59): C6 and the invitation's step 3 laid out as the role, its actions, the reach, then each action's stores (All Selected Stores or Custom, only for two or more stores); the Refresh buttons removed | Owner, 2026-10-04 (fix list points 9 and 10) |
| §3.3 C3, §3.4 D2, §3.3 C2 | **The invitation's steps** drawn as the company page's tracking steps — a circle each, done, current or still to come, with its name — in place of the progress bar; **a role's allowed actions** grouped under a header that reads as one (a sunken band, the area's name in the heading's weight, how many it holds), each action marked with a check | Owner, 2026-10-06 |
| §3.5 E3 | **The currencies screen names the stores using each currency** and deletes one no store uses (platform.md §9.7); its numbers in the page's digits | Owner, 2026-10-04 (fix list point 11, D15) |
| §3.5 E3 | **The currencies' buttons**: each form ends with Cancel and its main button side by side; the button that opened it steps out while it is open; Delete Currency, for one no store uses, sits apart on the edit form footer's start side | Owner, 2026-10-06 |
| §3.5 E1 | **Add Store** on the stores screen, for a Super Admin (platform.md §9.7 #3, #4): everything a store is, at once — code, both names, the country from the shared country picker (filling its time zone when it has only one), tax, time zone, position — and its currency **picked, never typed**, from the currencies no store uses, or **made in the same form** ("New Currency…", and the only way when none is free); the store is added switched off. Replaces "no store is made here" | Owner, 2026-10-06 |
| §2.2, §2.3 | **The staff view** (the fix list, point 13; D13 (b), D14): View Store in the panel's header; in the shop, the staff-view line with Back to Admin Panel, and a person menu with Admin Panel and Leave Staff View; the builder's picks marked [ACCEPTED 2026-12-05] | Owner, 2026-10-05 (access.md amendment 60) |
| §1.8, §6 | **Latin digits everywhere**: every figure, count, date and code on Arabic pages too; typed Arabic-Indic digits accepted and saved as 0–9 in number inputs, address fields, phones and a company's CR and tax numbers, and searched in Latin however typed. Replaces 2026-09-19's Arabic-Indic digits | Owner, 2026-10-06 |
| §1.10, §2.2, §3.3, §3.4, §3.5, §6 | **No store "worked in"**: the sidebar's header is one link to Home; Home's store switcher (All Stores and each store; a Super Admin's off stores marked Off) changes Home's figures only; every store screen has its own store filter (Settings, Company and Document Types, Address Formats, Companies); times in the screen's store, else KSA; View Store opens a menu of the person's stores; Select All per area where actions are ticked. Replaces the store picker of 2026-09-19 | Owner, 2026-10-06 |
| §1.8 | **IBM Plex Sans Arabic draws Arabic letters**: its Arabic subset is loaded too — only the Latin one was, so every Arabic letter had come from the system's fallback face | Owner, 2026-10-06 |
| §1.11 | **The logo's image files**: a simpler tab icon that reads at 32 px; the navy square for phones' home screens (iPhone and Android); the cream tile at the top of the emails | Owner, 2026-10-07 |
| §2.2, §2.3 | **Catalog's screens** (catalog.md §4.4, §4.5, amendment 13): the panel's header search now finds the pages the person may open (flags-2026-11.md S7, owner 2026-11-18), products and orders a later step with Sales; the shop's header gains Catalog's category menu and search box on every shop page, through a small Platform list of the shop frame's parts; shop addresses `/{store}/{locale}/products|categories|brands/{slug}` and `/search` | Owner, 2026-10-07 |
| §1.7, §2.1, §7 | **Every box checks itself as it is typed**, in every form of every module: a number box refuses letters at once, ranges and lengths said under the box while typing, Save out of reach while a box is wrong — the server still checking everything (catalog.md amendment 16(f)); B2B's company page, whose boxes were checked once left (b2b.md amendment 22(a)), too | Owner, 2026-10-09: "we dont wanna wait until request returns red to a numeric value that was entered character, it must be from the moment typed" |
| §1.7, §2.1, §7 | **A form says what is wrong when Save is pressed, not while typing** (replaces the row above): typing in a box or leaving it says nothing and Save is never out of reach; pressing Save sends nothing while a box is wrong, says every wrong box's rule and puts the focus on the first; after that press each box follows its value, so a fixed box falls silent at once. The rules, their words and the server's checks are unchanged (`lib/use-checks.ts`) | Owner, 2026-12-02 |
| §1.11 | **A first visit is Light**; the device is followed only once the person chooses System (replaces "a first visit is System" of 2026-10-02) | Owner, 2026-12-02 |
| §1.1 | **Catalog's ordered lists are ordered by dragging** — `@dnd-kit` under `dashboard-01`'s handles, saved when dropped, with Move to Top and Move to Bottom on the row's menu — no typed place, no "#" column (catalog.md amendment 16(d)); B2B's type lists and Platform's stores keep theirs | Owner, 2026-10-09 |
| §2.1, §3.2 B1, §3.6 F8, §7 | **The phone-width audit** (every page at 375×812): on a phone the account's Work Email card puts Change Work Email… **under** the address, not beside it (a long address pushed it off the screen); the shop's account list (other modules' pages and the account's tabs) is **folded behind one Account Menu button** (shadcn's Collapsible, shut) so the page's own content comes first — from tablet width both are as before. Every browser test file checks the phone's width | Owner, 2026-10-29 |
| §2.2, §2.3 | **The shop to the design** ([shop-design.md](shop-design.md)): the shop's frame 1400 wide with 40 px padding, and **the admin sidebar with one area open at a time**: only the page's area opens on each page, the cookie of open areas goes (§8) | Owner, 2026-11-15 and 2026-11-16 |

---

## 0 · Revised with the owner, 2026-09-22

Access was finished after this file was written: steps 5 (addresses), 6 (deletion, blocking, the
staff views) and 7 (the module's own pass) landed, with amendments 41–46. This section records what
that changed here, and the step list the build follows. Nothing else in the file was re-opened.

### 0.1 What Access changed underneath this spec

| # | Section | It said | It now says | Source |
|---|---|---|---|---|
| R1 | §3.3 C1 | The staff list shows picture, name, email, role, status and the joined date for everyone | An **admin** seen by anyone but a Super Admin shows a **name and a role only**. They appear in a **separate short section** of the list, above the ordinary colleagues, with those two columns and nothing else — no empty cells pretending there is data (owner, 2026-09-22). The list is ordered **by name**, not by joining date, for a reader who is not a Super Admin | access.md amendments 43(a), 44(e), 46(d); the list's own ordering rule |
| R2 | §3.2 B2 | Changing your own phone asks for the new number and a code | It asks for the **current password first**, then the code. A wrong password is counted like a wrong one at sign-in, so the screen must show the lockout message too | access.md amendment 46(b) |
| R3 | §3.3 C7 | Enabling someone with no role asks for the role in the same step | Still true, but the case it was written for is gone: revoking a Super Admin now **closes the account** (`CANCELLED`, email and phone freed). Nobody is left role-less by a revoke, and the screen never shows one | access.md amendment 45(b) |
| R4 | §3.5 E4 | Access's numbers are settings on the settings screen | They are, in **one Access section** (owner, 2026-09-22), but under **two permissions**: a store's own settings are ordinary, the staff sign-in and security numbers are **admin-only**. Each row checks its own permission, so a staff member simply does not see the rows they may not change | access.md amendment 46(a) |
| R5 | §3.6 F10 | Closing the account: locked at once, anonymized after 14 days, signing in cancels it | Confirming it also **signs them out of every device immediately**, and the "cancel from the account page" is gone — signing in again is the only way back. They land on the **store home, signed out**, with a message giving the deletion date and saying that signing in before then cancels it (owner, 2026-09-22) | access.md amendment 45(a) |
| R6 | §3.7 G2 | Staff may block, unblock, and start the 14-day deletion | All three are **admin-only** actions, and staff may also **cancel** a pending deletion, with a reason. As everywhere, a button appears only for someone who may use it | access.md amendment 43(b), 43(c) |
| R7 | §4.3 P7 | Read models for the customer screens are missing | **Done.** `ListCustomers`, `ViewCustomer`, `ListStaff` and `ViewStaff` shipped with Access step 6 | access.md §3.3 |
| R8 | §8.1 | Open: which module keeps the admin menu registry | **Platform keeps it** (owner, 2026-09-22), like the permission catalog and the settings registry: every module, Platform included, declares its own entries with the permission each needs. Filtering asks the Shared `Authorizer`, so Platform never reaches into Access | §4.3 P6 |

Checked and **not** stale: the address fields of §3.6 F9 (five required of thirteen, exactly as
`StartingAddressFormat` writes them), the route names of §3.1, and the customer rules of §3.6 F5.

### 0.2 The steps this stage is built in

Agreed with the owner, 2026-09-22. Each step ends the way every step of Access ended: `composer
check` green, an independent review, a mutation run over what it added, and the owner's word before
the next one starts.

| Step | What | Why it is one step |
|---|---|---|
| **0** | The six changes other modules must make (§4.3 P1–P6), each an amendment to its own module's spec | No screen can be built well without them, and three of them change a module's public contract that later stages depend on |
| **1** | The foundation: Inertia, SSR, the four layouts, fonts, colours, RTL, the `t()` helper, Ziggy groups, generated types, the added checks — **proved end to end by the admin sign-in pages** (A1–A9) | Every decision in §1 and §2 is exercised by real screens before anything is built on top of them |
| **2** | The admin: my account, staff, roles (§3.2, §3.3, §3.4) | The screens with the most rules behind them, all of them Access's, all already built and tested underneath |
| **3** | Platform's screens: stores, currencies, settings, the media library, the audit log (§3.5) | One module's screens, one permission model, no dependency on step 2 |
| **4** | The storefront and the customer's account (§2.3, §3.6), and the customer screens staff see (§3.7) | The public side, which needs the layouts of step 1 and the read models Access already has |

**Step 0 in detail** — written out in [frontend-step-0.md](frontend-step-0.md), which the owner
approves before any of it is built. Each becomes an amendment to the named module's spec:

| # | Module | What is built |
|---|---|---|
| P1 | Platform | A contract method by which a module uploads a file **for its own use**, Platform checking that module's permission for the change. Without it, a staff member with no media permission cannot set their own picture, and B2B cannot take company documents in stage 3 |
| P2 | Platform + Access | Every declared permission carries a **group** (business area), named in Arabic and English, so the role editor and the comparison table group actions the way staff think |
| P3 | Access | The staff account remembers **which store the person is working in**, with the fallback of §2.2 when that store leaves their scope |
| P4 | Access | The sign-in code page receives the **masked phone** — the last 3 digits, masked by Access, never the whole number. Verified 2026-09-22: nothing exposes it today |
| P5 | Access → `app/Http` | `FormErrors` moves beside `ProblemDetails`, so Platform's screens answer forms the same way without importing Access |
| P6 | Platform | The **menu registry** (R8): entries with their permissions, declared by each module |

---

## 1 · Foundation

### 1.1 Packages

Latest versions checked on 2026-09-19. The build pins exact versions when it starts and records
them here.

| Package | Checked | Role |
|---|---|---|
| `inertiajs/inertia-laravel` | v3.3.4 (supports Laravel 13) | Server side of Inertia |
| `@inertiajs/react` | 3.7.1 | Client side of Inertia |
| `react` | 19.3.0 | UI |
| `typescript` | 7.0.2 | **[DECIDED 2026-09-19]** TypeScript, not JavaScript |
| `tailwindcss`, `@tailwindcss/vite` | ^4 (already in `package.json`) | Styling |
| `shadcn` (CLI) | 4.21.0; **4.21.1** for the rebuild (2026-10-03, §1.11) | Components, copied into the repository |
| `radix-ui`, `cn` | 1.6.7, 0.4.0 (installed 2026-10-03) | Under shadcn's components: Radix's primitives, and shadcn's class-merging helper |
| `cmdk` | 1.1.1 (2026-10-03) | Under shadcn's Command (the combobox's list) |
| `input-otp` | 1.5.0 (2026-10-03) | Under shadcn's InputOTP, the SMS code boxes (owner, 2026-10-02) |
| `@dnd-kit/core`, `/sortable`, `/modifiers`, `/utilities` | 6.3.1, 10.0.0, 9.0.0, 3.2.2 (2026-10-03) | Under shadcn's `dashboard-01` drag handles, for the address form's field order and **every ordered list of Catalog's** (catalog.md amendment 16(d)) - by mouse, touch or keyboard (owner, 2026-10-03) |
| `sonner` | 2.0.8 (2026-10-03) | Under shadcn's toasts; `next-themes`, which shadcn adds with it, is removed (§1.11 edit 2) |
| `react-day-picker`, `date-fns` | 10.0.2, 4.4.0 (2026-10-04) | Under shadcn's calendar, the audit log's date range (loaded when the picker first opens) |
| `tightenco/ziggy` | v2.6.4 | **[DECIDED 2026-09-19]** Links to named routes, with TypeScript types |
| `spatie/laravel-typescript-transformer` | 3.3.0 (supports Laravel 13) | **[DECIDED 2026-09-19]** TypeScript types generated from page data |
| `spatie/laravel-data` | 4.23 (already installed) | Page data classes (presentation layer only, handoff §3) |
| `pestphp/pest-plugin-browser` | v5.0.1 (needs Pest ^5.0.4, PHP ^8.4, `ext-sockets`) | **[DECIDED 2026-09-19]** Browser tests |

Local machine, checked 2026-09-19: Node 20.19.6, npm 11.6.4, PHP 8.4.25 with `sockets` loaded.
There is no `package-lock.json` yet. The build commits one.

**To check when the build starts** (not verified yet): that TypeScript 7 works with the Vite
and Inertia tooling of the day, and which Node version Vite 8 needs.

### 1.2 Where the code lives

`docs/STRUCTURE.md` already places the React code in `resources/js/` and each module's page data
in `Presentation/Http/Resource/`. **[DECIDED 2026-09-19] Pages are grouped by module**, mirroring
`src/Modules`. Inside `resources/js/`:

```
resources/js/
├── app.tsx              Client entry
├── ssr.tsx              SSR entry
├── pages/{Module}/      One folder per module: pages/Access/Admin/SignIn.tsx
├── layouts/             Storefront, account and admin shells (§2)
├── components/ui/       shadcn components, generated by its CLI
├── components/          Our own shared components
├── lib/                 t(), route helpers, formatting
└── types/generated/     Generated types, never edited by hand
```

A module's controllers stay in its own `Presentation/Http/Controller/`, and its page data classes
in `Presentation/Http/Resource/`. Only the React files live outside the module.

### 1.3 Server-side rendering

**[DECIDED 2026-09-19] Every page is rendered on the server, admin included.** Inertia v3 runs
SSR as a Node process started by `php artisan inertia:start-ssr` (Inertia v3 docs). In production
it must run all the time, like the queue worker and the scheduler. Hosting is not chosen yet
(handoff §15.4).

Consequences:
- Every component, including admin-only ones (charts, editors, the media uploader), must render
  without a browser: no `window` or `document` while rendering.
- **[DECIDED 2026-09-19]** If the SSR process is down, or a page fails to render on the server,
  the page is rendered in the browser instead and the failure is logged. Nobody sees an error
  because of SSR. The test list covers this (§7).

### 1.4 Links

**[DECIDED 2026-09-19] Ziggy, with TypeScript types** (`php artisan ziggy:generate --types`, Ziggy
README).

**[DECIDED 2026-09-19] Routes are sent per area.** Ziggy's `groups` split the routes: storefront
pages receive only the `storefront` group, admin pages only the `admin` group. A shopper's page
never contains the admin URLs. Ziggy's README says hiding a route is not protection, and
nothing here relies on it: every admin route still checks the person's permission in its handler.

- Every route has a name, and every name belongs to exactly one group. A test fails otherwise,
  and it also asserts that it found routes to check.
- Storefront links always carry the store and the language (`/sa/ar/...`), as generated links do
  today (project rules, "Stores").
- *Assumption, to verify when the build starts:* Blade's `@routes` directive does not reach the
  SSR renderer, so the route list goes to the page with the rest of the shared page data.

### 1.5 Text in two languages

**[DECIDED 2026-09-19, owner's delegation]** The screens' text lives in the **Laravel lang files**,
where the backend's text already is: `lang/ar`, `lang/en`, and each module's
`Presentation/lang/{ar,en}` (for example `access::auth`). There are no separate frontend
translation files.

- Each page names the translation files it needs, and receives only those, in the page's language.
  React reads them through one `t('access::auth.sign_in')` helper.
- A test fails if a key used by a page is missing in either language.
- Why this and not frontend files: there is one source for every text, and one missing-translation
  check. With SSR, the text arrives with the page, so nothing loads separately. The cost is the
  `t()` helper and each page's list of files.
- The page's language: the storefront's comes from the URL (`/sa/ar`); the admin panel's from the
  staff member's own `locale` (handoff §4.1). Arabic pages set `<html lang="ar" dir="rtl">`.

### 1.6 Page data

**[DECIDED 2026-09-19]** Each page's data is a `spatie/laravel-data` class in the module's
`Presentation/Http/Resource/`. `spatie/laravel-typescript-transformer` generates its TypeScript
type into `resources/js/types/generated/`. A renamed field then breaks the TypeScript check, not
the live page. `composer check` fails if the generated types are older than the PHP classes.

Page data classes are presentation only: they are built from a module's DTOs and never cross a
module boundary (handoff §4.3).

### 1.7 Forms and errors

Access's sign-in endpoints, being built now (step 3b, not yet merged), already answer forms with
**redirects** (Access amendment 12). The frontend builds on that pattern:

- A field that fails validation (a Form Request) comes back in Inertia's usual `errors`, next to
  its field.
- A business error (a `DomainError`, for example a wrong code) comes back as one form-level message,
  `errors.form`, translated into the person's language. Access's `FormErrors` does this today.
- A success message comes back as the flash `status`.
- A request asking for JSON still gets the RFC 7807 problem document (`app/Http/ProblemDetails.php`).

> **Replaced 2026-12-02 (owner): a form says what is wrong when Save is pressed, not while typing** - nothing
> before Save, Save never out of reach, every wrong box said on the press and the focus on the first; after the press
> each box follows its value. What follows is the rule of 2026-10-09 it replaced; its rules, words and server checks stand.

~~**Every box checks itself as it is typed**~~ (owner, 2026-10-09: "we dont wanna wait until request
returns red to a numeric value that was entered character, it must be from the moment typed";
catalog.md amendment 16(f)) — in every form of every module:

- **Each box declares its rules** — required, a whole number, a range, a length, digits only for a
  code, an email's or a phone's shape — once, through one shared helper on the form fields, never
  written again screen by screen.
- **A rule is said under the box the moment it is broken**, naming the box and the rule (§1.10's
  "Validation" row): a letter typed in a number box shows "Weight takes numbers only." at once; a
  range ("Retail minimum is from 1 to 100,000."), a length ("A search word is at most 50
  characters."), a code's digits — while typing. **"Required" is said once the box was typed in or
  left, or Save pressed** — never on a fresh, untouched form.
- **Save is out of reach while a box the person has typed in or left is wrong**, its reason that
  box. An untouched required box does not lock it: **pressing Save with one sends nothing, says every
  wrong box's rule and puts the focus on the first** — so a fresh form never opens with Save off.
- **The words are the module's own**, in the person's language, in Geist's form (§1.10's
  "Validation" row) — the same words the server answers with, so a box never says one thing and the
  server another.
- **Said to a screen reader with the box** (§6): the message is the box's description and announced
  politely as it changes.
- **Typed Arabic-Indic digits still become 0-9 as they are typed** (§1.8); the check reads the 0-9.
- **The server still checks everything** — a Form Request for shape and type, the domain for its
  rules (handoff §5): the box's check saves a round trip, never replaces one.

**Built 2026-10-11** (`feat/forms-type-checks`), for every form of Access, Platform, B2B and Catalog on
`main` then, Catalog's products screens (#111) included: the rules and their words in `resources/js/lib/checks.ts` and `lang/{ar,en}/ui.php`
("check"); when each is said, and what it does to Save, in `resources/js/lib/use-checks.ts`; the
shared fields (`components/Fields.tsx`, `PasswordInput`) take a box's check. Each form declares its
boxes' rules once, copied from the domain it sends to, the source named beside them; where the page
and the server could differ, the page is the looser - except where a number box is stricter on
purpose, each for the owner to confirm: letters refused even where Platform reads them as 0 (a
store's position, a number setting); a store's tax rate held to two decimals, which the server would
silently cut, and "15." refused; a number setting held to whole numbers, which the server would cut.
Unit tests: `tests/Frontend` (Node's own
runner, run inside the PHP suite by `tests/Architecture/FrontendUnitTest.php`). Left to the server
alone, not checked on the page: a date of birth's range, a password's breach list, two boxes filled
together or not at all (a brand's descriptions, an attribute's units, a variant's detail in both
languages), a word pair's two words differing, reserved store codes, an address's 4,000-character
total, a name already taken. *Open, for the owner:* the page's words are
the shared `ui.check` sentences; most servers still answer a refused value with their module's
general "the :attribute isn't valid", so the two do not yet say the same thing — changing the
servers' words is a backend change this job did not make. Catalog's store screens, not on `main`
then, take the helper with their own branch.

How these messages look is in §2.1. *Open (§4):* `FormErrors` is inside Access, and Platform's
admin screens need the same thing; where the shared version lives is decided with the owner.

### 1.8 Look: fonts, colours, digits

> **Superseded for the look (2026-11-29).** How every screen looks is set by the design system
> (`docs/design-system/`: SKILL.md, DESIGN.md and its rules). This section's visual rules (fonts,
> colours, corners, Geist's components) no longer apply. Its rules on digits, campaign themes as data and the
> currency signs still stand where the design system does not say otherwise.

**[DECIDED 2026-10-01/02, owner] Geist is the design system** (https://vercel.com/geist), for the
whole system — admin panel and storefront, light and dark:

- **Geist supplies the components, their behaviour and all its rules**, everywhere, its writing rules
  included: Title Case English buttons that name what happens ("Approve Company", not "Submit"), a
  destructive action paired with its toast ("Delete Product" → "Product deleted"), `loading` on a
  button rather than a spinner in its place, a disabled control explained by a tooltip, and the rest
  on each component's page. Arabic follows the same structure. Where a screen needs something Geist
  has no component for, it is built from Geist's own parts and rules.
- **The look stays TouchWood's** (owner's pick from a side-by-side comparison, 2026-10-02): today's
  colours — navy, copper, blue-grey, the navy admin sidebar — **made a bit sharper** (more contrast),
  today's fonts (IBM Plex Sans Arabic for both languages, IBM Plex Mono for figures) and today's
  10 px corners. The colour tokens keep today's names and roles; only their values are sharpened.
- **A theme is still data** (below): Geist's components read our tokens, so light, dark and campaign
  themes keep working without touching a component.
- **Order:** the Geist foundation is built before any new screen (B2B step 7 included), and every
  screen built so far moves to it, in batches. Some of Geist's pages need the owner's Vercel login.
- The paragraphs below stand where they do not contradict these: the v2 design's **colours, fonts and
  layouts** remain the source of the look; its **components and their behaviour** give way to
  Geist's.

**[DECIDED 2026-09-19, design of record replaced 2026-09-22]** The owner's design decides fonts,
colours, spacing and layouts. The design of record is now the handoff of 2026-09-22 in
`docs/design/v2/`: **`TouchWood Admin.dc.html`** for the panel, `TouchWood Foundations.dc.html` for
the shared parts, and `TouchWood Home.dc.html` with `SysStore`/`SysHome` for the storefront.
`docs/design/admin-panel-v1.html` stays as history. It is the same line as v1 — navy, cream, IBM
Plex Sans Arabic with IBM Plex Mono for figures — so nothing already decided about the look
changes. The four alternative design systems in the handoff's `_ds/` folder are explorations and
are **not** followed (owner, 2026-09-22). It shows look and behaviour only. Where it shows something the specs do not have, or contradicts a decided rule, the rule
wins (§2.7). Screens the design does not show are derived from its look (§2.1).

- **Fonts:** IBM Plex Sans Arabic for text in both languages, IBM Plex Mono for figures (amounts,
  counts, codes), as in the design. Both are served from our own domain, built in by Vite; IBM Plex
  Sans Arabic with **its Arabic subset as well as its Latin one** — until 2026-10-06 only the Latin
  subset was loaded (the font plugin's default), so every Arabic letter was drawn by the system's
  fallback face (found in the review of the Latin-digits change).
- **Colours:** the design's palette, light and dark (§2.1), becomes the shadcn colour tokens.
- **[DECIDED by the owner, 2026-10-06] Digits: Latin (0–9) everywhere, Arabic pages included** —
  "no any arabic numbers across the whole system, so we dont struggle at matching anything in
  future". Every figure, count, amount, date, time and code is written 0–9. **Typing** Arabic-Indic
  (٠–٩) or Extended Arabic-Indic (۰–۹) digits is still accepted — in every number input, and in the
  text that identifies or locates something: address fields, the staff address, phone numbers, a
  company's CR and tax numbers — and they are **saved as 0–9** (access.md amendment 63, b2b.md
  amendment 29). Replaces [DECIDED 2026-09-19] "Arabic pages show Arabic-Indic digits, except in
  codes and phone numbers".
- **Checked in the design's own font files, 2026-09-19:** IBM Plex Mono covers Latin only. On
  Arabic pages figures therefore use IBM Plex Sans Arabic: a figure there carries Arabic words with
  its digits (a month, "قبل 5 ساعات", a unit, a currency's sign), which Mono cannot draw. Its digits
  are Latin as everywhere (2026-10-06).

- **[DECIDED 2026-09-22] A theme is data, not code.** Every colour, radius, font, spacing value and
  shadow is a CSS custom property on `:root`, overridden by `[data-theme="..."]`. Light and dark are
  simply the first two themes. The owner intends **campaign themes** — the whole system dressed for
  National Day, Ramadan, a sale — each a named set of values, and the admin design already treats
  campaigns as a first-class thing. So:
  - No component ever carries a colour, a font or a radius of its own. A guard test fails the build
    when a hex colour, an `rgb()` or a hardcoded font size appears anywhere under
    `resources/js/pages/` or `resources/js/components/` (outside the token file).
  - The theme is chosen **on the server** and rendered into the page, as light and dark already are
    (§2.1), so a campaign theme arrives with no flash and SSR is unaffected.
  - Where a campaign's values will come from — ~~a record in Promotions (stage 6), with dates~~ (Content's, below) — is not
    this stage's business. What this stage guarantees is that adding one later is **data and a
    stylesheet, never a change to a component**. Nothing here assumes only two themes exist.
  - **[REVISED by the owner, 2026-11-10; content.md §1.8]** A campaign's look is a **theme**, Content's: **the 11
    parts** of content.md §1.8 — announcement bar, hero artwork, promises row, points band, logos band, product flag
    and ribbon, product badge, listing banner, cart message, footer artwork, page background at the edges only —
    made by a Super Admin from artwork and words. **It changes no colour, radius or shadow token; it sets only image
    properties**, written by the server from media ids, `--tw-backdrop` among them. Fixed in every theme: text and
    button colours, prices, cards, photo backgrounds, the phone tab bar, stars and hearts, and the logo. It dresses the
    shop's pages only, through Content's middleware after the store is resolved; the panel stays base.
- shadcn is set up for right-to-left (`rtl: true` in `components.json`, with its `DirectionProvider`).
  Its docs say the automatic conversion only works for projects created with `shadcn create` using
  its new styles. The project starts that way.
- **The currency signs** (platform.md §5.1): before this stage merges, the Riyal sign (`U+20C1`) and
  the Dirham sign (`U+20C3`) are checked on a real price in the chosen font. A sign the font cannot
  draw is cleared, and that currency shows its letters until the font supports it. **First check,
  2026-09-19:** neither IBM Plex Sans Arabic nor IBM Plex Mono, as embedded in the design, covers
  either sign (their declared Unicode ranges stop short of them, and a test render fell back to
  another font). Unless the released fonts differ, both signs are cleared and SAR and AED show their
  letters (ر.س / SAR, د.إ / AED). The check is repeated on the fonts the build installs.

### 1.9 Checks

`composer check` grows beyond config:clear → pint → phpstan → deptrac → pest. The steps added:
generating the TypeScript types (page data and Ziggy) and failing if they changed, the TypeScript
check, and the browser tests, which Pest runs with the rest.

CI needs Node, the `sockets` PHP extension (not in `ci.yml`'s extension list today) and
Playwright's browsers.

### 1.10 The Geist foundation (built 2026-10-02)

> **Superseded for the look (2026-11-29).** How every screen looks is set by the design system
> (`docs/design-system/`). This section's visual rules (colours, type, surfaces, corners, sizes) no
> longer apply. Store time and the writing rules still stand where the design system does not say otherwise.

What §1.8's decision becomes in code. Written and built in the owner's overnight run: the owner
chose the colours (set B) before leaving; every other pick below was the builder's, provisional,
as the owner instructed for that night — **settled by the owner on 2026-10-02/03**: the type,
surfaces, sizes and store time stand; the components, the pieces Geist lacks and the theme switch
are replaced by §1.11. Geist's rules were read
from its own pages (vercel.com/geist, every component's "Best Practices") and its sizes from its own
stylesheet, the same day.

- **Colours (owner's pick, 2026-10-02): set B, "a bit sharper".** Every token keeps its name and
  hue; text and lines are a step stronger and brand and status colours a step more saturated,
  measured in OKLCH. Light-mode muted text on a card goes from 4.90:1 to 6.31:1. The values are in
  `resources/css/themes.css`, light and dark.
- **The shop's warm tokens** (shop-design.md §2.7, P1; 2026-11-16), from the design's own colours:
  `--tw-line-warm` (#e7d6c6 light, #4a3a2c dark), the newsletter card's `--tw-sand` (#f0e2d6 light,
  #2e241b dark) and `--tw-sand-ink` (#2c1911 light, #f0e2d6 dark). The shop's dark footer reuses the
  sidebar's tokens, and its copper is `--tw-accent`. The shop's content box is the `shop-box`
  utility in `resources/css/app.css`: 1400 px at most, 40 px each side, 24 px from 1024 down, 16 px
  from 640 down.
- **Type**: Geist's type scale under Geist's own class names — `text-heading-{14…48}`,
  `text-label-{12…20}` (and `-mono`), `text-copy-{13…24}` (and `-mono`), `text-button-{12,14,16}` —
  with the sizes, line heights and weights of Geist's stylesheet, set in our fonts. Geist's negative
  letter-spacing on headings applies to English only: Arabic letters are joined and are never spaced.
- **Surfaces**: Geist's materials under Geist's names — `material-base`, `-small`,
  `-medium`, `-large` on the page; `material-tooltip`, `-menu`, `-modal`, `-fullscreen` above it —
  with Geist's shadow recipes, each a theme token so a campaign can change it. Corners are ours, not
  Geist's 6 and 12 px: **10 px** everywhere, 6 px on a tooltip, 16 px fullscreen.
- **Sizes** (Geist's stylesheet): controls are 32, 36 and 40 px high (small, medium, large; medium
  is the default); the focus ring is Geist's — a 2 px gap in the page colour, then 2 px of brand.
- **Components** — *replaced by §1.11 (owner, 2026-10-02)*. The overnight build hand-made them in
  `resources/js/components/geist/`; they give way to shadcn's own code, from its CLI, with Geist's
  look and rules on top, and that folder is deleted once nothing imports it. The components' few
  words of their own (Cancel, Close, Previous, Next, the typed confirmation's prompt, a sidebar's
  screen-reader words) stay in `lang/*/ui.php`, which every page carries (`App\Http\Page`).
- **Where Geist has no component** — *replaced by §1.11*: shadcn has all three — the sidebar block
  that collapses to icons (`sidebar-07`), its header block (a link to Home since 2026-10-06), and
  `field-choice-card` for the address picker.
- **The theme switch** — *replaced by §1.11*: System, Light and Dark.
- **Store time** (owner, 2026-10-02: "each store will have its own — a viewer from Egypt sees
  Egypt's time, from KSA KSA's"). The server and the database keep UTC; every moment on a screen is
  written in the zone of the shop's store, or in the panel, **of the store the screen is filtered to,
  else the base store's (KSA)** (owner, 2026-10-06, when the panel stopped having a store worked in,
  §2.2) — All Stores, the store-free screens (failed jobs, audit log, media, sessions) included —
  with the zone's short name beside it. Geist's `Time`: in a list
  a recent moment reads short and relative ("2h ago"), past seven days as a date, the full moment
  on hover and focus — the store's zone and UTC; on a detail page the full moment is the text.
  B2B's company times on the customer's page were already written by the server in the company's
  store clock (step 6) and are left as they are; **B2B's staff screens use `Time`**, in the zone of
  the store the screen shows (b2b.md amendment 23(b), owner 2026-10-03; amendment 30).
- **Writing rules** (Geist's, for every English word on a screen; Arabic follows the same
  structure — a verb and its object on a button, the toast that answers it, no "please" — and is
  **formal Arabic (فصحى) everywhere, never colloquial**, the owner's answer of 2026-10-05, over the
  design's own colloquial lines):

| Where | Rule | Example |
|---|---|---|
| Buttons, menu items | Title Case, Verb + Noun, naming what happens; never "Submit", "OK", "Confirm" | Approve Company · Invite Member |
| A destructive button and its toast | Same verb, 1:1 | Delete Address → Address deleted |
| A mode switch | Ends with "Instead" | Use a Recovery Code Instead |
| An item that opens a dialog | Ends with "…" | Rename… |
| Labels, headings, column headers, tabs, badges, modal titles | Title Case nouns or statements, never a question | Email Address · Delete Address |
| Descriptions, helper text, notes, tooltips | Sentence case, one sentence, a period | Changing this region restarts all functions. |
| Toasts | Sentence case, "{Noun} {past participle}", no period, never "successfully" | Settings saved |
| Errors | "Couldn't …" for the person's own state, "Failed to …" for the system's; then the fix | Couldn't verify the code. Try again. |
| Validation | Names the field and the rule, a period | Email address is required. |
| Placeholders | An example value, never an instruction | name@example.com |
| Unknown values | An em dash | — |
| Dismissal | "Cancel"; "Done" after a one-time display | |
| Never | "successfully", "Unable to", "Something went wrong", "Oops" ("please" allowed since the owner approved the friendlier wording, 2026-12-02) | |

### 1.11 shadcn's code under Geist's rules (owner, 2026-10-02 and 2026-10-03)

> **Superseded for the look (2026-11-29).** How every screen looks, and which component does which job, is set
> by the design system (`docs/design-system/`). This section's visual rules (Geist's look on
> shadcn, its badges, toasts, sidebar and switches) no longer apply. The decisions on behaviour it records
> still stand where the design system does not say otherwise.

**The rule** (owner, 2026-10-02): never design or build a UI piece that Geist or shadcn already has
— use theirs, 100 %. Search both first: Geist's component pages, and shadcn's components, blocks
and examples. Only when neither has it, show the owner what was searched and ask before building.

- **Code**: every component comes from shadcn's CLI into `resources/js/components/ui/`; every block
  or example from shadcn's registry, as written (`sidebar-07`, `login-02`, `field`, `input-group`,
  `item`, `empty`, `field-choice-card`, `combobox-demo` and the like). Nothing in them is changed
  except the edits below. `resources/js/components/geist/` is deleted once no page imports it.
- **Look**: our tokens (§1.8, §1.10) feed shadcn's token names, as `resources/css/app.css` already
  does — colours, Geist's type scale and materials, 32/36/40 px controls, Geist's focus ring, 10 px
  corners. A theme is still data.
- **Rules**: Geist's rules sit on top of shadcn's code — each component's "Best Practices", and the
  writing rules of §1.10. **Where the two disagree, Geist's rule wins**: a loading button stays
  focusable; a field stays editable while it saves; an action that cannot be done is shown
  disabled, with the reason.
- **The only edits to shadcn's code** (five), each written down where it is made:
  1. **`accent`** — TouchWood's copper keeps the name `accent`; shadcn uses `accent` as its neutral
     background - hover, focus, open, selected, pressed, and Skeleton's fill - which would paint
     copper behind dark text (2.3:1). After every install, every background shadcn paints with
     `accent` is changed to the neutral `muted`; `accent-foreground`, which is our ink, stays.
  2. **Toasts** — shadcn's Sonner reads the theme from our server's page data, not from
     `next-themes` (a one-line change).
  3. **Right to left** — shadcn's `DirectionProvider` wraps the app (`rtl: true` in
     `components.json`).
  4. **The sidebar's rail in Arabic** (owner, 2026-10-03) — shadcn's `SidebarRail` places itself with
     `-right-4` / `left-0`, which in Arabic puts it on the far side of the screen; ours writes
     `-end-4` / `start-0`, so it stays on the sidebar's edge. Put back after every reinstall; a test
     checks it.
  5. **shadcn's own screen-reader words** (owner, 2026-10-03, after the review of the foundation) —
     a few words shadcn writes in English inside its code (the phone sidebar's title and
     description) read our words from the design system's file (`lang/{ar,en}/ui.php`), where a
     prop cannot reach them. Words a prop can give - the sidebar trigger's, the rail's, the
     breadcrumb's, a Spinner's name, the pager's Previous and Next (our own links) - are given from
     outside, with no edit; a dialog's own Close button is never drawn (`showCloseButton={false}`).

  **[DECIDED by the owner, 2026-10-07] No dash:** a sixth edit giving shadcn's Checkbox Geist's dash
  for "some" was proposed and refused — shadcn's two states (empty, ticked) are kept as they are.
- **The CLI's CSS**: installing a component may add shadcn's default colours to `app.css` (the
  sidebar's, for one). They are not kept: our tokens already feed those names (Look, above).
- **Geist's pieces that shadcn lacks**, built exactly from Geist's own page, with no invention:
  Loading Dots, Middle Truncate, Copy Button, Description, Theme Switcher, and Progress "with
  stops" (shadcn's Progress has no stops; the bar itself stays shadcn's).
- **Earlier choices that give way to Geist** (owner: "Geist, keep store time"): a setting's switch
  saves the moment it flips (Settings are no longer read-only until "Edit"); a Delete that cannot
  be done is shown disabled, with the reason written under it (media: inside its ⋯ menu, where a
  tooltip would sit over the next item; batch D, 2026-10-04); B2B's staff screens show their
  moments through `Time`; store time (§1.10) stays — the hover shows the store's zone and UTC.
- **SMS codes**: shadcn's InputOTP, one box per digit (the package `input-otp`), on staff sign-in,
  accepting an invitation, the staff Change Phone Number dialog and the customer's Change Phone
  Number. The server sends each page the code's length; Latin and Arabic-Indic digits are both
  accepted.
- **The theme switch**: Geist's Theme Switcher as it is — **System, Light, Dark** — once per area
  (Geist: "once per app, in the footer or settings"), instead of today's three places:
  - **panel**: the sidebar's footer, small, inside the person menu — one click from any page, the
    sidebar collapsed included. The language is not in that menu: it is its own row of the
    sidebar's footer, above the person, one press, the rail of icons included (#3 below; round 3 #13,
    owner 2026-11-10);
  - **shop**: ~~the footer, small~~ **the account menu on a computer and the drawer on a phone, never the header or the footer** (flags-2026-11.md S1.3, owner 2026-11-18; Geist's "settings"); a guest on a computer follows the device;
  - the **panel's** sign-in pages lose it. ~~The shop's pages, its sign-in pages included, keep it in the shop's footer, which every shop page has.~~
  Light and Dark are still rendered by the server. For System, a few lines of script in the page's
  head choose the theme from the device before the first paint (as Geist's own setup does), so
  nothing flashes; campaign themes are unaffected. Access's preferences endpoint accepts `system`
  besides `light` and `dark`. ~~**A first visit, before any choice, is System** (owner, 2026-10-02)~~ **A first visit is Light; the
  device is followed only once System is chosen** (owner, 2026-12-02). The app sends no Content-Security-Policy
  limiting scripts (checked 2026-10-02; since 2026-10-29 only `frame-ancestors 'self'`, handoff
  §15.4); if one is added, that script needs its nonce or hash.
- **Toasts**: shadcn's Sonner (edit 2).
- **The pieces neither system has — the owner's answers** (2026-10-02, one by one, each with a
  picture):

| # | Piece | Answer |
|---|---|---|
| 1 | Panel page title: big title, one-line subtitle, the page's main action | **Keep it**, built from shadcn's parts with Geist's type |
| 2 | A dot on a collapsed sidebar icon while something waits (failed jobs) | **Keep it**; a screen reader hears the count |
| 3 | The language switch | **Keep the button** showing the other language's name; one press switches |
| 4 | The signed-in shopper in the shop header | **shadcn's user menu**: the name opens a menu with My Account and Sign Out (`sidebar-07`'s nav-user pattern) |
| 5 | The permissions table on the roles screen | **A plain table**: the area is its own column, nothing sticks — replacing the sticky area rows |
| 6 | The yes/no mark in each cell | **Keep as now**: a tick in a green square, a minus for no |
| 7 | A row in the roles list | **The whole row opens the role**; Edit Role moves into the row's ⋯ menu (shadcn Item + DropdownMenu) |
| 8 | The staff list, grouped | **A heading per group** (Admins, each store, Centralized), each group a shadcn Item group |
| 9 | Editing a file's description in the media library | **shadcn's Dialog** with the form, Cancel and Save Description, in place of the extra table row |
| 10 | The steps beside the company page | **The steps down the card** — shadcn's Card, a list and Lucide's circles; it was Geist's Progress with stops (22(b)) until the owner's pick of 2026-10-04 (b2b.md amendment 26(b)) |
| 11 | How a company field shows its state | **The mix** (b2b.md amendment 22(a)): the save state inside the field's end, the reason under it, red the only edge colour |
| 12 | Picking a saved address on the company form | **shadcn's field-choice-card**, each tile naming its store, no headings (b2b.md amendment 22(c)) |
| — | The phone-number fields | No question: plain shadcn Inputs with a helper line; nothing is built |
| — | The two-step phone change (number, then code) | No question: two forms of Input and Button, InputOTP for the code |
| — | The TouchWood mark | Our own logo, an SVG — the owner's files of 2026-10-04, drawn on a navy or a cream tile (§1.11, the owner's fix list) |

- **Applied in the rebuild, each a Geist rule** (owner, 2026-10-03, from the overnight review):
  - a page header keeps **one main button** and puts the rest in a ⋯ menu, destructive last (Geist
    Button: "Switch to a Menu or Split Button when more than one related action shares a row") —
    the staff member page first;
  - **a confirm dialog** before ending another browser's session, Forget Browser, Forget All
    Browsers, and removing a file from a company draft (Geist Modal: "Confirm destructive actions in
    a Modal");
  - **words on every badge**, never colour alone (Geist Badge) — the customer list's Email and
    Phone badges first;
  - the media library's Table/Grid switch is a toggle;
  - the account tabs live in the address, so a refresh keeps the tab; the "Close Account" tab is
    named with a noun;
  - a dialog's main button repeats its title's verb;
  - the sidebar's screen-reader words are in Arabic too.
- **Error messages in Geist's form** (owner, 2026-10-03: inside the rebuild): every module's error
  messages — Access's, Platform's and B2B's `Presentation/lang/{ar,en}/errors.php` — are rewritten:
  "Couldn't …" for the person's own state, "Failed to …" for the system's, then the fix; titles
  are Title Case statements. The tests that read them change with them, never weakened.
  Built in batch F (2026-10-04), with the shared `lang/{ar,en}/errors.php` too, as two sentences —
  “Couldn't save the role: another role is already called "Sales". Choose another name.” — the
  Arabic "تعذّر …" / "فشل …". Kept as written: the owner's own words for a code asked for too soon
  (2026-09-22) and for marked items not replaced (b2b.md amendment 6(e)), which already name the way
  forward. A message staff meet as well as customers gets a fix that holds for both ("Reload the
  page.").
- **The owner's answers for batches C to F** (2026-10-04, each from a picture):
  - registration: the kind of account starts with **nothing chosen** (Geist's Radio: no default when
    the choice has real consequences); sending without one says "Choose a kind of account." on the
    form;
  - closing a shop account: **the password stays the gate**, and the confirm button is out of reach,
    with its reason, until something is typed; the tab is named **"Account Closure"**
    ("إغلاق الحساب"), its button still "Close Account…";
  - Confirm Your Email: Resend Link is the page's **main button**;
  - "Keep Me Signed In" and "Deliver Here by Default" stay **checkboxes** (Geist's Toggle is for a
    setting that takes effect at once); the staff phone dialog's first step keeps **"Send Code"**;
  - a number or text setting is **always open, its Save Setting always there and out of reach until
    the value changes**, Cancel then beside it (Geist's Fieldset); a switch saves the moment it flips;
  - **Show More appends** the next page under the rows already shown. **Going Back to such a list brings back
    every row shown and the place on the page, kept in the browser with no request** (owner, 2026-11-03: someone at
    row 80 of 105 opens it, goes Back, is at row 80, and Show More goes on from there). The rows are as they were
    when left; a refresh starts the list again at its first page;
  - B2B status badges, one map on both sides: **Approved green, Under Review amber, Rejected red,
    Suspended red**; the staff Companies list's **whole row opens the company**; a saved-address
    picker shows **up to six tiles, then a searchable list**; an approved company's change warning
    is **one Note at the top of the form**;
  - **every word that breaks Geist's writing rules is rewritten**, Arabic and English saying the
    same, each before/after listed in the PR;
  - and, taken as recommended: switches at Geist's 24 by 44, the dialog backdrop in Geist's colour
    (both from our stylesheet), "Base Store" in a store's line rather than a second badge, the
    currency sign shown as a "Preview" line, the failed job's error in a ScrollArea with Geist's
    Copy Button, file names cut in the middle (Geist's Middle Truncate), and the JavaScript budget
    counting only real pages.
  The SMS code on the customer's Change Phone Number is InputOTP, its length sent by the server
  (`CustomerAccountPage.codeLength`), as on the staff side.
- **The owner's fix list after testing the rebuild** (2026-10-04, afternoon; its screen fixes go
  into the rebuild's PR):
  - **the sidebar is shadcn's `sidebar-07` main navigation**, from the owner's screenshot of it:
    each business area is one row with its icon and a chevron, its screens indented under it
    without icons; **several areas may be open at once** (*amended 2026-11-16: one at a time, the cookie
    goes, [shop-design.md](shop-design.md) §8*); the screen being read is highlighted and
    its area opens by itself; which areas the person opened is remembered per browser, in a cookie
    the server reads back like `sidebar_state`, so the first paint is already right. **An area with
    a single screen — for this person, as the menu holds only what they may use — is that screen's
    link**, named for where it goes and with no chevron; it folds once a second screen joins it
    (owner, 2026-10-04);
  - **[ACCEPTED as built, owner 2026-11-10; was PROVISIONAL] the builder's picks for the sidebar, shown to the owner**: no label above the
    areas; an area folded while something waits in it carries the count, and one folded around the
    screen being read is lit; on the rail of icons an area's icon opens its screens as a menu
    (`sidebar-06`'s "submenus as dropdowns", here with the area's name above and each screen's
    icon), since a folded rail has no room for them;
  - **scrollbars are thin, in the theme's colours, and dark in dark mode** (`color-scheme`); the
    page keeps its scrollbar's room (`scrollbar-gutter: stable`), so a long page — the audit log —
    no longer shifts everything sideways when its bar appears, nor when a menu or a dialog locks the
    page's scroll; the sidebar's bar shows only under the pointer or keyboard focus. Vercel's
    interface guidelines: "Only render useful scrollbars";
  - **the customers list's whole row opens the customer**, as the companies and roles lists do;
  - **B2B's two type lists**: the position is a narrow "#" column of its own, and the two names
    follow the page's language, its own first (b2b.md amendment 25);
  - **switching the language lays the whole page out in it at once**: the tabs, toggles and menus
    Radix lays out stayed left to right on an Arabic page until the next click, since choosing a
    language answers with the same address and Inertia counts that as no navigation — the
    direction now follows every page the server sends;
  - **a file's size is written in the page's language**, its digits Latin (§1.8, 2026-10-06) — the
    server's "2.3 MB" read "MB 2.3" on an Arabic page: the media library is sent the bytes, and counts in
    the sidebar and on the home page are written in Latin digits too (§1.8, 2026-10-06).
  - **the logo** is the owner's files of 2026-10-04 — a frame and a fingerprint, drawn rather than
    fetched: **a navy tile on dark surfaces** (the sidebar, navy in both themes, and dark mode;
    the phone's home-screen icon, once the PNGs arrive) and **a cream tile on light ones** (the
    shop's header and the sign-in pages in light mode), the frame in our copper, the colours theme
    tokens (`--tw-logo-*`). The outlined file is for print and engraving; the glass tile of the
    pictures is not used.
    **[DECIDED by the owner, 2026-10-07] The image files** are the owner's, made to a brief in the
    tokens' exact colours (navy #02365E, copper #DCA071 on navy and #864720 on cream, cream #F6EFE8):
    - **the tab's icon** (`favicon.svg`) is a simpler mark on the navy tile — the frame thicker, the
      fingerprint three thick lines — so it reads at 32 px, where the full mark blurs; the same
      drawn at 32 px (`icons/favicon-32.png`) for a browser without SVG icons;
    - **a phone's home screen** gets the navy square, edge to edge, with no corners of its own: the
      phone rounds it (`icons/apple-touch-icon.png`, 180 px, for iPhones; `icons/icon-192.png` and
      `icons/icon-512.png` in `site.webmanifest` for Android, the 512 also the maskable one, its
      artwork inside the safe circle). The manifest opens the site in the browser, as a shortcut;
    - **the emails** carry the cream tile at the top (`icons/email-logo.png`, shown at 96 px), **linked
      at its address on APP_URL** (access.md amendment 90, Ops step 3): Ops sends through Brevo's API,
      which takes the body as HTML and text only, so the image is no longer embedded in the email.

### 1.12 The browser's history keeps no readable copy (owner, 2026-11-03)

`Cache-Control: no-store` stops the browser keeping the page; it does not reach Inertia, which writes each
page's props into its history entry, and Back draws those with no request. So signing out left the rows one
Back away, on a shared computer (measured 2026-11-03 in a real browser; `tests/Browser/BackAfterSignOutTest.php`).

**The rule, all of it in `KeepNoCopy` (app/Http/Middleware), right after the area's "who is here":**

- **A page for someone signed in** - a staff member, a customer, a staff view of the shop - **is kept in the
  history encrypted** (`Inertia::encryptHistory`), under a key in that tab's sessionStorage. While the key is
  there Back works as ever, with no request: rows, place and remembered state.
- **A page for nobody throws the key away** (`Inertia::clearHistory`, on every GET): the panel's sign-in screens
  and a guest's shop pages. The entries left can no longer be read, so Inertia asks the server for the address,
  and the server answers as it would anyone: the sign-in screen, or a guest's page.
- **Being a rule about the next page, not about signing out, it covers every way a session ends**: Sign Out,
  Sign Out Everywhere, the idle limit, a password change or forced sign-out from elsewhere, from that tab's next
  request. No controller says it (the panel's Sign Out used to, and only that).
- **A guest's own pages are never encrypted**, so they keep the instant Back (owner, 2026-10-29).

**The country page counts as a page for nobody** (`/`, `MIDDLEWARE_WITHOUT_STORE`): it is where leaving a view of
a switched-off store lands. A signed-in customer who opens the bare address loses their key on the way through it.

**A read told the session is gone goes to the server.** A panel read made with `readJson` (lib/live-read.ts), the
bell's among them, is answered 401 with no page at all, so it reloads the tab: the page the server sends next asks
them to sign in and drops the key.

**The pages holding a live credential keep a key of their own** (`StaffAuthenticatorController::secret`): the QR
code's and the recovery codes', on setup and on renewal. They clear on the way in and again on the next page, so no
ordinary page shares a key and nonce with them. That costs a list's Show More rows on Back, once each time (accepted
2026-11-03). They are encrypted whatever the request looks like.

**HTTPS is what it runs on, and the only way the owner hosts (2026-11-03).** Only a secure context has
`crypto.subtle`: https, or localhost, 127.0.0.1, [::1] and `*.localhost`. Elsewhere on plain http Inertia throws
"Unable to encrypt history" while writing the entry and the page never draws: measured 2026-11-03 at a network
address, signing in never landed and a link did nothing. So `KeepNoCopy` asks for encryption where the request is
secure, or, away from production, on those names, which come from the Host header. On plain http elsewhere the
ordinary pages work unencrypted, and the two credential pages fail closed.

**On the owner's hosting no proxy setup is needed.** Tested on the real Namecheap shared hosting, 2026-11-03: `HTTPS` is
on, `SERVER_PORT` 443, `REMOTE_ADDR` the visitor's own address, no Via and no Cloudflare, so `secure()` is true with no
trusted proxy and encryption turns on. **Only if a CDN or Cloudflare is added later** does the proxy need trusting
(handoff §15.4): until it is, `secure()` is false and the ordinary pages' encryption is silently off, with nothing
broken to give it away. To check a host: a signed-in page's `data-page` JSON says `"encryptHistory":true`.

**What it costs**, measured in Chromium on a coupons list of 50 rows whose entry is 137 KB, the median of 12 Backs:
62 ms before; 68 ms and 99 ms in two runs after, with no request either way, so about what one run differs from
another. The cipher alone is under 1 ms at that size and 2 ms at 510 KB.

**What it does not cover, and cannot from here:**

- **A second tab.** The key is per tab: signing out in one leaves the other's key and history until that tab
  next asks the server. What it has on screen is on screen anyway.
- **A session that ends while the tab asks nothing.** Back reads the history with no request, so until the next
  request nothing tells the tab, and Back there still shows the entries.
- **A session-gone answer outside `readJson`.** The panel's other direct `fetch` reads (the bell's marks, Orders' edit
  preview, Boxes, a carrier's prices) only fail on a 401, and a customer's JSON read is redirected to the shop's home
  rather than told 401. The tab's next page drops the key; until then Back shows the entries.
- **The last whole page load's JSON** stays in the document's `<script data-page>` until the next whole load:
  nothing draws it, but the browser's developer tools show it.
- **Inertia uses one nonce per tab for every entry** (`getIv`, its own code), so someone with the developer tools
  and a page's known text could in principle work at the ciphertext. It stops Back; it is not a vault.

**Three small effects to know.** A Back across a whole page load that lands on a guest's entry redraws that entry
(Inertia's `handleBackForward`), and the entry says to clear the key, so a customer who signed in after it loses their
key and their own later entries are asked of the server again. A person with the panel and the shop as a guest in one tab loses the panel's key
on the shop's page, so Back to the panel asks the server: the same page, fresh, without its Show More rows. And
when the server's answer to such a Back is the very page on the screen (a session that ended, then the sign-in
screen twice), Inertia writes nothing to the history, so the address stays at the old one over the sign-in form.

---

## 2 · Layouts

Four layouts: admin, storefront, account (inside the storefront) and sign-in. Error pages use the
layout of the area they occur in.

### 2.1 What every layout shares

- **Look:** the design's fonts, colours, radius and spacing (§1.8). Screens the design does not show
  are built from its parts: cards, filled inputs with the label above, pill filters, tables with
  small upper-case headings, toasts **[DECIDED 2026-09-19]**.
- **Direction:** Arabic pages mirror the whole layout, sidebar included, as the design does.
- **[DECIDED 2026-09-19] Light and dark themes, admin and storefront**, chosen with a toggle and
  remembered **per browser** in a cookie, so the server renders the right theme with no flash.
  **Light until the person chooses** (owner, 2026-12-02; System, the device's own setting, was the first visit's from
  2026-10-03); System follows the device once chosen. The design's dark palette (`html[data-theme="dark"]`) is used
  as it is. Every screen is checked in both themes.
- **[DECIDED 2026-09-19] Fonts are served from our own domain**, not a font service.
- **[DECIDED 2026-09-19] Phones are supported, admin and storefront.** The design has no phone
  version. Below tablet width the admin sidebar becomes a slide-in menu, and tables scroll
  sideways inside their card (as the design already does on narrow screens).
- **Success** shows as a toast in the bottom corner on the page's end side (left in Arabic, right in English; owner,
  2026-12-05: keep the corner, in place of the bottom centre) (the design: "Invitation sent.", "Settings saved."). It is
  the flash `status` of §1.7.
- **[DECIDED 2026-09-19] A business error shows twice:** as a red toast, and as a red message next
  to what it concerns — under the field it names, otherwise at the top of the form. The message
  stays until the person changes the form; the toast fades. Validation errors (§1.7) show under
  their fields — **as the box is typed**, from its own rules, and as the server answers.

### 2.2 Admin

From the design, with the decided rules applied:

- **Sidebar:** the logo with "Admin panel"; business areas that fold, **one open at a time** (owner, 2026-11-15: [shop-design.md](shop-design.md) §8;
  was several open, the owner's fix list, 2026-10-04); count badges; at the
  bottom, the person's avatar, name and role, and above them the language button: its own row,
  naming the other language in that language (العربية / English, §1.11 #3), one press (round 3 #13,
  owner 2026-11-10). The language is not
  in the URL **[DECIDED 2026-09-19]**. The toggle changes **only what is displayed**, at once; the
  staff member's saved `locale` is their communication language (emails, SMS codes) and changes
  only in their own settings (Access amendment 16). **[DECIDED 2026-09-19]** The display choice is
  remembered **per browser**, in a cookie, like the theme. With no cookie, the panel shows the
  person's saved language.
- **The menu shows only what the person may do** (handoff §14), read from Access's `MyPermissions`.
  A group with nothing the person may use is not shown.
- **[DECIDED 2026-09-19] Modules not built yet appear as "coming soon"** entries with a placeholder
  page (the design's "This screen is next in the build queue"), **to Super Admins only**. Their
  permissions do not exist yet, so they cannot be checked; everyone else sees only screens they
  can use. A module's entries become real, permission-checked items when its screens ship.
- **[DECIDED by the owner, 2026-10-06] The sidebar's header is one button to Home:** the logo,
  "TouchWood" and "Admin Panel" (`sidebar-07`'s header block, as a link) — no store menu. Replaces
  the same day's "make both logo and name same button" and the store picker below. Home is also the
  menu's first item.
- **Header:** the sidebar toggle, breadcrumbs, and **View Store** at its end (2026-10-05, the staff
  view — access.md §1.11): shadcn's outline Button, small, with a store icon; it opens a store's shop
  in the same tab, as the staff member, viewing and never ordering **[ACCEPTED as built, owner 2026-11-10; was PROVISIONAL: same tab]**.
  **[DECIDED by the owner, 2026-10-06] Which store:** with one store the button opens it; with two or
  more it opens a short menu (shadcn's DropdownMenu) of the stores the person may view — their own
  stores that are on, and for a Super Admin every store, an off one marked Off (access.md amendment
  64). **[DECIDED 2026-09-19] The search box (⌘K) and the notifications bell are hidden** until a
  module gives them content. **[AMENDED, owner 2026-11-18, flags-2026-11.md S7] The search (Ctrl K, ⌘K on a Mac) is built:** a header button opening shadcn's CommandDialog over the pages the person may open, from the menu already on the page; typing finds a page by its own name or its section's (owner, 2026-11-20: "Points" lists the Points pages); products and orders are a later step with Sales, one search for both; Catalog's
  products list has its own until then (catalog.md §4.4, owner 2026-10-07). The bell with Ops
  (ops.md §4.15 O1, owner 2026-11-02: in this top bar, before View Store).
- **[REPLACED by the owner, 2026-10-06] No store "worked in":** ~~the store picker remembered on the
  staff account~~. **Every screen that shows one store's data has its own store filter**, as the
  Companies list has had: the address says which store (`?store=<code>`, Companies `?store=<id>`).
  - Home (below), Settings (a store's own settings, platform.md §9.10), Company Types and Document
    Types (b2b.md amendment 30), Address Formats (already so, §3.7), Companies.
  - A filter lists the person's stores where they may do that screen's job, by store position; a
    **Super Admin also sees the stores that are off, marked Off**, to prepare them before they open
    (platform.md §1.6). One store: no filter, the screen shows it. A store outside the list is
    refused (403); the screen opens on the first store that is on when none is asked - nobody lands in an off store without choosing it (kept from the review of the foundation, 2026-10-03; confirmed by the owner, 2026-10-07).
  - Store-free screens (media, roles, staff, customers, the audit log) have none.
  - The staff account's remembered store (`current_store_id`) and its fall-back toasts are removed
    (access.md amendment 64).
- **Page frame:** a title and a one-line subtitle, with the main action at the top right.
- **The home** (`/admin`; the owner's fix list, point 6 — D11 (a), D12, 2026-10-04/05). **Home is
  the menu's first item**, and what the sidebar's header opens (above). Under the page frame: what
  waits for this person (the waiting Note and its rows, as before), then the **cards** — one per
  thing a module reports (platform.md §2.6), each shown only to someone holding its permission in the
  scope. **[DECIDED by the owner, 2026-10-06] Its store switcher** (replacing "All Stores · This
  Store", whose "This Store" was only ever the store worked in) sits in the page's action slot and
  changes **only Home's figures**: **All Stores** — offered, as before, to a reader whose reach
  covers every store for at least one card's per-store action, a Super Admin always — then each of
  the person's stores by name: a Super Admin every store, an off one marked Off; anyone else their
  own stores that are on. A person with one store and no All Stores sees no switcher. It opens on All
  Stores where offered, else the first store; the address carries the choice (`/admin?store=sa`).
  **[ACCEPTED as built, owner 2026-11-10; was PROVISIONAL: a Select, as a list of stores grows; off
  stores not offered to staff — they can see nothing there]**. The first cards: **Company
  Approvals** (b2b.md amendment 27: how many wait and who, oldest first; companies by status) and
  **Stores and System** (platform.md §9.8: stores on and off, failed jobs, storage used — each
  figure only with its own permission). The sales figures the owner asked for — products sold, money
  taken, each store's sales, products about to run out — come as cards of Sales, Catalog and
  Inventory when those modules exist; the home does not change for them — Catalog's waits for the
  owner's ideas for the home (catalog.md §4.4, owner 2026-10-07). Numbers are in Latin digits, as
  everywhere (§1.8).

### 2.3 Storefront

**[Superseded 2026-09-22]** The storefront now has a design of its own — `TouchWood Home.dc.html`,
`SysStore.dc.html` and `SysHome.dc.html` in `docs/design/v2/` — and step 4 follows it, reviewed
screen by screen as the admin's were (owner, 2026-09-22). What follows was written when there was
no storefront design and still holds for anything those files do not show:

- A header with the logo, the country (store) switch and the language switch (`/sa/ar` ↔ `/sa/en`,
  staying on the same page), and "Sign in", or the customer's name opening a menu with My Account
  and Sign Out (§1.11 #4). **Catalog's category menu and search box** sit in it on every shop page,
  put there through a small Platform list of the frame's parts (catalog.md §4.5, owner 2026-10-07);
  the cart comes with Sales.
- A small footer, holding the theme switch (§1.11, 2026-10-02).
- **The staff view** (2026-10-05; access.md §1.11): while a staff member views the shop from the
  panel, **a line under the header**, in the place and look of the shopper lines (amendment 50 —
  nothing new is built): "Staff view: you see this store as a visitor does, and can't order." with
  **Back to Admin Panel**. The person menu shows **their name**, opening **Admin Panel** and **Leave
  Staff View** (a post, last); no Sign in, no My Account. For a Super Admin, the store switch lists
  the off stores too, marked Off (access.md §1.11). **[ACCEPTED as built, owner 2026-11-10; was PROVISIONAL: the words]**
- **[DECIDED 2026-09-19] Platform's two Blade pages are rebuilt in React:** the country page at
  `brand.com/` and the placeholder store home (platform.md §3). Their tests move with them.
- **[REVISED by the owner, 2026-11-10; content.md §1.4, §1.5, §1.14]** **The store's home and the shop's frame are
  Content's**: the placeholder home gives way to Content's home page (H1). The frame becomes the design's: the
  announcement bar above the header, a sticky desktop header, on a phone a 52 px sticky header with its search row
  and a fixed bottom tab bar (Home, Explore, Cart, Favourites, My Account), and the footer per store with the theme
  switch and the newsletter box. Everything this section and §1.11 keep stays: the staff view line and menu, back to
  the panel, the shopper lines, the verify-email badge, the country and language switches, the bell. **`brand.com/`
  with no remembered store answers 302 to the base store's Arabic home** instead of the country page (handoff §4.1).

### 2.4 Customer account

Inside the storefront layout: tabs like the design's "Account & settings" (Account · Security ·
…). Which tabs, and what each holds, is section 3.

### 2.5 Sign-in pages

The design has the admin sign-in's text but no screen for it. Built from its look: a card with the
form, next to a brand panel with the design's line "One panel for catalog, orders, companies and
campaigns." and "Saudi Arabia · Egypt · United Arab Emirates". The brand panel is hidden on phones.
The same layout serves the SMS code, accepting an invitation, and password reset, for staff and
customers (the storefront's with its own text).

### 2.6 Error pages

Each area's error pages use its own layout (admin or storefront), in the page's language, with a
way back (the dashboard or the store home). They show the translated title that
`ProblemDetails` already produces, never a developer message. Stage 2b adds the missing pages
for 409, 413, 415 and 422 (platform.md §9.3).

**As built - the admin panel's (stage 5's screens, step 8; the owner's follow-ups, 2026-10-19, and
three more he accepted on 2026-10-20):**

- **Where:** `app/Http/ProblemDetails` answers a page request (not JSON) of a signed-in staff member
  with the Inertia page `Admin/Error` (`resources/js/pages/Admin/Error.tsx`) in `AdminLayout` - the
  sidebar, the trail, View Store - with the HTTP status. It does so for **403, 404, 409, 413, 415 and
  422**, whether the error is a module's `DomainError` or Laravel's own (`abort(404)`, a model not found),
  and for a visit made inside the panel or a partial reload alike (Inertia draws the page it is sent).
- **What it says:** the error's translated **title** as the page's title (as before), and under it
  **one sentence**: the error's own `….detail` - Sync's `ReadNotFound` says "This read isn't available."
  / "هذه القراءة غير متاحة." - or a rule's words when the error names one, said exactly as a form says
  it (`FormErrors::sentence`, so a field is named in words: "The kind of entry is not valid.", never
  "The kind is not valid."); when the error has none written, its status's sentence
  (`errors.page.{status}`, both languages). The message a `DomainError` carries for developers is never
  shown, debug on or off. One button goes back: **Back to Home** (`admin.error.back`), to `/admin`.
- **A page refused on permission reads as a page (owner, 2026-10-20):** a read refused by `Unauthorized`
  says "You don't have access to this page." / "ليست لديك صلاحية لفتح هذه الصفحة." (`errors.page.403`),
  not the action's "Couldn't do that: it isn't one of your jobs…". An action refused - a form sent -
  keeps the action's words, in its own screen (FormErrors) and in a JSON problem.
- **A mistyped panel address (owner, 2026-10-20):** `/admin/…` that no screen answers reaches Platform's
  last route, `PanelNotFoundController` (a fallback in Platform's `admin-routes.php`, behind the panel's
  middleware and its sign-in), and gets the panel's not-found page - "Page Not Found", Back to Home.
  Somebody signed out is sent to sign in first, as for any panel page. The sign-in pages' addresses
  (`/admin/sign-in`, `/admin/sign-in/…`) are never caught, nor anything outside `/admin` - and, since stage 5
  step 10, nor any other page read signed out (`route:list`): `/admin/password/…`, `/admin/invitation/…` and
  `/admin/email-change/…`, so a mistyped address under them is Laravel's plain not found, never a trip to
  sign in (`PanelNotFoundController::SIGNED_OUT`, a test keeps it equal to the read routes without the
  panel's sign-in). `/admin/preferences` is only ever sent (POST), so a read of it stays caught: the panel's
  not-found page, or sign in first. Anything but a
  read sent to such an address (a POST) is answered not found by Laravel's own page, as before - a second
  fallback, without the panel's middleware, so it never becomes "method not allowed".
- **Language:** the panel's, as every panel page: this browser's choice, else the person's own.
- **Only when the frame can be drawn:** the route passes the panel's page middleware and its sign-in
  (`AdminArea::PAGE`, `AdminArea::SIGNED_IN`) and the menu was shared, and the request is a read (GET or
  HEAD). Everything else keeps Laravel's own page, which shows the status's text only: the sign-in pages,
  a form sent (a refusal there is said in its own screen, FormErrors), and the statuses not listed (419,
  429, 500, 503).
- **JSON problems (owner, 2026-10-20):** an error with no sentence written says its status's sentence
  as its `detail`, never its developers' message (platform.md §7.4) - since stage 5 step 10 its own,
  `errors.json.{status}` ("Couldn't do that: …"), never the page's.
- **Words added:** `errors.http` 409, 413, 415, 422 (also the JSON problem's title for those statuses);
  `errors.page.*`; `admin.error.back`.
- **The storefront's:** built in step 9, below.
- **Tests:** `tests/Shared/Feature/PanelErrorPageTest.php` (both languages; each status's sentence, 403,
  404, 409, 413, 415 and 422; the page's 403 and the action's; a rule's words; a mistyped address signed
  in and signed out, and sent a POST; the sign-in pages' addresses; a visit inside the panel and a partial
  reload; HEAD; no developer message with debug off or on; what stays on Laravel's page);
  `tests/Shared/Feature/ProblemDetailsTest.php` (JSON's fallback sentence); Sync's not-found read and a
  field named in words in `tests/Modules/Sync/Feature/SyncScreensTest.php`, and the not-found read in
  `tests/Browser/SyncScreensTest.php`.

**As built - the shop's (stage 5's screens, step 9; the owner's follow-up of 2026-10-20), the same way:**

- **Where:** the same `app/Http/ProblemDetails` answers a page request (not JSON) in a store's shop with
  the Inertia page `Storefront/Error` (`resources/js/pages/Storefront/Error.tsx`) in `StorefrontLayout` -
  the header, the country and language switches, Catalog's menu and search box, whoever is signed in or the
  staff view - with the HTTP status. The same statuses (**403, 404, 409, 413, 415, 422**), a module's
  `DomainError` or Laravel's own, a visit made inside the shop or a full load alike.
- **What it says:** the error's own translated **title** as the page's heading when it wrote one ("Check
  the quantity prices"); otherwise, for **409, 413, 415 and 422, a shopper's** (owner, 2026-10-20;
  `errors.shop.title.{status}`) - "Something Changed" / "تغيّر شيء ما", "File Too Large" / "الملف كبير
  جدًا", "File Type Not Accepted" / "نوع الملف غير مقبول", "Check the Details" / "تحقّق من التفاصيل" -
  where the panel keeps "Conflict", "Too Large", "Unsupported" and "Invalid Request"; for 404 the status's,
  "Page Not Found". Headings are Title Case, as §1.10's writing rules write every heading. Under it **one
  sentence**: the error's own, as the panel's page says it (`FormErrors::sentence`); when it has none
  written, its status's **in a shopper's words**, not the panel's (`errors.shop.sentence.{status}`), each
  ending with the fix (§1.10; owner, 2026-10-20):

  | Status | English | Arabic |
  |---|---|---|
  | 404 | This page isn't available. Check the address, or go back to the store. | هذه الصفحة غير متاحة. تحقّق من العنوان، أو عُد إلى المتجر. |
  | 409 | Couldn't open this page: it changed while it loaded. Reload it and try again. | تعذّر فتح هذه الصفحة: تغيّرت أثناء تحميلها. أعد تحميلها وحاول مجددًا. |
  | 413 | Couldn't upload the file: it's too large. Choose a smaller file. | تعذّر رفع الملف: حجمه كبير جدًا. اختر ملفًا أصغر. |
  | 415 | Couldn't upload the file: this type isn't accepted. Choose another file. | تعذّر رفع الملف: نوعه غير مقبول. اختر ملفًا آخر. |
  | 422 | Couldn't continue: some details aren't valid. Check them and try again. | تعذّر المتابعة: بعض التفاصيل غير صالحة. تحقّق منها وحاول مجددًا. |

  **A page refused (403) says what a missing one says** (owner, 2026-10-20): the 404's title and sentence,
  "Page Not Found" and "This page isn't available. …", whatever refused it (`Unauthorized` or another
  error's own words), so a refused page can't be told from a missing one, as large sites do for private
  pages. Its HTTP status stays 403. The panel's 403 keeps "You don't have access to this page."; there are
  no shopper's 403 words. Never the developers' message, debug on or off.
  One button goes back: **Back to the Store** (`errors.shop.back`), to the store's home in the page's
  language (`/{store}/{locale}`). The page ships the frame's words (`StorefrontArea::WORDS`) and `errors`.
- **Language:** the address's (`/sa/ar/…` Arabic, right to left), as every shop page.
- **A mistyped shop address (owner, 2026-10-20):** `/{store}/{locale}/…` that no page answers reaches
  Platform's last shop route, `ShopNotFoundController` (a fallback in Platform's `routes.php`, behind the
  shop's middleware, `StorefrontArea::MIDDLEWARE`), and gets the shop's not-found page. `{store}` never
  matches a reserved path (`ReservedPaths`: `/admin`, `/build`, `/storage`, `/api`, `/up`), so the panel,
  the built assets, stored files and the API are never caught; a language not supported (`/sa/fr/…`) is
  not either. Anything but a read sent to such an address is answered not found by Laravel's own page, as
  before - a second fallback, without the shop's middleware, so it never becomes "method not allowed". A
  read of an address only a form posts to (GET `/sa/en/account/register`) is now the shop's not-found page
  rather than "method not allowed".
- **What the method fallbacks also change (found by the review of step 9; not changed, for the owner to
  review at the end):** Laravel counts a fallback as an answer for its verbs, so it no longer looks for the
  address under another verb. On a page that exists under `/{store}/{locale}/…` or `/admin/…`:
  - **POST or PUT to a page that only reads** (PUT `/sa/en/sign-in`, POST `/admin/audit`) is answered **404,
    not 405**;
  - **OPTIONS to such a page** (`/admin/audit`) is answered **404, not 200 with `Allow`**;
  - and **a verb Laravel does not route** (outside `Router::$verbs`, such as TRACE) sent to a mistyped
    address is answered **405**, its `Allow` naming every verb, where it was 404.

  The store's home itself (`/sa/en`, no segment after the language) is outside the shop's fallbacks and keeps
  405 for a POST and 200 with `Allow: GET,HEAD` for OPTIONS. Checked by sending each request on 2026-10-20.
- **Only when the frame can be drawn:** the route passes the shop's store, shop and page middleware
  (`StorefrontArea::STORE`, `SHOP`, `PAGE`), the address named a store this request may see (the store
  ResolveStore leaves on the request, `StorefrontArea::RESOLVED_STORE`), both halves of the shop's data were
  shared, and the request is a read (GET or HEAD). Everything else keeps Laravel's own page: **an unknown
  store, and a switched-off one** to anybody but a staff viewer (nobody learns it exists, platform.md §1.6),
  the country page, a form sent, and the statuses not listed.
- **Unchanged:** JSON (a problem document, its fallback sentence its own `errors.json.{status}` since stage 5
  step 10, platform.md §7.4); every shop page that is there.
- **One not-found sentence in the shop (owner, 2026-10-20):** Catalog's own not-found shop page for a
  product, category or brand that is not there (`Catalog/Storefront/NotFound`, catalog.md §4.5) keeps its
  page, title and button, and says the same sentence from the same key, `errors.shop.sentence.404` - "This
  page isn't available. Check the address, or go back to the store." - in place of its own "This page is not in this store."
  (`catalog::shop.not_found.text`, removed); its page ships `errors` for it.
- **Words added:** `errors.shop.back`, `errors.shop.title.*` (409, 413, 415, 422), `errors.shop.sentence.*`,
  both languages.
- **Tests:** `tests/Shared/Feature/ShopErrorPageTest.php` (a mistyped address and `abort(404)` in both
  languages, with the frame's words and the way back; each status's sentence in both languages; a rule's
  words; an Inertia visit and HEAD; no developer message with debug off or on; a form sent, a POST and a
  DELETE to a mistyped address; JSON; an unknown and a switched-off store; the reserved paths; the pages
  that are there; a signed-in customer, with the name, the account's list and the lines; a Super Admin's
  staff view of a switched-off store, the store marked off); the browser check in `tests/Browser/StorefrontFrameTest.php` (English, then Arabic right
  to left, and Back to the Store).

### 2.7 What the design shows that the system does differently

The owner's direction, 2026-09-19: the design is look and behaviour only.

| In the design | In the system | Rule |
|---|---|---|
| "Keep me signed in" on the staff sign-in | Not offered: staff sessions end after 30 minutes idle and 12 hours at most | access.md §1.8 |
| A two-factor on/off switch | No switch: every staff member has a second step - an SMS code or, since amendment 91 (owner, 2026-10-31), a code from an authenticator app, as the Super Admins' setting says | access.md §1.8, amendment 91 |
| Amounts in Arabic written "SAR" | The sign where one is set, else the letters in the page's language (ر.س) | platform.md §5.1 |
| Every menu item and all three stores shown | Only what the person may do, and only their stores | handoff §14 |
| Digits mixed on Arabic pages | Latin (0–9) everywhere (owner, 2026-10-06) | §1.8 |
| Out-of-scope entries (cashback, wallet top-ups, profit report, tickets, warehouse pickup…) | Not built, and not listed as "coming soon" either | handoff §14, §16 |

---

## 3 · Screens

Written group by group with the owner. For each screen: the page's URL (a `GET` route added in this
stage), the endpoint its form posts to, what it shows, and its states. Screens the design does not
show are derived from its look (§2.1) and reviewed here by the owner.

Refusals are the owning module's errors, shown as §2.1 says; a screen never invents its own
wording for them.

### 3.1 Admin sign-in and emailed links

Access §1.4, §1.6, §1.8, §4.4. The endpoints are Access's (amendment 12), built in its step 3b; the
route names below are those of that work in progress and are rechecked when it merges. Every page
here uses the sign-in layout (§2.5). A staff member already signed in who opens one of them goes
to the dashboard.

- **[DECIDED 2026-09-19] After signing in, always the dashboard**, as Access's endpoints do today,
  including after a session timeout.
- **[DECIDED 2026-09-19] Language before anyone is signed in:** the display cookie if the browser
  has one (§2.2), otherwise **Arabic**, with the ع / EN toggle on the page. The invitation pages (A6,
  A7) use the communication language the admin chose for that person.

| # | Screen | Page | Posts to | Shows |
|---|---|---|---|---|
| A1 | Sign in | `/admin/sign-in` | `access.staff.sign-in` | Work email, password, "Forgot password?". No "keep me signed in" (§2.7). |
| A2 | New phone | `/admin/sign-in/phone` | `access.staff.sign-in.phone` | Only after a correct password, for an account with no phone (a Super Admin whose phone was reset by console, access.md §1.6). A phone number with its country code. |
| A3 | SMS code | `/admin/sign-in/code` | `access.staff.sign-in.code`; resend: `access.staff.sign-in.resend` | "Code sent to •••••••180": **[DECIDED 2026-09-19]** the last 3 digits of the number, passed masked by Access (§4). One box per digit (the length is a setting, 4–8, Access amendment 22); "Trust this browser for 12 hours" (the number of hours from the setting; Access amendment 61); "Resend code", disabled with a countdown until a resend is allowed. |
| A4 | Forgot password | `/admin/password/forgot` | `access.staff.password.forgot` | Email. The answer is always the same, whether or not the account exists. |
| A5 | New password | `/admin/password/reset/{token}` | `access.staff.password.reset` | New password and its confirmation, with the rule in words (at least 12 characters, from the setting). Afterwards: the sign-in page, where the SMS code is still asked. |
| A6 | Accept invitation | `/admin/invitation/{token}` | `access.staff.invitation.accept` | The person's name and email (read only), a password and its confirmation, and the phone the admin entered, which they may correct (Access amendment 15). |
| A7 | Invitation code | `/admin/invitation/{token}/code` | `access.staff.invitation.confirm` | The code, as on A3. Afterwards: signed in, on the dashboard. |
| A8 | Confirm new email | `/admin/email-change/{token}` | `access.staff.email-change.confirm` | The new address and a "Confirm" button. Afterwards: the sign-in page. |
| A9 | Sign out | In the sidebar's person block | `access.staff.sign-out` | Afterwards: the sign-in page, "You signed out." |

- **A2, A3 and A7 open only in their place in the flow** (after a correct password; after A6). Opened
  any other way, they send the person back to A1 or A6.
- **Opening a link never changes anything.** A6, A7 and A8 act only when the person presses the
  button: mail scanners open links on their own.
- **A dead link** (expired, already used, or replaced by a newer one) shows one page: the link no
  longer works, and what to do — ask an admin for a new invitation, or request a new reset link.
- **A3's refusals:** a wrong code (the code dies after the allowed wrong tries), an expired code,
  and the hourly limit (3 an hour, Access amendment 28), each with Access's own message.
- **The person block** (the design's name, role and avatar at the bottom of the sidebar) opens a
  small menu: "Account & settings" and "Sign out". The design has no such menu.
- **Session ended** (30 minutes idle or 12 hours): the next click shows A1 with a message that the
  session ended.

### 3.2 My account (staff)

`/admin/account`, from the person block's menu (§3.1). The design's "Account & settings", with its
three tabs. Every staff member has it (`access.own_account.update`, automatic). What each tab
edits is what Access already allows (`UpdateOwnStaffProfile`, `ChangeOwnStaffPhone`,
`ChangeOwnStaffPassword`, notification preferences; access.md §1.4, §3.2).

| # | Tab | Shows and edits |
|---|---|---|
| B1 | Account | Picture; first and last name, job title, date of birth, country, address; the **communication language** (emails and SMS codes, Access amendment 16), labelled so it is not confused with the display toggle. The email is read only, its locked Change Email saying "Ask an admin to change it"; a Super Admin instead has "Change email", which sends a link to the new address (Access amendment 17) and shows the change as pending until it is used. |
| B2 | Account → phone | The phone, with "Change": a dialog asks for the **current password** (R2) and the new number, sends a code to it, and takes the code. The old number stays in use until the new one is confirmed (access.md §1.4). A wrong password is counted like a wrong one at sign-in, so the dialog shows the lockout message too. |
| B3 | Security | Change password: current, new, confirmation, with the rule in words. Afterwards: "Every other session was signed out." (Access's message). The authenticator app (access.md amendment 91, owner 2026-10-31): its state, the sign-in method when both are on, Change App, New Recovery Codes and Remove App (each after the password); it replaces "no two-factor switch" (§2.7). |
| B4 | Notifications | For each topic — new orders, company applications, low stock, campaign expiry — an email switch and an in-panel switch (access.md §1.4). **[DECIDED 2026-09-19]** Each switch saves as it is flipped, with a small "Saved" toast. |

- What a change ends is Access's rule, not the screen's (a new password or phone ends every trusted
  browser, access.md §1.8); the screens only show Access's result.
- A Super Admin's phone changes here too, confirmed by a code (access.md §1.6).
- **[DECIDED 2026-09-19] The picture is uploaded through a new Platform contract method**: a module
  uploads a file for its own use, and Platform checks that module's permission for the change —
  here `access.own_account.update`. `PlatformApi` has no upload method today, so every staff member
  without `platform.media.upload` could not set a picture. B2B needs the same method for company
  documents in stage 3. A Platform amendment, built in this stage (§4).
- **[DECIDED 2026-09-19] No list of active sessions** (the design shows one). A new password already
  ends every other session. If it is wanted later, it is an Access change.

### 3.3 Staff

access.md §1.4, §1.5, §3.2. Everything here is shown only to someone allowed to do it: the list to
`access.staff.view`, each action to its own permission, and only for people the viewer's stores
cover (access.md §1.5, amendments 9 and 11). A Super Admin sees and manages everyone, and no admin
manages another admin or themselves.

| # | Screen | Page | Shows |
|---|---|---|---|
| C1 | Staff | `/admin/staff` | The design's list — picture, name, email, role — **grouped by store, with a "Centralized" section** for people working in two or more stores (access.md §1.5). **[DECIDED 2026-09-19]** In place of the design's "last seen": the status (Active, Invited, Disabled) and the date they were invited or joined; nothing new is written on ordinary page loads. Filters by status, and a search by name or email. "Invite member" appears with `access.staff.invite` (which also needs `access.staff.assign_role` in the new person's stores, Access amendment 23). **Admins are a separate short section** above the rest, showing a **name and a role only** — no picture, email, status or date — for anyone but a Super Admin (R1). The list is ordered **by name** for such a reader, because ordering by the joining date would give an admin's away. |
| C2 | One staff member | `/admin/staff/{id}` | Profile, status, communication language; their role, what it allows, their stores and each action's custom stores; the actions they may be given, each as a button. |
| C3 | Invite | `/admin/staff/invite` | **[DECIDED 2026-09-19] Three steps** with a progress line — profile, then role, then stores — sent at the end. The profile is what Access requires (email, first and last name, job title, date of birth, country, phone, communication language; address and picture optional — amendment 15). Leaving before the last step sends nothing. |
| C4 | Edit profile | On C2 | The same fields, except the email and the role. Changing the phone also needs every action of the person's role (Access amendment 26). |
| C5 | Change email | On C2 | The new address; the change happens when the link sent there is used (Access amendment 17). Someone who never accepted their invitation gets a new invitation at the new address instead (amendment 25). |
| C6 | Role and stores | On C2 | Access's screen (§1.5, amendment 59), top to bottom: the role (a saved role's card, or one edited into theirs), its actions by business area, **Where It Reaches** (every store, or the ones ticked), then each per-store action's stores — **All Selected Stores** or **Custom**, ticked among the reach's stores only — **shown only for a reach of two or more stores or every store**. A smaller reach cuts every custom choice to it and says so on the action before saving; a custom choice left empty stops the save, naming the action. Store-free actions take no store choice (amendment 4). Actions the admin does not hold cannot be ticked. Saving an edited saved role here makes it that person's **personal role**. The invitation (C3) uses the same parts in the same order across its steps 2 and 3. |
| C7 | Disable / Enable | On C2 | Disabling ends their sessions and trusted browsers at once (Access). Enabling someone with no role asks for the role in the same step (amendment 27) — a case a revoke no longer creates, since revoking a Super Admin closes the account outright (R3). |
| C8 | Invitation | On C2, while `INVITED` | Resend (a new link; the old one dies) or cancel. Resending also needs every action of their role (amendment 26). |
| C9 | ~~Refresh permissions~~ | — | Removed (Access amendment 59): every change already rebuilds the cached permissions in its own transaction; after a hand edit of the database, `php artisan cache:clear` (which empties the whole cache, rate limits included). |

- **Refusals are Access's**: `PermissionEscalation`, `AdminOnlyPermission`, `SuperAdminOnly`,
  `StaffEmailInUse`, `InvalidStaffStatus` (amendment 21), each shown as §2.1 says.
- **A Super Admin** appears in the list as one, and shows no management buttons at all: they are
  created and removed only by console command (access.md §1.6).

### 3.4 Roles

access.md §1.5, §3.2 (`ListRoles`, `ViewRole`, `RoleEditorPermissions`, `CreateRole`, `CloneRole`,
`UpdateRole`, `DeleteRole`). The design's "Employee permissions". Seen by
someone with `access.role.manage` or `access.staff.assign_role`; `access.role.manage` is store-free
(amendment 4). **Only a Super Admin** creates, clones, edits or deletes an **admin** role; admins
see admin roles in the list but cannot open them for editing (amendment 9 and the step 2 round).

| # | Screen | Page | Shows |
|---|---|---|---|
| D1 | Roles | `/admin/roles` | Saved roles with their name in the display language, their level (admin or staff), and how many hold each. "New role" and, on a row, "Clone". Personal roles never appear here (access.md §1.5). |
| D2 | One role | `/admin/roles/{id}` | Its actions, and its holders — only those the viewer manages, plus the total count (amendment 8). Buttons: edit, clone, delete. |
| D3 | New / edit role | `/admin/roles/new`, `/admin/roles/{id}/edit` | The name in Arabic and English (each unique among saved roles, ignoring case — amendment 7), the level, and the actions: everything the author holds, with the rest not offered. At least one action (amendment 7). Store-free actions are marked as such; stores are not part of a role, they are chosen per staff member (§3.3 C6). |
| D4 | Delete a role | On D2 | If anyone holds it, a saved role of the same level must be picked as the replacement, and every holder moves to it (amendment 7). Without one the delete is refused, listing the holders. |
| D5 | ~~Refresh~~ | — | Removed with C9 (Access amendment 59). |

- **[DECIDED 2026-09-19] Actions are grouped by business area** on every screen that lists them
  (D3 and §3.3 C6): "Products", "Pricing and campaigns", "Sales", "Company approvals", "Staff",
  "Configuration" — the design's groups, which handoff §14 also names. **[DECIDED by the owner,
  2026-11-10, round 3 #10: "keep"]** every screen stays in its area and five areas take the design's
  shorter word, in the menu and here alike: Catalog and variants → Products (المنتجات), Orders and
  fulfilment → Sales (المبيعات), Store settings and tax → Configuration (الإعدادات), Staff and
  permissions → Staff (طاقم العمل), Media library → Library (المكتبة: owner, 2026-11-10, P8 in
  docs/handoff/content-rounds.md). Each permission therefore carries a group, named in Arabic and
  English, when its module declares it: a change to the permission catalog and to Platform's own
  list, listed in §4. Modules built later pick a group for each permission they declare.
  **[DECIDED 2026-09-29]** A **System** area joins them, for the running of the system — first the
  failed jobs (E7) — with its own section in the menu.
  **[DECIDED 2026-10-07, built 2026-10-10]** A **Points** area joins them for Loyalty's jobs
  (loyalty.md §3, access.md amendment 66), with its own section in the menu (platform.md §9.4).
  **[DECIDED 2026-10-17, built 2026-10-17]** A **Marketing** area joins them for Promotions' jobs
  (promotions.md §3, access.md amendment 69), with its own section in the menu (platform.md §9.4).
  **[DECIDED 2026-10-18, built 2026-10-19]** A **Support** area joins them for Feedback's staff jobs
  (feedback.md §3, access.md amendment 73), with its own section in the menu (platform.md §9.4).
  **[DECIDED by the owner, 2026-10-06] Select All per area:** where actions are ticked (D3, C6, the
  invitation's step 2), each area's header carries a checkbox that ticks every action of the area
  the author may give, or clears them. **[DECIDED by the owner, 2026-10-07]** It has shadcn's two
  states only: ticked when every one of them is ticked, empty otherwise - so with 2 of 6 ticked it
  is empty, and pressing it ticks all 6; pressed when ticked, it clears them. An action that is
  locked (not grantable, or above the role's level) is left as it is. There is no Select All across
  every area.
- **[DECIDED 2026-09-19] The design's "Permissions by role" table is kept**, on D1: groups down the
  side, saved roles across the top, scrolling sideways as roles are added — **[2026-10-02, owner]
  as a plain table: the area its own column, nothing sticky** (§1.11 #5).
- A role's Arabic and English names are both asked for on one screen, whichever language the panel
  is being read in.
- Editing a saved role changes it for everyone holding it; the screen says so before saving, with
  the number of holders.

### 3.5 Platform's admin screens

platform.md §1 and §3. These are the "view" use cases Platform left until Access and the frontend
existed (platform.md §3, §9.2 #19). Each screen shows only the stores in the person's scope.

| # | Screen | Page | Shows |
|---|---|---|---|
| E1 | Stores | `/admin/stores` | The design's card per store: name, currency, tax rate, timezone. `platform.store.view`. **Add Store**, for a Super Admin (`platform.store.create`; platform.md §9.7 #3, #4, owner 2026-10-06): one form for everything a store is — code, both names, the country (choosing one with a single time zone fills it), tax, time zone, position — and its currency, picked from the currencies no store uses or made in the same form ("New Currency…", the only way when none is free; `platform.currency.create` too). The store is added switched off. |
| E2 | Edit a store | On E1 | Name in both languages, tax rate as a percentage (kept as basis points, platform.md §1.1), timezone, position. The code, country and currency are shown but cannot be changed — they are immutable. `platform.store.update`, that store. |
| E3 | Currencies | `/admin/currencies` | **[DECIDED 2026-09-19]** Currencies are created and edited **in the panel**, by a Super Admin only (reserved permissions, platform.md §3): name and abbreviation in both languages, the sign, and the exponent — which is locked once any store uses the currency (platform.md §1.2). The sign field shows the sign as the site's font draws it, so a sign the font cannot draw is seen before it is saved (platform.md §5.1). **Each card names the stores using it** — "Used by Saudi Arabia, Egypt", an off store marked Off — or says "No store yet"; numbers in its sentences are in Latin digits (§1.8). A currency no store uses can be deleted: **Delete Currency…**, confirmed in Geist's Destructive Action Modal by typing the code (platform.md §9.7, owner 2026-10-04). |
| E4 | Settings | `/admin/settings` | Every declared setting the person may change, grouped by the module that declares it, each with the input its type asks for and its default shown. Store settings apply to the store chosen in the page's own store filter (§2.2; a Super Admin's off stores marked Off, platform.md §9.10); global keys need All stores (Access amendment 5). A setting marked sensitive never shows its value (platform.md §1.3). Each setting's permission comes from its own definition, and a row a person may not change is not shown to them. Access's settings sit in **one Access section** (owner, 2026-09-22) although they carry two permissions: a store's own settings are ordinary, the staff sign-in and security numbers are admin-only (R4). A module may put **one line at the top of its section** (platform.md §1.3): the Companies section says whether bank transfer is on or temporarily off (b2b.md amendment 13(c)). A setting whose default is empty — "not set yet" — shows no default under its box: there is no value in force to name (owner, 2026-09-29). |
| E5 | Media library | `/admin/media` | **[DECIDED 2026-09-19]** The design's table, with a switch to a grid of thumbnails. The table: file, type, size, used in, uploaded. Plus the state of an image's variants (pending, ready, failed), upload (`platform.media.upload`), alt text (`platform.media.update`) — **in a dialog** with Cancel and Save Description (§1.11 #9, 2026-10-02), retry (a failed image, or one pending for 15 minutes), and delete (`platform.media.delete`), which first shows where the file is used and refuses when a use blocks it (platform.md §1.4). Paged by keyset, newest first. |
| E6 | Audit log | `/admin/audit` | **[DECIDED 2026-09-19]** Built in this stage. Who changed what and when: time, actor, action, subject, source, and the staff member's IP where there is one. Entries for the stores in scope; entries belonging to no store need All stores. Personal fields show only as "changed", never their values (platform.md §1.5). Filters: date range, actor, action, source. `platform.audit.view`. |
| E7 | Failed jobs | `/admin/failed-jobs` | **[DECIDED 2026-09-29]** The queue's failed work, oldest first: what the job was in its module's words (its technical name when none), when it failed, the tries it was allowed (Laravel keeps those, not the tries made — owner, 2026-09-29), the error's first line. Opening one shows the whole error and its queue. Fifty at a time, with "Show more". **Retry** puts it back on its queue and off the list — offered only for a job that failed on the database queue; **Delete** removes it unrun, after a confirmation. One at a time, no bulk. Kept until handled. In the **System** section of the menu, with the number waiting beside it, and a dot on its icon while the sidebar is collapsed; the admin home says so while any waits. `platform.jobs.manage`, admin-only (platform.md §3). |

- **[REPLACED by the owner, 2026-10-06]** ~~No store is created here: opening a country stays a
  console command~~ — a Super Admin adds a store on E1 (Add Store, above). It is still created
  complete, in one step, and can never exist half-configured (platform.md §1.1, §9.7 #3); the console
  command stays as well.

### 3.6 Storefront and the customer's account

access.md §1.1, §1.2, §1.3, §1.8, §1.9, §1.10, §3.1; platform.md §3. Every page sits under the
store and language (`/sa/ar/...`).

| # | Screen | Page | Shows |
|---|---|---|---|
| F1 | Choose a country | `/` | The three stores. The choice is remembered for a year; a visitor with the cookie is sent straight to their store (platform.md §3). Rebuilt in React (§2.3). |
| F2 | Store home | `/{store}/{lang}` | The placeholder with the store's name, until Content builds the real one (platform.md §3). |
| F3 | Register | `/{store}/{lang}/register` | First **individual or company** — it can never change later (access.md §1.1). Then email, password, first and last name, and accepting the terms, whose version is recorded. A company account is registered the same way and told that its company details and documents come next; until B2B exists it can sign in but cannot order (access.md §1.1). ~~When B2B exists, the two parts are one wizard.~~ **Two pages** (b2b.md amendment 14(b), 2026-09-29): a company account goes to F4 as anyone does, and applies on F11. |
| F4 | Verify your email | `/{store}/{lang}/verify-email` and the link `…/verify-email/{token}` | What to do next, and "send it again" (limited). The link is good for 24 hours. Until it is used the customer can browse and build a cart, but not order. |
| F5 | Sign in | `/{store}/{lang}/sign-in` | Email, password, "keep me signed in" (30 days — customers do have this, access.md §1.8) and "forgot password". Afterwards: the store they last used (access.md §1.1). A blocked account is told so after the right password; a pending deletion is cancelled by signing in, and the page says so (access.md §1.10). |
| F6 | Forgot / new password | `…/password/forgot`, `…/password/reset/{token}` | As the admin's (§3.1 A4, A5), with the customer's own rule (at least 8 characters). |
| F7 | Phone | In the account | Add the first number, or change it: a code goes to the number, and the old one stays in use until the new one is confirmed (access.md §1.3). While there is no verified phone, the account pages show what is still missing before ordering. |
| F8 | My account | `/{store}/{lang}/account` | Tabs like the admin's: profile (names, language), security (password), phone, addresses, and closing the account. |
| F9 | Addresses | In the account | Grouped by store, one default in each. Adding one asks the **country first** (only our stores' countries), then that store's fields: administrative area, city, district, street and building are required, the rest optional, with the map pin either both coordinates or neither (access.md §1.9). **[DECIDED 2026-09-19] No map in this stage:** the pin is simply left empty, because a map needs a paid maps provider that is not chosen. The written fields are what the courier receives. A store with no format yet refuses addresses with a clear message. Opened with `return` naming a page registered for the account (access.md amendment 51), saving an address lands the customer back on that page; making one the default or deleting one keeps `return` on the tab (amendment 52). |
| F10 | Close my account | In the account | Confirmed with the password. It says plainly: the account is locked at once and anonymized after 14 days, and signing in during those days cancels it (access.md §1.10). Confirming **signs them out of every device at once** (R5), so the screen they land on is the **store home, as a visitor**, with a message giving the deletion date and saying that signing in before then cancels it. There is no cancel button on the account pages: they cannot reach them. |
| F11 | Company | `/{store}/{lang}/account/company`, a **Company** entry in the account's pages | B2B's, for company accounts only (b2b.md §4.5, amendment 14): the design's company page — a status box, the form that saves itself (each field yellow, saving, green or red, amendment 16(a)) or what was sent, every application sent with its reference, the address picked from the saved addresses, and a side column with the application's lifecycle alone (amendment 16). |
| F12 | The company line | Under the header, on every shop page | B2B's (b2b.md §4.4, amendment 14(c)): for a company account that cannot order, one line saying why, linking to F11; nothing once approved. |

- The email address is never editable (access.md §1.1); the screen says so.
- An account's home store is the store it registered in and never changes; the customer may shop
  in any store (access.md §1.1).

#### F9 on Platform's places — the address form (stage 7's screens, part 2) — **[ACCEPTED by the owner, 2026-10-29]**

**Written 2026-10-29** by the screens session, on stage 7 step 2's backend (PR #265, access.md amendment
76 (a)–(k), as built) and Platform's places (platform.md §4.3, PR #268). Each pick marked **(Q n)** waits on
§8.4's question n — **answered 2026-10-29: every question (a)**. It must merge before the KSA and Egypt lists are seeded (the backend session holds the
seed PR until then).

**What changes, and what does not.** F9 stays where it is (the account's Addresses tab), grouped by store,
with its limit of 10 per store, Usual Address, Edit, Delete, and `return` (amendments 51, 52). The form keeps
its name and recipient boxes (no phone: access.md amendment 89) and the store format's own fields, each checking itself as typed. Three
things are new:

1. **A Country picker** (Q1, Q2, Q3). A new address starts on the store's own country. The list is
   Platform's address countries in use (76(b)), sorted as the page's language sorts, the store's own first,
   searchable in both languages — the shared `CountryCombobox`.
   - A country **another of our stores ships to** (Egypt in the KSA store) stays in the list, out of reach,
     with "Served by our :store store" and a link to that store's group on this same tab, where the
     address can be added — every store's addresses are on this tab (Q2). The server refuses it
     anyway (`AddressCountryServedByAnotherStore`, 76(k)); if that refusal comes back (a store's countries
     changed meanwhile), the form's error says the same words, with the same link.
   - A country **no store ships to** (Qatar in the KSA store): picked and saved as any other (Q3).
   - Changing the country clears the region, city and district, picked or typed.
2. **The region, city and district pickers**, where the country has a place list (76(d)), in that order,
   drawn in the place of the format's `administrative_area`, `city` and `district` fields and with their
   labels (Q6):
   - each one a searchable list — shadcn's Combobox (a Popover holding a Command), searchable in both
     languages, names in the page's language (Q4);
   - the **city** picker is out of reach until a region is picked ("Pick the region first"), the
     **district** picker until a city is (Geist's disabled-with-reason);
   - **"Other"** is the city list's last item — and the district list's (Q5) — and shows a box to type the
     name in, required as the format says. An "Other" city has no district list, so its district is typed;
   - a picked city **with no district list**: the district is typed, as today (76(d)); likewise a picked
     region **with no city listed** (a country listed to its top level only): the city is typed (found in
     building, 2026-10-29);
   - changing a region clears the city and district; changing a city clears the district;
   - the lists arrive as they are needed (Q7): the countries, which store serves each, and the store's own
     country's regions when **Add or Edit is pressed** (the owner, 2026-10-29: only what is shown, when it is
     shown; the page itself carries none of it); another country's regions when it is picked; a region's
     cities when it is picked; a city's districts when it is picked. The form shows its spinner while it
     loads, each list opens with its spinner while it loads, and a failed load says so with Try Again.
3. **A country with no place list** (76(d), R4): the three fields are typed boxes, exactly as today.

**Saving** sends `country`, `region_id`, `city_id`, `district_id` (empty where typed) beside the fields and
the page's language (76(e)). The names of the picked places are filled in by the server, in the page's
language — the form does not send them.

**Editing an address**:
- a picked address opens with its country and places picked — **the names in the language it was saved
  in, until the customer changes a pick** (Q8);
- a place **retired since** (76(i)) stays picked and is marked **No longer listed**; the address saves as
  it is while that pick is left alone; once changed, the retired place is not in the list to go back to
  (Q9);
- a **typed** address in a country that has a list now (76(j); "Incomplete" on its row): it opens with the
  pickers empty and, under each one, **"You wrote: :text"** — what the address had — so the customer can find
  it in the list (Q10). The row's Incomplete note says why: "Pick this address's region and city from the
  list before you order" (Q10).

**The address book** (Q11): each address's country is the last line of its printed address already (76(h)),
so the rows do not change. The tab's hint stops saying "in each country": "We deliver to the Usual Address
in each store unless you pick another." A store's group heading stays its name.

**Staff's Address Formats page** (Q12): a Note above the fields — "Where a country has a place list
(Countries and Places), the customer picks the region, city and district from it; these three fields must
stay in the format." — and the three keys cannot be removed there (for the backend session, below).

**What every part keeps** — Geist's rules on shadcn's code (§1.11), nothing built that either has, every box
checking itself as typed, digits made Latin, both languages and right-to-left, a phone's width with nothing
scrolling sideways, focus to the form when it opens and to the field a refusal names, each refusal in its own
words (`lang/{ar,en}/errors.php`, 76(k)'s already worded). The storefront budget (8 queries, §5) for the
Addresses tab, and **1 query** for each list read.

**What the screen needs from the backend** — none new in the Application layer; all in Access's Presentation,
built by this session (Q13):
- `AddressRow` gains `countryCode`, `regionId`, `cityId`, `districtId` and each picked place's name and
  retired mark (from `AddressDto` and `PlatformApi::place`), so Edit opens picked;
- `AddressBookStore` gains only the store's own country code; the countries offered
  (`PlatformApi::addressCountries`, each with `hasPlaces` and the store that ships to it, from
  `countryStore`) and the own country's regions come from `GET /{store}/{lang}/account/address-form?book=sa`
  (`AddressFormData`), read when the form opens (the owner, 2026-10-29);
- one storefront read for the lists, signed-in customers only, throttled as the account's other reads:
  `GET /{store}/{lang}/account/places?country=SA` (regions), `?region=…` (cities), `?city=…` (districts),
  each place `{id, name in both languages}` — from `PlatformApi::regions`, `cities`, `districts`;
- `saveAddress` passes `country`, `region_id`, `city_id`, `district_id` to `SaveAddress`.

**Settled by the backend session (Q12, the owner, 2026-10-29):** a store's format must keep
`administrative_area`, `city` and `district`, each taking at least 100 characters; saving one without them is
refused as `access.address_format_needs_places` (its `missing` names the keys), nothing saved. The Address
Formats page may stop it before saving.

**Tests**: feature — the tab's props (the picked address's places), the form read (countries, the own
country's regions) and its query count,
each list read and its query count, the save with picks, "Other", a typed country, the served-elsewhere
refusal with its link, a retired pick kept, a wrong pair (a city of another region) refused in its words;
browser — pick region, city, district; Other; change the region and see the city cleared; edit an
incomplete address and see "You wrote"; a phone's width.

### 3.7 Customers, seen by staff

access.md §3.3. Staff see the customers of their own stores — those whose home store is one of
theirs — and a Super Admin sees everyone.

| # | Screen | Page | Shows |
|---|---|---|---|
| G1 | Customers | `/admin/customers` | The design's table, with the columns this stage can fill: name, email, individual or company, whether the email and phone are verified, home store, registered on, and status (active, blocked, deletion pending). The design's order count and lifetime spend come with Sales, in stage 6. Filters by type and status, and a search by name, email or phone. `access.customer.view`. |
| G2 | One customer | `/admin/customers/{id}` | Their profile, verification, addresses per store, and status. Actions, all **admin-only** (R6) and each shown only to someone who holds it: block or unblock with a reason (`access.customer.block`), starting the same 14-day deletion at the customer's request, and **cancelling a pending one** with a reason — for a customer who cannot sign in to cancel it themselves (`access.customer.delete`). |

- **[DECIDED 2026-09-19] The store address format has its own editor** (`access.address_format.update`,
  access.md §1.9): a store's fields with their labels in both languages, which are required, their
  order and the display template. It is built in this stage rather than seeded once.
- **Access's own numbers** — lockout, code and session settings (access.md §3.3
  `UpdateAccessSettings`) — are settings, so they appear on the settings screen (§3.5 E4) under
  Access, with the ranges Access allows (amendment 22). They are not a screen of their own.
- A customer is never edited by staff beyond blocking and deletion: their profile is their own.

---

## 4 · New backend endpoints and what other modules must change

### 4.1 Where this stage's code lives

Screens are React files under `resources/js/pages/{Module}/` (§1.2). Everything else belongs to the
module that owns the data: its `Presentation/Http/Controller` (the page and the form endpoints), its
`Presentation/Http/Request` (shape and type validation) and its `Presentation/Http/Resource` (the
page's data as a `spatie/laravel-data` class, §1.6). This stage adds no module and no domain code.

- **Every page is one `GET` route** named `{module}.{area}.{screen}`, in the module's own
  `routes.php`, inside the admin group (`UseAdminSession`, `web`, `IdentifyStaff`, and
  `RequireStaff` for anything behind the sign-in) or the storefront group (`{store}/{locale}`).
- **Every form posts to a `POST` route** that calls one Application handler and answers with a
  redirect (Access amendment 12), as Access's sign-in endpoints already do.
- **A controller checks nothing itself**: the handler asserts the permission (handoff §19). A page
  that must not appear at all for someone without the permission asks the module's read model,
  which answers for the person's own stores, and shows the error page when there is nothing.
- **Listings use read models** (`Application/Query`), never Eloquent (`docs/STRUCTURE.md`), and the
  keyset paging Platform already indexes for (platform.md §5.4).

### 4.2 Endpoints by group

| Group | Pages | Form endpoints |
|---|---|---|
| §3.1 admin sign-in | 8 pages for A1–A8 | Already built in Access step 3b |
| §3.2 my account | `/admin/account` | Own profile, phone (request code, confirm), password, each notification switch, own email for a Super Admin |
| §3.3 staff | list, one person, invite | Invite, update profile, change email, change role and stores, disable, enable, resend and cancel invitation |
| §3.4 roles | list, one role, new, edit | Create, clone, update, delete with a replacement |
| §3.5 Platform | stores, currencies, settings, media, audit | Create and update store, create, update and delete currency, update setting, upload media, update alt text, delete media, retry variants |
| §3.6 storefront | country page, home, register, verify, sign in, password, account, addresses | Register, resend verification, sign in, sign out, password reset, request and confirm a phone code, update profile, save, delete and default an address, ask for deletion |

Each one calls the use case of the same name in access.md §3 or platform.md §3. Where a use case is
missing, it is listed below.

### 4.3 What other modules must change — each needs the owner's agreement

| # | Module | Change | Why |
|---|---|---|---|
| P1 | Platform | A contract method by which a module uploads a file **for its own use**, with Platform checking that module's permission for the change | A staff member without `platform.media.upload` cannot set their own picture (§3.2); B2B needs the same for company documents in stage 3. **[DECIDED 2026-09-19]** |
| P2 | Platform + Access | Every declared permission carries a **group** (business area), named in Arabic and English | The role editor and the comparison table group actions the way staff think, as the design and handoff §14 do (§3.4). **[DECIDED 2026-09-19]** |
| P3 | Access | The staff account remembers **which store the person is working in**, with the fallback rule of §2.2 | The admin has no store in its URLs (§2.2). **[DECIDED 2026-09-19]** |
| P4 | Access | The sign-in code page receives the **masked phone** (last 3 digits) | §3.1 A3. **[DECIDED 2026-09-19]** |
| P5 | Access → `app/Http` | Turning a business error into a message on the form (Access's `FormErrors`) moves to `app/Http`, beside `ProblemDetails` | Platform's admin screens answer forms the same way (§1.7), and this is framework glue, so the Shared kernel keeps its class limit. **[DECIDED 2026-09-19]** |
| P6 | Platform | An **admin menu registry**: each module, Platform included, declares its menu entries with the permission each needs | The menu is built from what the person may do, and grows module by module; "coming soon" entries are shown to Super Admins (§2.2). **[DECIDED 2026-09-22]** Platform keeps it, like the permission catalog and the settings registry; filtering asks the Shared `Authorizer`, so Platform never reaches into Access (R8). |
| P7 | Access | ~~Read models for the customer screens~~ | **Done** in Access step 6: `ListCustomers`, `ViewCustomer`, `ListStaff`, `ViewStaff` (R7) |

---

## 5 · Performance budgets

Handoff §5.4: "the five-second page is the enemy", and a CI test that fails the build on query count
is "the single highest-value guard in the project". The owner left these numbers to me on
2026-09-19; they are a starting point to confirm before the build.

| What | Budget | How it is checked |
|---|---|---|
| Queries, storefront page | **8** | A feature test per page, counted **warm** (the store already resolved from the cache table, 2 small reads — `docs/STRUCTURE.md`) |
| Queries, admin list or form | **15** | The same, per page. **The page's own** (owner, 2026-10-08: "15 is the page's own"): what the page reads itself, the panel's frame not counted |
| Queries, the admin panel's frame | **Recorded: 9** | Around every admin page, on a page that reads nothing itself (`AdminFrameQueryBudgetTest`, each part asserted): the session row (2), the person's permissions (2), the settings (2), the stores (2), the person block (1). The same whatever jobs the person holds - the menu asks permissions the request already read - with one more for whoever is shown the failed jobs' count, one more for whoever edits prices (Needs a Price's count, kept per store - pricing.md §4.3.2, Q43; stage 5's screens step 3; recorded 11 for an admin holding every job and for a Super Admin - Loyalty's Points entries count nothing, so add none) and one more for a picture (access.md amendment 65, platform.md §9.11) |
| Every page's real count | **Recorded** | The test asserts the recorded number, so a page that grows from 5 to 9 fails even under its ceiling; raising it is a deliberate edit |
| JavaScript, shared | **200 KB gzipped** | Measured in the build: React, Inertia and everything every page uses, cached once |
| JavaScript, one page | **60 KB gzipped** | The same. Anything heavy (charts, a rich editor) loads only on the page that needs it. **Named exceptions**, kept by name in `JavaScriptBudgetTest`: the company's edit page (`B2B/Storefront/Company/Edit.tsx`) has a ceiling of **62 KB**, after the shop's frame grew to the design (owner, 2026-11-16; shop-design.md PR A); the product page (`Catalog/Storefront/Product.tsx`) **68 KB**, for the design's tabs, phone folds and buy box, and the carriers' list (`Shipping/Admin/Carriers/Index.tsx`) and the customer's account (`Access/Storefront/Account/Account.tsx`) **61 KB** each, just over once icons shared with the shop's pages were split into files of their own (owner, 2026-11-17; PR B); the carriers' list **62 KB** from 2026-11-20; and five Catalog admin pages - the product's Variants, Photos and Related tabs, the Warranties list and the Categories list - **61 KB** each, already at 59.3-59.9 KB when the header search button joined every admin page (about 0.84 KB: the button, shadcn's Kbd and the shortcut's rules; its dialog loads on first use, its preload list left out) (owner, 2026-11-20; flags-2026-11.md S7). Raised by about 0.5 KB on 2026-12-02 and 2026-12-05 for the owner's UI rounds (a little over is accepted, owner 2026-11-27): the product page **69 KB**, the account **62.5 KB**, the category page, the cart and the shop's home **61 KB**, the boxes' list **60.5 KB**; `JavaScriptBudgetTest` holds every ceiling. The page skeleton (shop-design.md §19) loads as a file of its own, after the page, so no page carries it |
| Fonts | **The two families, subset** | Latin and Arabic ranges only, served from our own domain (§2.1), preloaded so the first paint has them |

- **A breach fails the build**, as handoff §5.4 asks. A warning that stays green is ignored, which is
  how the slow system happened.
- **[2026-10-03, owner: fixed in the rebuild's foundation]** The JavaScript budgets had gone
  unenforced, and every page rode in one shared file: 236.5 KB gzipped by 2026-10-02. Now each page
  is its own file, fetched with the app because the shell names the current page to Vite. The
  shared part was 138.4 KB when this was written. `tests/Architecture/JavaScriptBudgetTest` measures
  the build: the shared part, and what each page adds, gzipped. A file that every page loads counts
  as shared, as the row above defines it, even when the bundler splits it from the app's own file
  (batch A of the rebuild, 2026-10-03: shadcn's common Radix code, about 15 KB). Confirmed by the
  owner, 2026-10-03. A page is a file Inertia opens - one with a default export; the helper files
  beside the pages (an account tab, a form's parts) count inside the pages that import them, not
  as pages of their own (batch B; confirmed by the owner, 2026-10-04: 39 pages among the 59 files
  under resources/js/pages on that day).
- Listings use keyset paging and read models, never Eloquent hydration (handoff §5.4,
  `docs/STRUCTURE.md`).
- SSR renders every page (§1.3); when the SSR process is down the page still works, rendered in the
  browser, and the failure is logged.

---

## 6 · Accessibility and right-to-left

**[DECIDED 2026-09-19, the owner left it to me] WCAG 2.2 AA** for every screen in this stage.
shadcn's components already carry much of it; what this adds is that it is checked, not assumed.

- Everything works with a keyboard alone: menus, the store filters and Home's switcher, dialogs,
  the code boxes, the role editor's ticks. Focus is always visible, and a dialog returns focus where it came from.
- Every field has a real label, not a placeholder standing in for one. An error is tied to its
  field, so a screen reader announces it, and the toast (§2.1) is announced politely.
- Colour never carries meaning on its own: a status is a word as well as a colour.
- Contrast is checked in **both themes**, light and dark.
- Touch targets are at least 24 by 24 CSS pixels, with spacing.
- **Right-to-left:** layouts use logical properties (start and end, never left and right), so Arabic
  mirrors correctly, as shadcn's RTL support expects (§1.8). Directional icons flip; a clock or a
  logo does not. Arabic pages set `lang="ar"` and `dir="rtl"`, English pages `lang="en"` and `ltr`.
- Numbers, dates and currencies are formatted for the page's language (§1.8) — its month names and
  the currency's sign or letters — always in Latin digits (owner, 2026-10-06).
- An automated pass runs over every page in the browser tests (§7), and the main flows — signing in,
  inviting a staff member, registering, adding an address — are also walked with the keyboard alone.

---

## 7 · Test scenarios

Pest, as the rest of the project (§1.1). Browser tests run with the suite (`composer check`).

**In a browser**

- Admin sign-in: password → code → dashboard; the trusted browser skips the code for 12 hours; a new
  browser asks again; a wrong code, an expired code and the hourly limit each show their message.
- Accepting an invitation: set a password, correct a mistyped phone, confirm the code, land signed
  in. An expired link shows the "link no longer works" page.
- A staff member is invited in three steps, appears in the list under their store, and a person with
  two stores appears under "Centralized".
- The role editor: ticking actions, a section's Select All (empty until all are ticked; from some, it ticks the rest), filling every action's
  stores in one row, giving one action its own stores, and saving an edit from a person's page as a
  personal role.
- The store filters: each store screen opens on the first store that is on, changes with its filter, refuses a
  store outside the person's; a Super Admin's off stores are offered marked Off; one store shows no
  filter. Home's switcher per role; View Store's menu; times in the screen's store, else KSA.
- A customer registers, verifies the email, adds a phone with its code, saves an address, and asks
  to close the account.
- The theme and display-language toggles survive a reload, and the pages come back in that theme
  with no flash.
- Arabic mirrors the layout, the sidebar sits on the right, and figures show Latin digits (§1.8).
- Phone width: the sidebar becomes a slide-in menu; under 640 px a list's rows are cards (round 3 #15,
  `components/PhoneCards`), and a table that is not a list scrolls inside its card. **Not yet cards** (PR 12,
  2026-11-13), each still a table scrolling inside its card:
  - Inventory's Stock, Pricing's Prices and Needs a Price, and a product's stock and prices sections: each row holds a
    count or price box saved with the others from the save bar, which a second copy in a card would split (follow-up).
  - Catalog's Categories: a tree of folding branches with two audience switches per row, about 1.2 KB from the page
    budget (follow-up). A product's Variants tab, 0.5 KB from it, and Stores tab, switches per variant (follow-up).
  - Platform's Places, Index and Level: their columns already fold into the first cell on a phone (stage 7's).
  - With phone cards of their own markup, not `PhoneCards`: Sales' Orders and Returns (under 768 px), Payments,
    Shipping's Boxes and Carriers (stage 7's; Carriers is 0.1 KB from the budget).
  - Not lists: the roles' permissions grid (read across roles), an order's or a return's lines, a dialog's table,
    a customer's points lots on Loyalty's customer page (`components/loyalty/parts.tsx`), and a campaign's price
    preview (`components/content/campaign-prices.tsx`).
- Phone width, everywhere: nothing scrolls the page sideways (`scrollWidth <= innerWidth` at 375×812, in every browser test file - `innerWidth`
  because headless Chromium keeps a 10 px scrollbar gutter a phone does not have, so it lets an
  overflow of up to 10 px through); the shop's
  account list folds behind Account Menu (owner, 2026-10-29).
- With SSR turned off, every page still renders in the browser.
- The accessibility pass and the keyboard walk-throughs of §6.

**On the server**

- Every page route: who may open it, what its data contains, and 403 or 404 where it must not open.
- Every form endpoint: validation errors land on their fields; a business error comes back as the
  form's message; success flashes its status and redirects.
- In a browser, every form's boxes say what is wrong as they are typed — a letter in a number box,
  out of range, too long, required once touched — with Save out of reach meanwhile (§1.7).
- The query budgets of §5, warm, per page.
- The menu contains only what the person may do, and "coming soon" entries appear for a Super Admin
  only.
- Ziggy: every named route belongs to exactly one group, and a storefront page's data carries no
  admin route (the test also asserts it found routes to check).
- The generated TypeScript types match the PHP page-data classes; a stale file fails.
- Every translation key a page uses exists in Arabic and English.
- Uploading a picture works for a staff member who holds no media permission (§3.2, P1).

**Architecture**

- No controller asserts a permission itself; the handlers do (handoff §19).
- Every page component lives under `resources/js/pages/{Module}/`, and the test asserts it found
  pages, so a moved folder cannot make it pass over nothing.
- No listing hydrates Eloquent (handoff §5.4).

---

## 8 · Questions

### 8.1 Open — the owner has not answered

None. The one question here — which module keeps the admin menu registry — was answered on
2026-09-22: Platform keeps it (R8).

### 8.2 Left to me by the owner, to confirm before building

| # | Item | What I chose |
|---|---|---|
| 2 | Where the screens' text lives (§1.5) | The Laravel lang files, one source with the backend's text |
| 3 | The budgets of §5 | Storefront 8 queries, admin 15, each page's count recorded; 200 KB + 60 KB of JavaScript; a breach fails the build |
| 4 | The accessibility target (§6) | WCAG 2.2 AA, checked automatically and by keyboard |

### 8.3 Waiting on something outside this stage

| # | Item | Waiting for |
|---|---|---|
| ~~5~~ | ~~The storefront's look is derived from the admin design~~ | **Closed 2026-09-22:** the storefront design arrived (§2.3) |
| 6 | The map pin on an address (§3.6 F9) stays empty | A maps provider being chosen (handoff §15.1 keeps such items) |
| 7 | The changes other modules must make (§4.3 P1–P7) | Each module's owner agreeing, as an amendment to that module's spec |
| 8 | Where the SSR process runs, and on which Node version (§1.3) | Hosting (handoff §15.4) |
| 9 | The currency signs (§1.8) | Rechecking the fonts the build installs; on today's evidence both signs stay cleared |
| 10 | Registration continuing into the company wizard (§3.6 F3) | B2B, stage 3 |

### 8.4 The address form's questions — round 1 (2026-10-29)

Asked by the screens session for §3.6 "F9 on Platform's places". Option **(a)** is the recommended one in each.
**Answered by the owner, 2026-10-29: every question (a).** With it, the owner set the address countries to start as five —
Saudi Arabia, Egypt, the UAE, Qatar and Bahrain (Oman withdrawn the same day) — the only ones a customer's address
offers; Super Admins keep editing the list (platform.md §4.3 E8).
Q7's (a) holds whatever the size of the lists the backend seeds.

| # | Question | Options and their effect |
|---|---|---|
| 1 | Where is the country chosen? | **(a)** A Country picker in the form, just above the region, starting on the store's own country — one form, one save. (b) A first step "Which country?" before the form opens — one more click for every address. |
| 2 | A country another of our stores ships to (Egypt in the KSA store)? | **(a)** In the list, out of reach, "Served by our Egypt store" with a link to the Egypt store's addresses on the same tab — the customer sees why before typing anything, and adds it there. (b) Left out of the list — nothing says why Egypt is missing. (c) Pickable, refused on Save. |
| 3 | A country no store of ours ships to (Qatar in the KSA store)? | **(a)** Saved like any other, no note — the customer learns at checkout that staff will contact them, as you decided for a place no carrier serves (shipping.md §1.2, S10). (b) A neutral note under the picker: "We don't ship to Qatar yet — when you order, our team will contact you about the shipping." |
| 4 | The region, city and district pickers? | **(a)** A searchable list each (shadcn's Combobox), in both languages — Riyadh region alone has hundreds of cities. (b) A plain dropdown — no search. |
| 5 | A city or district not in the list? | **(a)** "Other" as the list's last item, also offered when a search finds nothing; it shows a box to type the name in (your C2 and shipping.md §9.3 #10). (b) A "My city isn't listed" link under the picker. |
| 6 | Where do the three pickers sit in the form? | **(a)** Together, region › city › district, where the format's first of the three is — the order the picks depend on. (b) Exactly where the store's format puts each field — a format that put the city before the region would ask for the city first. |
| 7 | How do the lists reach the page? (KSA has 4,354 cities) | **(a)** As they are needed: the countries with the page, the regions of a country when it is picked (the store's own with the page), the cities of a region when it is picked, the districts of a city when it is picked — one small read each, the page stays light. (b) The whole country's list with the page — no wait on a pick, but about 8,000 places sent to every customer who opens Addresses. |
| 8 | Editing an address saved on the other language's page? | **(a)** Its places show in the language they were saved in until a pick is changed; saving on this page fills them in this language (76(e)). (b) Always shown in the page's language — the form then shows names the printed address does not. |
| 9 | A place retired since the address was saved (76(i))? | **(a)** It stays picked, marked **No longer listed**; saved as it is while left alone. (b) Shown picked, no mark — the customer cannot tell why it is missing from the list. |
| 10 | A typed address in a country that now has a list ("Incomplete", 76(j))? | **(a)** Edit opens with the pickers empty and "You wrote: Jeddah" under each, and the row's note says "Pick this address's region and city from the list before you order." (b) Pickers empty, no hint — the customer retypes from memory. |
| 11 | The address book's look? | **(a)** Unchanged: the country is already the printed address's last line; the hint says "in each store" instead of "in each country". (b) A country badge on each row as well. |
| 12 | Staff's Address Formats page? | **(a)** A Note saying the three place fields come from the list where the country has one, and the three cannot be removed from a format (a small backend check for the backend session). (b) Nothing — a format without `district` would refuse every address with a picked district. |
| 13 | Who builds what the form needs (§3.6 above: the rows' places, the countries offered, the list read, the save's new fields)? | **(a)** This session, in Access's Presentation layer only — the Application layer already has every read (`PlatformApi`). (b) The backend session. |
| 14 | The picker on a phone? | **(a)** The same Combobox, full width — nothing new to add. (b) A bottom sheet (shadcn's Drawer) — larger, but a new package (`vaul`) and component. |
- Uploading gives the same answer for an image already stored: Platform returns the existing one
  (platform.md §1.4), and the library simply shows it.

