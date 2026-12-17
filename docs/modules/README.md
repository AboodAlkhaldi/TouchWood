# Module specifications

One file per module, written and reviewed before the module's first line of code.
Platform comes first in the build order (handoff §17), and its specification is the shape every
later module follows (handoff §18).

Each specification contains, in this order:

1. Aggregates and invariants
2. Public contract interface
3. Use cases, each with its permission string
4. State machines
5. Tables, columns, indexes
6. Events published and consumed
7. Error hierarchy
8. Test scenarios
9. Open questions raised by this module

Each specification's header also says what the module **needs from other modules** and from
shared plumbing (for example, the event tables in Platform spec §5.6), so a missing piece shows up
before the module's code starts. Shared plumbing is built with the first module that needs it,
not in advance (owner, 2026-09-16).

Once a module is built, its developer guide lives next to its code:
`src/Modules/{Name}/README.md` (what it contains, the approaches it follows, how it was built).
The Shared kernel's guide is [src/Shared/README.md](../../src/Shared/README.md).

## Status

| Module | Spec | Blocked by |
|---|---|---|
| Platform | [approved](platform.md) — **Stage 1 delivery implemented** (spec §3); admin view use cases come with Access. B2B step 3 adds `PlatformApi::deleteMediaFor` and the admin-only private-files permission, `platform.media.private.view` (platform.md §9.4). See [its README](../../src/Modules/Platform/README.md) | — |
| Access | [approved](access.md), amendments 1–58 — **built and merged** (2026-09-21): all seven steps; 47 (a staff member's own sessions), 48 (what B2B needs), 49 (Platform's admin-only private-files permission, B2B step 3) and 50–58 (what other modules add to the shop's frame, the way back from the addresses, off stores, invisible Super Admins, and their reviews and settled picks) since. See [its README](../../src/Modules/Access/README.md) | — |
| Frontend foundation (stage 2b, not a module) | [approved](frontend.md) — revised 2026-09-22 against the merged Access; built; **rebuilt on shadcn's code with Geist's rules** (§1.11, 2026-10-03/04): every screen, its words and its error messages | — |
| B2B | [accepted](b2b.md) 2026-09-26, amendments 1–35 — **built and merged** (seven steps, from 2026-09-27; its screens rebuilt on shadcn, amendments 22–25). See [its README](../../src/Modules/B2B/README.md) | — |
| Feedback | [accepted](feedback.md) 2026-10-10 (#104), the owner's answers of 2026-10-19 (#166) — **built** 2026-10-19 (stage 6, backend; the screens are the Stage 6 screens session's): F0 Sales's contract, F1 the foundation, F2 reviews, F3 ratings in the shop's lists, F4 product questions, F5 the wishlist, F6a account and staff reads, F6b the shop's product page, F7 the module's pass. See [its README](../../src/Modules/Feedback/README.md) | Sales (the verified purchase) — its contract declared on `main` (F0) |
| Catalog | [approved](catalog.md) 2026-10-02, amendments 1–15 — **backend built and merged** (seven steps, 2026-10-02 to 2026-10-06; `v0.6.0`); the JSON import's file format, a guide and examples in [`Presentation/import-format/`](../../src/Modules/Catalog/Presentation/import-format/guide.md) (amendment 43). Its screens are specified (amendments 13–15) and built by another session. See [its README](../../src/Modules/Catalog/README.md) | — |
| Pricing | [spec](pricing.md) — its public contract on `main` (#97, 2026-10-07); the full spec accepted and merged (#100, 2026-10-09; amended #107); **built** in eight steps from 2026-10-10 to 2026-10-14 (stage 5), with its screens (stage 5's screens) and the later amendments. See [its README](../../src/Modules/Pricing/README.md) | Catalog |
| Inventory | [spec](inventory.md) — its public contract on `main` (#97, 2026-10-07); the full spec accepted (#102, #106); **built** in five steps from 2026-10-10 (stage 5), with its screens (stage 5's screens) and the later amendments. See [its README](../../src/Modules/Inventory/README.md) | Catalog |
| Sync | [accepted](sync.md) 2026-10-13 (#134); the provider gives the base price and stock only (owner, 2026-10-13); everything on our side built against a pretend provider, the Odoo adapter after the provider's team answers (sync.md §9.1); **built** in six steps from 2026-10-17 (stage 5), then its screens and the Odoo adapter, tested against a faked API only (sync.md §9.1 #1). See [its README](../../src/Modules/Sync/README.md) | Pricing, Inventory (their provider contracts, sync.md §2.3); the provider's answers |
| Sales | [accepted](sales.md) 2026-10-10 (#110), the owner's answers of 2026-10-19 (31–44) — **built**: the backend from 2026-10-19 (stage 6, S1–S11), shipping and paying online wired in with stage 7, its screens by the stage 6 and stage 7 screens sessions. See [its README](../../src/Modules/Sales/README.md) | Pricing, Inventory (built in stage 5); Shipping and Payments (stage 7) through the interfaces it defines |
| Promotions | [accepted](promotions.md) 2026-10-10 (#101) — **backend built and merged** (seven steps, 2026-10-17 to 2026-10-19, #143–#169 and step 7); its screens built by the stage 6 screens session. See [its README](../../src/Modules/Promotions/README.md) | — (Platform, Access, Catalog, Pricing — Pricing's interfaces on `main` since #97) |
| Loyalty | [accepted](loyalty.md) 2026-10-10 (#96) — **built**: six steps from 2026-10-10, all merged by 2026-10-17, the first of stage 6 (owner: Loyalty → Promotions → Feedback → Sales). See [its README](../../src/Modules/Loyalty/README.md) | — (Platform, Access: handoff §4.4; this row had said Pricing) |
| Payments | [accepted](payments.md) 2026-10-28 — **built** in stage 7, steps 8 to 12 (backend), with its admin pages (Payments, an attempt's page, the Gateway); MyFatoorah (KSA) in its embedded form on our page; not yet proven on a real server (payments.md §9.13 #20); research in [payments-myfatoorah-notes.md](payments-myfatoorah-notes.md). See [its README](../../src/Modules/Payments/README.md) | — (Platform); Sales calls it |
| Shipping | [accepted](shipping.md) 2026-10-28 — **built** in stage 7, steps 3 to 6, with its three admin screens; the box list optional. See [its README](../../src/Modules/Shipping/README.md) | Platform (the places), Catalog |
| Content | [accepted](content.md) 2026-11-10 (#364), its questions answered that day; the other documents' amendments written (content.md §9.4); **being built** in 13 PRs from 2026-11-10 | Platform, Catalog, Pricing; Access for its permissions; Ops binds its notice port |
| The shop to the design (not a module) | [written](shop-design.md) 2026-11-16 from the owner's answers of 2026-11-15/16; **accepted 2026-11-16** with its three answers (§13b) and 27 picks (§13); **not built**, three PRs (§14: A frame and home, B card and catalog pages, C cart, orders and B2B) | Catalog, Content and Sales add their own data; Feedback's heart changes look only |
| Ops | [accepted](ops.md) 2026-11-10 — **built**: the backend in ten steps and every page of ops.md §4.15 (the Home card goes with the Home dashboard job); Access's part is amendments 79–84. See [its README](../../src/Modules/Ops/README.md) | Every module's public surface; Brevo (email); an SMS provider (not chosen) |
| The owner's flagged list (seven specs, not a module) | [accepted](flags-2026-11.md) 2026-11-18 with its 23 picks and 3 answers — shop frame, product specs table and favourites, policies, projects and videos, emails, the Odoo form, the admin search; **not built** | Content, Catalog, Feedback, Sales, Access, Ops, Sync |
| Six changes of 2026-12 (not a module) | [written](changes-2026-12.md) 2026-12-17 from the owner's answers of 2026-12-16/17; **not accepted yet** (31 picks, 3 questions) — ways to pay per store, partners, dealerships for Egypt, staff seeing carts and ordering for a customer, category banners, the order PDF; **not built** | Payments, Sales, Shipping, Ops, Content, Catalog, Access, the dashboard |
| Admin dashboard (the panel's Home, not a module) | [accepted](dashboard.md) 2026-11-18 with its 11 picks — the owner's answers of 2026-11-17/18; **built** as build 7 (merged 2026-11-22), in the release line. Each module registers its own sections through Platform's home-card contract (platform.md §2.6, to be amended) | Sales, Feedback, Ops, Sync, Platform |
