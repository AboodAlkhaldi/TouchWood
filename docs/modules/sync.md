# Sync — module specification

**Status (2026-10-13): accepted by the owner** (§9.2, with points 10–16). Sync reads an external provider — Odoo is
the one wanted — **one way, per store**: each size's **base (retail) price** and **stock**, by product
code. It is built from handoff §12.2 (rewritten 2026-10-01, narrowed 2026-10-13), the changelog row of
2026-10-07 (handoff §0.1), inventory.md and pricing.md, and the owner's answers of 2026-10-13 (§9.2).
Everything on our side is built against a **pretend provider** in the tests; the adapter that calls
Odoo is built to §2.4 (2026-10-20) and tested against a faked HTTP API (§9.1 #1: no test copy).

## What Sync does not own

| Thing | Owner |
|---|---|
| Retail prices, sales, the ceiling, and refusing staff edits of a provider's price | Pricing — Sync writes through its public contract (§2.3) |
| Stock, holds, the ledger, orderable and "last pieces" | Inventory — Sync writes through its public contract (§2.3) |
| Product codes, sizes, whether a size is switched on, archived or a draft | Catalog — Sync reads it |
| Stores, settings, the audit log, menu counts, the scheduler, encryption with the app's key | Platform |
| Email and SMS alerts | Ops (stage 8) |
| What the customer's order page and receipt show (base price and price after discount) | Sales (stage 6; owner, 2026-10-13) |

---

## 1 · Rules

### 1.1 The rules

1. **One way: provider → us.** We read **the base price and the stock** of each size, nothing else —
   not the provider's discounts (owner, 2026-10-13). **We never write to the provider**: not stock,
   not prices, not orders (handoff §12.2).
2. **Per store, isolated.** A store is **wired** when it has a connection (§1.2); wiring one store
   changes nothing in another, and every wired store behaves the same way. A store with no connection
   has Sync dormant.
3. **Only a Super Admin** wires a store, changes its key or removes the wiring (handoff §12.2).
4. **No call to the provider ever happens inside a web request**: every read is a queued job (handoff
   §12.2). A notification from the provider (§1.3) only queues a read. The one exception: the Super
   Admin's test when saving a connection, 10 seconds at most (§1.2; §9.3 #21).
5. **Matched by product code** — one per size, the same in both systems (catalog.md §1.2: digits only,
   1–10 of them). A code is compared **exactly as written, spaces around it trimmed**.
6. **The provider's values are read-only in our panel** while the store is wired: Pricing refuses a
   hand price (`pricing.provider_owns_price`), Inventory a hand stock change
   (`inventory.provider_owns_stock`). A wired store's file gives codes only - a price or a stock in it
   refused when it is read (catalog.md amendment 43(b), asked through Catalog's `StoreWiring`, which
   Sync binds); one kept before the store was wired has its prices and stock ignored, with a warning
   (pricing.md §1.8, inventory.md §1.8).
7. **Nothing is rolled back.** A bad value skips that one size and is reported; the rest is applied
   (handoff §12.2).
8. **A wired store that is switched off is still read**, so it is right the moment it is switched on
   (follows from the owner's answer on off sizes, 2026-10-13 #4).

### 1.2 Wiring a store

A Super Admin opens a store's **Provider** page and enters: the **provider** (Odoo, the one adapter),
its **address** (for Odoo, **the API's full address**, its path included:
`https://<account>.odoo.com/json/2/product.product/read`, §2.4; amendment 6), the **key** (Odoo's API
key, sent as its bearer token), the **notification secret** (§1.3), **optional** (amendment 6: "Webhook Secret
(optional)", needed only for Odoo's webhook), and the fields the adapter asks for
(none for Odoo: the address, the key and the secret are all it needs, §2.4). The key and the secret are
**kept encrypted in our database with the app's key** (owner, 2026-10-07 and 2026-10-13) and **never
shown again** — the page shows only that they are set and when; a new value replaces the old one.

- **The secret** is letters and digits only, 32 to 128 characters, since it sits in the address (§2.4).
  **[WAITING: built with the webhook, §2.4]** - today the secret is any text of 1 to 1,000 characters, as the
  key is; this rule comes with Odoo's webhook receiver.
- **Saving tests the connection first**: one small read. If it fails, nothing is saved and the reason
  is shown (`sync.connection_failed`). *(§9.2 #10)*
- Once saved, the store is wired **at that second**, and **a full read is queued at once** (§1.3). The
  provider's prices replace the store's own, and its stock numbers replace ours through the ledger.
  Every size is stock-dependent by default (owner, 2026-10-28; inventory.md §9.2 #24), so until that
  read lands a size with no stock row shows 0 and cannot be ordered.
- **A size a campaign run skips already** (pricing.md §9.6 #5, amendments 2 and 4) - a store wired before,
  whose entries unwiring closed (§1.8) - gets its `CAMPAIGN_SKIPPED` entry again at that second, naming every
  run skipping it (Pricing's `CampaignPrices::skipsInStore`); staff are told when the read just queued ends,
  as for any entry (§9.3 #18). *As built (Content PR 8's third review, 2026-11-12).*
- **Changing the key or the secret** is the same form, tested the same way. A key or a secret left empty is
  kept - **unless the address changes** (as stored, its closing slash trimmed): then **the key is typed again**,
  left empty refused under its box ("Type the key again: the address changed.", both languages) before any call,
  so the stored key is never sent to a new address (owner, 2026-10-20). **The secret is not asked again**: it is
  never sent anywhere, only checked against the notices that come to us (amendment 6, F12). *As built:
  `ChangeConnection` checks it against the stored row before the test call, and again under the row's lock
  before saving (`InvalidSyncInput`, `key`, rule `key_again`).*
- **A store with no secret takes no notices**, and its Provider page shows no Notice Address (amendment 6).

### 1.3 When we read

(Owner, 2026-10-13.)

| Read | What | When |
|---|---|---|
| **Notified** | The codes the provider names | **The provider calls us when a price or a stock number changes.** The call only names codes; we then read those codes' values from the provider's API, so a forged call can only make us read, never set a value |
| **Hourly** | Everything, by our own codes (§2.4; Odoo's API cannot say what changed) | Every hour, per wired store: catches a lost notification within the hour |
| **Nightly** | Everything | Once a night per wired store: the full check, and the only read that finds **our sizes the provider does not know** (§1.6) |
| **Sync now** | Everything | A button on the Sync report (§1.6), queued |
| **One code** | One size's code | When staff correct a size's code (`VariantCodeCorrected`, catalog.md §6.1) — the size is matched again at once |

**The notification** is Odoo's webhook, an HTTPS `POST` to our address for that store, **the store's
secret inside the address**, its body naming the codes (§2.4); refused if the secret is wrong. A good
call is answered `202` at once and queues a Notified read. Too many calls from one store are limited
(600 a minute, owner, 2026-11-09: Odoo sends one call per changed record), and from one address (600 a
minute, whatever store it names); the hourly read covers what is refused. A notice's codes join the one Notified read waiting, up to 5,000 codes; past them, one
full read of the store is queued instead (owner, 2026-10-18, §9.3 #27).

**One read per store at a time.** A read asked for while one runs waits for it; asking twice queues
one more read, never two.

### 1.4 Prices in

For each code the provider sends with a price (owner, 2026-10-13):

1. **A code we do not have** → reported (`UNKNOWN_CODE`), **never created** (handoff §12.2). *With Odoo's
   API we ask only for our own codes (§2.4), so this comes only from a code changed or removed during a read.*
2. **An archived size, or a size of an archived product** → **skipped, reported** (`ARCHIVED_SKIPPED`):
   it stays read-only until restored, as in Pricing (owner, 2026-10-13 #2).
3. **A price that is not one** — 0 or below, more decimals than the store's currency has — →
   skipped, reported (`BAD_VALUE`); the size keeps its price. The provider sends no currency: every
   price is taken in the store's own (owner, 2026-10-18, §9.3 #26). *(VAT: §9.1 #5.)*
4. Otherwise **the size's retail price becomes the provider's** (source `PROVIDER`), audited in the
   price history. A size **switched off in the store, or of a draft product**, takes it too and **stays
   as it is** — off, or a draft — and is **listed** (`OFF_OR_DRAFT_PRICED`) so staff switch it on with
   the new price or leave it (owner, 2026-10-13 #4).
5. **A price that takes a running or scheduled sale past the store's ceiling is taken**, and **the
   sale stops on that size**; it is reported (`SALE_STOPPED`) (owner, 2026-10-13 #2: "go with 2 and
   report too"). The size leaves the sale; a sale left with no size ends if running, or is removed if
   not started — audited as Sync's. *(§9.2 #16)*
6. **A price that takes a running or scheduled fixed-amount category discount past the ceiling is
   taken**, and **the discount skips that size** while it would be too deep, reaching it again once
   the price allows; reported (`DISCOUNT_SKIPPED`). *(§9.3 #17, owner, 2026-10-17)*

An unchanged price changes nothing and is not audited.

### 1.5 Stock in

For each code the provider sends with a stock number:

1. Unknown, archived → reported, as for prices (§1.4 #1–2).
2. **A number that is not a whole number** → skipped, reported (`BAD_VALUE`). **Below 0** → kept as
   **0**, reported (`BAD_VALUE`). *(§9.2 #11)*
3. Otherwise Inventory records it (inventory.md §1.1 rule 3, §1.9): **the same number as last time
   changes nothing**; a different one is a `PROVIDER` movement to the new value, with a reference
   unique to that read and size, so a retried read is counted once — and a stock-dependent size's
   returned extra goes back to 0. Orderable and "last pieces" are pushed to Catalog as with any change.
   An off or draft size takes it too, as for prices.

### 1.6 The Sync report

**One page per wired store**, for staff given **View the Sync Report** in that store; **a count beside
its menu item** — the open entries — like Low Stock (owner, 2026-10-13 #3). Each entry names the size
and product (or the provider's code), what happened, and when:

| Kind | Opened when | Closed when |
|---|---|---|
| `UNKNOWN_CODE` | The provider sent a code we do not have | A read matches it (the size was made), or staff dismiss it |
| `NOT_IN_PROVIDER` | The nightly read did not find one of our sizes switched on in the store | A read finds it, or staff dismiss it |
| `ARCHIVED_SKIPPED` | A value for an archived size was skipped | The size is restored and read, or staff dismiss it |
| `OFF_OR_DRAFT_PRICED` | An off or draft size took a new price | Staff switch it on (Catalog) or press **Leave it** |
| `SALE_STOPPED` | The provider's price stopped a sale on a size (§1.4 #5) | Staff dismiss it (seen) |
| `BAD_VALUE` | A value was skipped or kept as 0 | A good value arrives, or staff dismiss it |
| `READ_FAILED` | A read of the store failed after its retries (§1.7) | A later read of the store succeeds |
| `DISCOUNT_SKIPPED` | The provider's price made a category discount skip a size (§1.4 #6; §9.3 #17) | The discount reaches the size again - at once, whatever brought it back: the ceiling raised, the discount changed or ended, the provider's price lowered (Pricing's `DiscountReachChecked`, closed by `PRICING`; §9.3 #28) - or staff dismiss it |
| `CAMPAIGN_SKIPPED` | The provider's price made a campaign run skip a size (§9.5 amendment 2) | No run skips the size any more - the price lowered, the ceiling raised, the run changed, ended or removed (Pricing's `CampaignReachChecked`, closed by `PRICING`) - or staff dismiss it |

`SALE_STOPPED`, `DISCOUNT_SKIPPED`, `CAMPAIGN_SKIPPED` and `READ_FAILED` also send a panel notification to staff with
View the Sync Report in that store (§9.3 #18). **The page of the store's reads**, each opening on what
it changed and reported: §9.3 #19.

One entry per kind and size stays open; the same thing again updates its time. **Retry** on an entry
reads that code again; **Sync now** reads the store. Closed entries and the log of reads are **kept 90
days**, then deleted by a nightly job (owner, 2026-10-13); the price and stock histories are kept for
good, as always. **One audit entry per read**, the detail being in those histories (handoff changelog,
2026-10-07).

### 1.7 When a read fails

- **The connection fails** (refused, timed out, the key rejected, the provider's error): the read is
  **retried 3 times** — after 1, 5 and 15 minutes — then the store is marked **failing**, a
  `READ_FAILED` entry opens, and the next scheduled read tries again. Nothing read so far is undone.
- **One code fails** (§1.4, §1.5): that code is skipped and reported; the read goes on.
- A read is never left half-recorded: each batch of sizes is written in its own transaction, so a
  crash keeps what was written and the next read finishes the rest.
- **A read's values are gathered from the provider first, then written in batches of 500**, each in its
  own transaction (so a code that comes twice is known before anything is written, §2.4): a failure while
  fetching writes nothing from that attempt, and the retry reads again (screens step 6's review, 2026-10-19).
- Bulk work is batched — never one job per size (handoff §12.2).

### 1.8 Unwiring a store

A Super Admin removes the wiring (owner, 2026-10-13 #3): the key and the secret are deleted, and **from
that second the store is not wired** — staff own its prices and stock. **Nothing is cleared**: the last
prices and stock stay as they are, now editable by hand.

- Inventory works out every size's orderability again for a store with no provider, where **every
  product counts on its stock** (inventory.md §1.1 rule 2) — so an ordinary product (a size staff
  switched off; every size is stock-dependent by default, inventory.md §9.2 #24) the provider left
  at 0 stops being orderable. **The Super Admin is shown how many sizes will stop before confirming.**
- A stock-dependent size's returned extra is added into its stock. *(§9.2 #12)*
- The report's entries are closed; reads queued for the store are dropped.

---

## 2 · Contracts

### 2.1 The provider's adapter (Sync's own)

`Modules\Sync\Domain\Provider\ProviderAdapter` — one per provider, Odoo the first:

- `test(Connection): void` — one small read; throws with the reason.
- `read(Connection, list<string> $codes): iterable<ProviderValue>` — the provider's values for those
  codes of ours: a notice's or one code's, or **every code of ours** for the hourly, nightly and Sync now
  reads (§2.4; Odoo's API cannot say what changed, nor list what it has for us); a code the provider does
  not have is left out. `ProviderValue(code, ?price as it came, ?stock as it came)`, checked where each is
  written (§1.4, §1.5). A `ConnectionFailed`'s reason is shown to staff: a short sentence (what failed, a status
  code), never the provider's response or an address with a key in it.

`OdooAdapter` is built to §2.4 (rebuilt to Odoo's own API, owner, 2026-11-09). Each
provider's adapter also checks its own **address** (`address()`, before any call): Odoo's is §2.4's.
`FakeProvider` serves the other tests.

### 2.2 What Sync gives other modules

Nothing new for Sales or Catalog. Sync **binds** the wiring question Pricing and Inventory already ask
(§2.3) and registers its menu count with Platform.

**For Ops' daily report** (ops.md §1.11 item 6, §2.3; amendment 1): **`SyncApi::readsAndProblemsPerDay`**,
the reads finished and the problems opened per store and per day, in each store's own day - written out in
§9.5, amendment 1.

### 2.3 What Sync needs from other modules

| From | What | State |
|---|---|---|
| Pricing | **`StoreWiring::isWired(StoreId)`** moved to Pricing's **Public** contracts, so Sync can answer it (bound to "never wired" until Sync binds its own) | Moved with Sync step 2a (2026-10-17) |
| Pricing | **`ProviderPrices::apply(StoreId, array<variantId, mixed>, string $readRef): ProviderPricesResult`** — the provider's base price as it came (text in the store's currency; anything else named invalid), set with source `PROVIDER`; archived sizes skipped and named; a sale the new price takes past the ceiling (§1.4 #5) stopped on that size and named; a fixed-amount category discount skips the size (§1.4 #6); under the store's pricing lock | Built with Sync step 2 (2026-10-17): pricing.md §2.6 - the price passed as the provider wrote it, a decimal checked by the store's rules; a fixed-amount category discount skips the size (§9.3 #17) |
| Inventory | **`StoreWiring::isWired(StoreId)`** moved to Inventory's **Public** contracts, as for Pricing | Moved with Sync step 2a (2026-10-17) |
| Inventory | **`ProviderStock::apply(StoreId, array<variantId, int>, string $readRef): ProviderStockResult`** — §1.5 #3 · **`ProviderStock::unwired(StoreId): int`** — §1.8, returns how many sizes stopped being orderable (with a dry-run read for the confirm page) | Built with Sync step 2a (2026-10-17): inventory.md §2.5, the dry-run read `stopsWhenUnwired`, and **`ProviderStock::wired(StoreId)`**, which Sync calls once a store is wired so Catalog is told every size as a wired store's |
| Catalog | `variantByCode(string)` (archived ones too), **`variantsByCodes(list)`** (many at once - catalog.md amendment 21, for the reads' batches), `variants()`, `products()`, `switchedOnVariantIds(StoreId)`; the `VariantCodeCorrected` event | On `main` |
| Catalog | **`variantCodes()`** - every size's code, not archived, of a product not archived, for the whole reads that ask Odoo by our codes (§2.4; catalog.md amendment 44) | Built with the Odoo read (amendment 4, 2026-11-10) |
| Platform | Stores; encryption with the app's key; the audit log; `MenuCount`; the scheduler | On `main` |
| Access | Declaring Sync's permissions (handoff §4.4; `deptrac.yaml`) | Allowed |

### 2.4 Odoo's own API (owner, 2026-11-09; replaces the custom API accepted 2026-10-19, which was never built)

We use the API Odoo already has, in Odoo's own names. Each store is its own account, with its own address and
token (§9.1 #2). **A code in our system is the Odoo id of one variant** (`product.product`): one code, one
variant, no code covering another. It **only reads**: nothing is ever written to Odoo.

**Calls - ours to theirs**

| | |
|---|---|
| Address | **The API's full address** (amendment 6, owner 2026-11-18), typed by a Super Admin on the Provider page (§1.2): `https://<account>.odoo.com/json/2/product.product/read` - HTTPS, a host, **a path required**, no query, no fragment, a closing slash dropped. **The call goes to it exactly as saved**: a new API version, or another service answering as Odoo does, is a new address typed, never a code change |
| Sign-in | Header `Authorization: Bearer <token>` - the store's key, typed with the address, kept encrypted (§1.2), never in a log, an error or the audit |
| Method | `POST`, a JSON body (`Content-Type: application/json`, `Accept: application/json`) |
| Pace | **One call at a time per store, at least 1 second apart** (§9.1 #8) - far under Odoo's 600 a minute. Each call waits **30 seconds** at most for its answer, **10** to reach Odoo |

```json
{ "ids": [123, 1234], "fields": ["list_price", "free_qty"] }
```

The answer is `200` and a plain JSON list; an id Odoo does not have is simply left out, and asking only for
such ids answers an empty list (owner, 2026-11-09):

```json
[
  { "id": 123,  "list_price": 104.0, "free_qty": 577.0 },
  { "id": 1234, "list_price": 69.0,  "free_qty": 42.0 }
]
```

| Field | Rule |
|---|---|
| `id` | A whole number: our code. Each code is **sent as a number** and the answer's `id` given back to the read as **our code as written**. Only a code written as Odoo writes an id is asked - digits, no leading zero, **2,147,483,647 at most** (Odoo's ids are PostgreSQL `integer`s; catalog codes are 1-10 digits); any other (`0123`, `2147483648`) is not sent, and the night's read reports its size as not at the provider when it is switched on (§1.6) |
| `list_price` | The price the shop shows, **without VAT and without any discount** (owner, 2026-11-09), in the store's currency. A number (`104.0`); passed on as it came, for Pricing to check (§1.4: 0 or below, or more decimals than the currency has, is a `BAD_VALUE`) - VAT is added at checkout, as for every price (pricing.md) |
| `free_qty` | The stock available to order. A number: `577.0` is 577; **a fraction (`2.5`) is a `BAD_VALUE`, never rounded**; below 0 is kept as 0 and reported (§1.5) |

Other fields are ignored. Odoo's names stay in the adapter: every other part of Sync keeps its own words (`code`,
`price`, `stock`).

**What each read asks**

- **Named codes** - a Notified read, a corrected code (§1.3): those codes.
- **Everything** - the Hourly, Nightly and Sync now reads, and a store just wired: **every size of ours that is
  not archived**, of a product not archived - drafts and sizes switched off in the store included, so they take
  the provider's values as §1.4 #4 says - by code (Catalog's `variantCodes`, catalog.md amendment 44). This API
  cannot say what changed since a time, and about 700 products is a couple of calls, so the hourly read reads
  everything (§1.3).
- At most **500 ids a call**, a longer list asked in several calls, one after another at the pace above (678 in
  one call worked on the owner's account, 2026-11-10; 500 is the build's pick). Lowered if Odoo's team names a
  smaller limit. The whole answer is gathered, then written 500 sizes a batch (§1.7).
- **Products Odoo has and we do not are not asked about and not reported** (owner, 2026-11-09). We report only
  ours that Odoo does not have (§1.6).
- **The test** when a Super Admin saves the connection (§1.2, §9.2 #10): one call naming id `1`, waiting 10
  seconds at most. A `200` proves the address and the token, whether or not that id exists.

**Errors** - `401` a wrong token · `403` a token whose user may not read products · `400` a bad request · `429`
too many calls, with `Retry-After` · `5xx` their fault; each its own reason (below). A `429` waits `Retry-After`
(60 seconds at most, or when it is missing or not a number) and asks once more; anything else - a second `429`, a
timeout, Odoo not reached, an answer that is not JSON, not a list, or an item with no whole-number `id` - fails
the read, which is **retried after 1, 5 and 15 minutes**, then reported as failed (`READ_FAILED`) until a later
read succeeds (§1.7); what an earlier call of the same attempt gathered is not written (§1.7). In the test a
`429` fails at once. **No redirect is followed**: the token would go with it. An id Odoo answers that was not
asked is ignored; one answered twice is a `BAD_VALUE` for that size (both values skipped, §4.1.3).

**One id Odoo refuses does not fail the read** (2026-11-10, the review of the read): a call of more than one id
answered `403`, `400` or another `4xx` - never `401` (the token) nor `429` - is asked again in two halves, and so
on, until the ids refused are found; each is a **`BAD_VALUE`** for its size (`detail.provider_refused`: the status;
"The provider refused this code (403): the size keeps its price and stock."), the rest read on. A one-id call
refused is that size's entry. **Past 10 ids refused in one read, or every id of a read of more than one**, it is
the token, not an id: the read fails with Odoo's reason, as before. A one-id refusal found costs about two calls per halving (9 for 500 ids).

**An answer is read 5 MB at most** - its `Content-Length`, then what has come, as it comes; past it, the call
fails as `ODOO_ANSWER_TOO_LARGE` (a read and the test alike).

**The address never points inside our network**: when wiring or changing it, its host - an IP as written, or what
the name resolves to then - is refused if it is a loopback, private (RFC 1918), link-local, IPv6 unique-local or
unspecified address, an IPv4 address written as IPv6 judged as the IPv4 it holds (`address_internal`, "The address
can't point inside our network: its host is a local or private address."). A name that resolves to nothing passes:
its test call fails as Odoo not reached. Checked when saved, not before each call.

**Each read logs one line** (`Sync read Odoo.`, info): the store, how many ids, calls, seconds, ids refused and
whether it ended - never a code, a price or the token - so a catalogue growing toward the job's 1,200 seconds is
seen.
A `list_price` or `free_qty` that is empty (Odoo writes `false`), or not a number, is a `BAD_VALUE` for that code
alone and the read goes on.

The reasons shown to staff stay as a code and its values (`ProviderReason`), written in the reader's language,
never the provider's body, the address or the key: `sync::provider_failures`, both languages - `ODOO_REFUSED_TOKEN`
(401), `ODOO_REFUSED_ACCESS` (403), `ODOO_REFUSED_REQUEST` (400), `ODOO_FAILED` (5xx, its status),
`ODOO_ANSWERED` (any other status), `ODOO_TOO_MANY_CALLS` / `_TWICE`, `ODOO_UNREACHABLE` / `_WITHIN`,
`ODOO_NO_ANSWER_WITHIN`, `ODOO_UNSENDABLE`, `ODOO_NOT_HTTPS`, `ODOO_NOT_JSON`, `ODOO_ANSWER_NOT_LIST`,
`ODOO_ITEM_WITHOUT_ID`, `ODOO_ANSWER_TOO_LARGE`. A reason stored under a code this version no longer has (the
custom API's paging ones), or with values it does not carry, is shown as "The provider could not be read." - never
its JSON.

**As built (2026-11-10, the read part):** `OdooAdapter` makes exactly these calls; the webhook below is not built
yet - the notice receiver still takes the old signed `{"codes": [...]}` call and the Provider page still describes
it, both rewritten once Odoo's side is set up and its sample payloads are in this text.

**The webhook - theirs to ours** (owner, 2026-11-09) - **[WAITING: built once Odoo's side is set up]**: two automation rules in Odoo, each using Odoo's built-in
**Send Webhook Notification** action, both to the same address, one per store:

`POST https://<our domain>/sync/notify/<store id>/<secret>`

| Rule | Model | Fires when | Field sent |
|---|---|---|---|
| Prices | `product.template` | Sales Price (`list_price`) is updated | `product_variant_ids` |
| Stock | `stock.quant` | Created, or Quantity or Reserved Quantity updated | `product_id` |

Odoo's body holds `_action`, `_id`, `_model`, `id` and the fields selected. **We take the codes only from the
field its `_model` names above**, never `_id`, which is not a variant's id on those models. *(The exact shape of
`product_variant_ids` waits on the two Sample Payloads from Odoo's screen; [PENDING] until they are in this text.)*

**The secret** is in the address because this Odoo action cannot sign a call or add a header. It is **generated
by us, one per store**, letters and digits only, 32 to 128 characters (`openssl rand -hex 32`), typed by a Super
Admin on the Provider page (§1.2), and pasted into both rules. Compared in constant time. The host's access log
may hold it; our own logs do not.

**Notice, then read - kept, and why**: a webhook only says which codes changed. We then read their price and stock
through the API with our token. So a forged, late or repeated call can never set a price or a stock: at most it
makes us read the current values once more, which changes nothing that has not changed (§1.3, §1.4, §1.5).

Answers: `202` taken · `401` a wrong secret · `422` a body naming no code, or a `_model` not above · `429` too many
(at most 600 a minute per store), the hourly read covers it.

---

## 3 · Use cases

| Use case | Permission | Scope |
|---|---|---|
| `WireStore` / `ChangeConnection` — the provider, address, key, secret and adapter fields; tested first | **`sync.connection.manage`** — reserved, held by Super Admins only (as `platform.store.switch` is) | That store |
| `UnwireStore` — §1.8, with the count first | `sync.connection.manage` | That store |
| The Sync report and its count (`ViewSyncReport`, `CountSyncReport`); the page of reads and each read's page (`ListSyncReads`, `ViewSyncRead`, §9.3 #19) | **`sync.report.view`** | That store |
| `RetryEntry` (one entry's code; a failed read's, the store) · `SyncNow` (the store) · `DismissEntry` / **Leave it** (never a failed read's, §9.3 #23) | **`sync.read.run`** | That store |
| `ReceiveNotification` — the provider's call (§1.3) | The signature, no staff | That store |
| `ReadStore` (Notified, Hourly, Nightly, Now, One code) · `PruneSyncLog` | System (reserved): `sync.read.scheduled`, `sync.log.prune` | — |

The permissions sit in a new **Sync** group in the role editor (§9.2 #13). Every change of a connection is audited (never
the key or the secret themselves), in both languages.

---

## 4 · State machines

**A store's connection:** `NOT WIRED` → (WireStore, test passes) → `OK` ⇄ `FAILING` (a read fails
after its retries / a read succeeds) → (UnwireStore) → `NOT WIRED`.

**A read:** `QUEUED` → `RUNNING` → `DONE` | `FAILED` (after its retries).

**A report entry:** `OPEN` → `CLOSED` (by a read, by staff, by unwiring).

### 4.1 The admin screens (stage 5's screens)

**Written 2026-10-18, detailed 2026-10-19**, with Pricing's and Inventory's, on the owner's answers (a Sync
section in the menu; the Sync Report and the Provider page; every detail settled before building; S1-S8
accepted). Every **(Qn)** is answered (owner, 2026-10-19; pricing.md §9.4). **Everything pricing.md §4.3.1 says holds here.**

#### 4.1.1 What every Sync screen keeps

- **Kinds' badges** (§1.6): **Unknown Code** gray · **Not at Provider** gray · **Archived** gray · **Off or
  Draft** gray · **Offer Stopped** amber ("Offer": pricing.md §4.3.1) · **Bad Value** gray · **Read Failed** red · **Discount Skipped**
  amber.
- **Reads**: kinds **Notice**, **Hourly**, **Nightly**, **Now**, **One Code**; states **Waiting** gray,
  **Running** blue, **Done** green, **Failed** red. A store: **Working** green, **Failing** red, **Not Wired**
  gray.
- **A failure's text (Q31)**: Sync's own reasons are kept as **a code** and written in the page's language -
  "Stopped: the store was unwired or wired again." · "Stopped: its worker went away." · "The store was
  unwired." · "Superseded: a read of the same kind is waiting." · "Failed: see the failed jobs screen." - and
  **the provider's own reason** is shown under "The provider said:", in `dir="auto"`: an adapter's reason
  kept as a code and its values (Odoo's, §2.4), written in the page's language (stage 5 step 10),
  else its words as they came - a reason stored before the codes too.
- **Toasts**: "Read queued" · "Entry dismissed" · "Store wired" · "Connection changed" · "Store unwired".
- **Words**: `src/Modules/Sync/Presentation/lang/{ar,en}/admin_report.php`, `admin_provider.php`,
  `menu.php` (Q42). §1.6's and §3's "Leave it" becomes **Dismiss** (Q28).

#### 4.1.2 Where they are

`Presentation/admin-routes.php`, `sync.admin.*` (Ziggy, deptrac `AppHttp`); pages under
`resources/js/pages/Sync/Admin/`. **The menu** (S6): Platform's `AdminMenu`, a **Sync** group after
Pricing, icon `sync` (Lucide's `RefreshCw`):

| # | Entry | Address | Offered for |
|---|---|---|---|
| 10 | Sync Report · تقرير المزامنة | `/admin/sync` | `sync.report.view`, with **`SyncReportCount`** (new `MenuCount`: the open entries over the stores the reader views, one query) |
| 20 | Provider · المزوّد | `/admin/sync/provider` | `sync.connection.manage` (Super Admins) |

#### 4.1.3 The reads

| Query | Answers |
|---|---|
| `SyncStatus` (new, S8; `sync.report.view`) | the provider's name, the state with its reason, **Last Read** - the newest read that finished successfully, of any kind (owner, 2026-10-19: option A - a failed read shows as Failing with its reason, never as the last read) - and **Last Full Read** (Q29), a read waiting or running (its kind and start) |
| `ViewSyncReport` (extended) | each entry's size values; for a stopped sale or a skipped discount its description and whether it still exists (Pricing's `salesNamed`, `discountsNamed`) (Q37) |
| `ListSyncReads` (extended) | who asked, by name (Platform's `StaffNames`) (Q36); a failed read's changes counted from its lines (Q30) |
| `ViewSyncRead` (extended) | each section paged on its own (`?section=&page=`), the codes asked for as a section, 100 a page (Q32); the read's store code |
| `ViewConnection` (extended, S7) | the last full read; the notice address and what the provider must send |
| `SyncActionsForReader` (new) | per store: may view, may run, may wire; whether a Now read waits; `mayViewProducts`; the reasons |

**Built (stage 5's screens step 6, 2026-10-19)** - the reads as Application queries answering page-facing
views, every moment ISO 8601, a price written as Pricing writes money; the routes (`sync.admin.*`), their
controllers and page data, the menu's two entries and the words; the pages are placeholders until step 7:

- `SyncStatus`: `WORKING`, `FAILING` (its reason) or `NOT_WIRED`; Last Read is the newest read **done**, by
  its end; Last Full Read the start of the last full read that worked (`connections.last_full_read_at`); the
  read running, else the first waiting.
- **Show More** pages by a cursor (the last row's time and id): Problems by when last seen, Reads by when
  asked. A cursor that is not one is refused (`after`). A read's sections page by number (`?page=`).
- **Q31**: Sync's own reasons are stored as codes - `STOPPED_REWIRED`, `WORKER_GONE`, `UNWIRED`, `SUPERSEDED`,
  `JOB_FAILED` - in the same columns as before (a migration turned the sentences into codes); anything
  else is the provider's words. **Q34**: a setting is refused as `settings` naming it (`rules.setting`), and
  the Provider form puts it under its own box (`errors["settings.<name>"]`).
- `SyncActionsForReader` also answers `mayViewOffers` (any of Pricing's three jobs), so a link to an offer
  or a discount is drawn only for whoever may open it (pricing.md §4.3.1).
- The provider's adapter no longer answers `ready()` (Q38, removed 2026-12-05 with the "being built" note, the
  placeholder sweep): Odoo's adapter is built to §2.4, and a Super Admin wires a store - its test call first (§1.2).
- **A code twice in one read** (§2.4): the read's values are gathered by code before anything is written, so
  both are skipped however far apart they come; the size's `BAD_VALUE` keeps both (`detail.twice`). A code we
  do not have stays `UNKNOWN_CODE`, once (a `BAD_VALUE` names a size of ours, §5). The entry keeps the first five
  values sent and how many came (`count`).
- **The review's points (2026-10-19)**: an off store is refused (`StoreOff`, §7) in every read and action to
  whoever may not switch stores; Retry is refused on Offer Stopped and Off or Draft (`EntryNotRetryable`,
  §7; Q27); an entry about no size of ours (Unknown Code, Read Failed) says nothing of its size
  (`sizeExists` null); a failed read's audit entry keeps its code and, beside it, the English sentence
  (`reason`) - the audit log shows a module's values as recorded, never phrased. **The budget, in its
  worst case** (an offer stopped, a discount skipped, a bad value, an unknown code, a failed read, several
  askers): the page's sizes are read once and handed to Pricing's `salesNamed` (pricing.md §2.1), and every
  store's wiring and waiting Sync Now reads are one query - each page's own queries, for a reader of one store
  and for a Super Admin alike: Problems 12, Reads 6 (step 7 added the open entries' count, for the Problems tab's trigger), a read 8, its Stock 8, its Reported 13, Provider 5. (The
  frame's Low Stock count, counted live until a store's count is kept, asks Sync's `StoreWiring` binding; it is
  the frame's, not the page's, and is left out as Inventory's own test leaves it out.)

**Built (stage 5's screens step 7, 2026-10-19)** - the three pages as Y1-Y3 say, from shadcn's and the panel's
shared parts. As built: the Problems tab's trigger keeps its count while Reads is shown (`ListSyncReads` also
answers the open entries); a Bad Value's entry names the value refused (`detail.refused`: `price`, `stock` or
`both`) and its Detail says each - the stock not whole, below 0 (kept as 0), or more than a size can hold;
Codes Asked is a tab only for a Notice or One Code read; a refused connection form keeps neither the key nor
the secret, a refusal naming a box is said under that box only, and Cancel takes the refusal away.

**The review of step 7 (2026-10-19)**: a read's end and its failure are each one transaction with their audit
entry - a queued job runs in none, and the audit log refuses an entry outside one; the failure itself (the last
attempt's, or a worker gone) is failed, reported and audited together, so none of it stays without the rest and
a read whose failure could not be recorded is found again; each locks the connection before the read, in Unwire
Store's order, so the two never deadlock; a read Unwire Store stopped is failed and audited once, by Unwire Store.

#### Y1 · Sync Report - `/admin/sync?store=&tab=problems|reads&kind=`

- **Subtitle**: "What the provider's reads found, and every read of this store."
- **Main action**: **Sync Now** (`sync.read.run`, a wired store). Pressed while a read runs, it queues one
  more to follow; disabled only while a Now read already waits: "A read is already waiting." (Q26) →
  "Read queued".
- **The status line** (`SyncStatus`), above the tabs: the provider ("Odoo"), the state badge, "Last read 12
  minutes ago" - the newest read that finished successfully, of any kind (owner, 2026-10-19: option A - a
  failed read shows as Failing with its reason, never as the last read) - and "Last full read last night at
  02:00" (`Time`), and when one waits or runs: "A read is running, started 2 minutes ago." **Failing**: a red `Note` - "The provider said: …" - and "Press Sync Now
  once the provider is back."
- **A store not wired** (Q35): the status line **Not Wired** - "This store is not wired to a provider." - with
  **Wire Store** for a Super Admin (Y3); **no Problems tab**: the page shows Reads (kept 90 days),
  read-only; `?tab=problems` shows Reads.
- **Tabs** (in the address, nouns): **Problems** (its count in the trigger) · **Reads**.
- **Problems** (`ViewSyncReport`, 50 at a time, latest seen first): a kind filter (`NativeSelect`: **All
  Kinds**, then the nine, each with its count).
  - **Columns**: **Kind** · **What** - the product and size with its code, the product a link to its page's
    Stores tab (when the reader may view products); or the provider's code (mono) for one we don't have ·
    **Detail** · **First Seen** · **Last Seen** · ⋯.
  - **Detail per kind**: Unknown Code - the price and stock sent; Not at Provider - "The provider has no such
    code."; Archived - "Archived here; the provider still sends it."; Off or Draft - the price sent, "Make
    the product ready and switch the size on to sell it at this price."; Offer Stopped - the sale (a link to
    P2 `?sale=`; "Offer removed" when it is gone, Q37) and what the provider's price did, taking the size past
    the ceiling: **Left** "The size left the offer." / **Ended** "The offer ended." / **Removed** "The scheduled
    offer was removed."; Bad Value - what came ("0", "12.5", "−3") and what was kept; Read Failed - the read
    (a link to Y2) and its reason; Discount Skipped - the discount (linked; "Discount removed" when it is
    gone, as Q37 says of an offer - owner, 2026-10-19) and "Past the ceiling at the provider's price."
  - **The ⋯ menu** (`sync.read.run`): **Retry Read** - reads that size's code again (a One Code read) →
    "Read queued" - for every kind but **Offer Stopped** and **Off or Draft**, which a read never closes; those
    offer **Open Offer** / **Open Product** instead (Q27); a **Read Failed** entry's Retry Read is a whole read
    of the store, as Sync Now. A size deleted since: Retry Read disabled, "This size no longer exists.
    Dismiss the entry instead." Separator; **Dismiss Entry…** (Q28) - every kind but Read Failed, where it is
    disabled: "Closes by itself when a read works." It asks "Dismiss Entry" · "It leaves the report, and
    comes back if a read finds it again." · **Dismiss Entry** → "Entry dismissed".
- **Reads** (`ListSyncReads`, 50 at a time, newest first): **Kind** · **State** · **Asked By** (a name; "The
  System"; a merged Notice or One Code read shows who asked first) · **Started** ("—" while waiting) ·
  **Took** ("2 min 14 s"; "—" until done) · **Prices** · **Stock** · **Skipped** (Q30) · **Codes** ("3"; "—"
  for a whole read). The row opens Y2.
- **Empty**: Problems - "No problems" · "The provider's last reads found nothing to look at." Reads - "No
  reads yet" · "Reads appear here once the store is wired."

#### Y2 · A read - `/admin/sync/reads/{id}?section=&page=`

- **Breadcrumb**: Sync Report › the store's code › "Read of 18 Oct 2026, 02:00" (store time).
- **Header** (`Description`): Kind · State · Asked By · Queued · Started · Finished · Took · the counts; a
  failed read's reason as Y1 writes it.
- **Sections as tabs** (Q32), each 100 a page with Show More: **Prices Changed** (Product · Size · Code ·
  From → To, money as Pricing's) · **Stock Changed** (the same, whole numbers) · **Reported** (as it was that
  day, §9.3 #22: Kind · What · Detail, as Y1's) · **Codes Asked** (a Notice or One Code read; mono).
- **Not there** - pruned after 90 days, another store's, or never one (§9.3 #29): the not-found page, "This
  read isn't available."

#### Y3 · Provider - `/admin/sync/provider?store=` (Super Admins)

- **Subtitle**: "Where this store's prices and stock come from."
- **Until a provider's connection is built** (Q38): a `Note` - "The Odoo connection is being built. Wiring a
  store works once it is ready." The form is drawn; its test is refused with the adapter's reason. Odoo's is
  built (2026-10-20, §2.1): the note is not shown.
- **A store not wired** - a `Card` **Wire Store**: **Provider** (`NativeSelect`: Odoo) · **Address** ("https://
  example.odoo.com/json/2/product.product/read", the API's full address (amendment 6); said by the server under
  the box, §2.4 - "Type the API's full address, its path included: https://example.odoo.com/json/2/product.product/read."
  · "Odoo's address can't hold a query (?) or a fragment (#)."; as typed: "Address must start with https://." ·
  "Address needs a host." · "Address can't hold spaces, a name or a password." · "Type the API's full address, its
  path included." · 500 characters) · **the provider's settings** - its own fields (none for Odoo, §2.4), each
  refused by its own name (Q34) · **Key** and **Webhook Secret (optional)** ("Only for Odoo's webhook. Leave it
  empty if you don't use one.") (`PasswordInput`, 1,000 characters). **Test and Wire Store** (main): `loading` "Testing…" while the test read runs (up to 10
  seconds); a failure under the form - "Failed to read the provider: <its reason>" - saves nothing; success
  → "Store wired", the page shows the wired store, a Now read is queued.
- **A wired store** - a `Description`: Provider · Address · its settings · **Key and Secret**: "Set", or "Key set · no webhook secret" (amendment 6) ·
  **Last Changed** (any change of the connection, Q33) · State (badge; the reason when failing) · Last Read
  · Last Full Read · **Notice Address** (S7), only when a secret is stored (amendment 6): `https://…/sync/notify/<store id>/<secret>` with a `CopyButton`, the
  word `<secret>` left as it is since the secret is never shown again (§1.2), and under it: "Paste this into both
  Odoo webhooks, with this store's secret in place of <secret>." (both languages).
- **Change Connection** (main): the card turns into the form, filled, **Key** and **Secret** empty ("Leave
  empty to keep the current key. A new address needs it typed again." · "Leave empty to keep the current secret.");
  a new address
  with the key left empty is refused under that box (§1.2; owner, 2026-10-20; the secret is never asked again,
  amendment 6); with no secret stored, the secret's box shows its "Only for Odoo's webhook…" line instead; **Test and Save Connection** tests again → "Connection changed" and a
  Now read is queued; **Cancel** returns.
- ⋯ **Unwire Store…** (destructive, last): `DestructiveActionDialog` - "Unwire Store" · "12 sizes stop being
  orderable: with no provider every size counts on its stock, and these have none free." (or "No size stops
  being orderable.") · "Prices and stock the provider wrote stay. Staff set them here again from now on." ·
  typing the store's code to confirm · **Unwire Store** → "Store unwired".

---

## 5 · Tables

Schema `sync`. Store-scoped rows name their store in every query; CHECKs on nullable columns are
written so a NULL cannot slip through.

| Table | Columns |
|---|---|
| `sync.connections` | `store_id` PK FK `platform.stores` RESTRICT · `provider` CHECK (`ODOO`) · `address` · `settings` jsonb (the adapter's fields) · `key_encrypted` · `secret_encrypted` NULL (no webhook secret, amendment 6) · `state` CHECK (`OK`, `FAILING`) · `last_full_read_at` NULL (`last_read_at`, the time the hourly read asked from, dropped 2026-11-10: Odoo's API reads everything each hour) · `last_error` NULL · `created_by` · `created_at` · `updated_at` |
| `sync.reads` | `id` ULID PK · `store_id` · `kind` CHECK (`NOTIFIED`, `HOURLY`, `NIGHTLY`, `NOW`, `CODE`) · `requested_by_type`, `requested_by_id` NULL (staff only, and never for a notice's or the hour's read) · `state` CHECK (`QUEUED`, `RUNNING`, `DONE`, `FAILED`) · `prices_changed`, `stock_changed`, `skipped` int ≥ 0 · `error` NULL · `queued_at` · `started_at` NULL · `finished_at` NULL · `codes` jsonb NULL (a notified or one-code read's codes, a list; no other read has them) · **one running per store, one full read of each kind waiting** (unique partial indexes, so two workers never both win) — deleted 90 days after it finished |
| `sync.read_lines` | `id` bigint PK · `read_id` FK `sync.reads` CASCADE · `kind` CHECK (`PRICE`, `STOCK`) · `variant_id` (no key) · `code` NULL · `before` NULL · `after` — each price and stock number a read changed (§9.3 #19), deleted with its read |
| `sync.read_reports` | `id` bigint PK · `read_id` FK `sync.reads` CASCADE · `kind` · `code` NULL · `variant_id` NULL · `sale_id` NULL · `detail` jsonb — what each read reported, as it was that day (§9.3 #22), deleted with its read |
| `sync.report_entries` | `id` bigint PK · `store_id` · `kind` CHECK (the nine of §1.6, with `DISCOUNT_SKIPPED` (§9.3 #17) and `CAMPAIGN_SKIPPED` (§9.5 amendment 2; its `detail` naming every run skipping the size, `runs`)) · `code` NULL · `variant_id` NULL (no key: a deleted size keeps its entry) · `sale_id` NULL · `detail` jsonb · `opened_at` · `seen_at` · `announced_at` NULL (when staff were told of it, §9.3 #18 - each entry once) · `closed_at` NULL · `closed_by` NULL (`READ`, `UNWIRED`, `CATALOG`, `PRICING` or `STAFF:{id}`) · one open entry per (store, kind, code, size) — a unique partial index · deleted 90 days after closing |

---

## 6 · Events

| Consumed | From | Sync |
|---|---|---|
| `VariantCodeCorrected` | Catalog | In a wired store, a One-code read of the size's new code |
| `StoreListingChanged`, `ProductMadeReady` | Catalog | An off or draft size's entry closes once the size is switched on in a wired store and its product is ready (`CATALOG`) |
| `DiscountReachChecked` | Pricing | A "discount skipped" entry of a size now reached closes at once (`PRICING`; §9.3 #28) |
| `CampaignReachChecked` | Pricing | A "campaign skipped" entry of a size no run skips now closes at once (`PRICING`; §9.5 amendment 2 (b)) |

| Published | When | For |
|---|---|---|
| `SyncNeedsAttention` (`eventId`, `storeId`, `readId`, `opened` - a count by kind, `occurredAt`) | A read ends - done, or failed after its retries - and the store has open entries of `SALE_STOPPED`, `DISCOUNT_SKIPPED`, `CAMPAIGN_SKIPPED` (§9.5 amendment 2 (c)) or `READ_FAILED` not yet told of, whichever read opened them; each entry told once (`announced_at`) - another sale stopped, or discount skipped, on the same size told again (§9.3 #25) - one event a read, after the change commits | Ops: the store's holders of View the Sync Report who chose Sync problems (access.md amendment 71; §9.3 #18) |

Pricing and Inventory tell Catalog of every change themselves.

---

## 7 · Errors

Every error extends `SyncError` → `DomainError` ("sync.*"), with both languages.

| Error | Category | When |
|---|---|---|
| `ConnectionFailed` | INVALID | Saving a connection whose test read fails — its reason named |
| `AlreadyWired` | CONFLICT | Wiring a store that is wired |
| `NotWired` | CONFLICT | Sync now, Retry or unwiring in a store with no connection |
| `ReadRunning` | — | never thrown: a second read waits (§1.3) |
| `EntryNotFound` | NOT_FOUND | Retrying or dismissing an entry that is not there |
| `ReadNotFound` | NOT_FOUND | A read's page for a read that is not there (pruned after 90 days, or never one) |
| `SizeNotFound` | NOT_FOUND | Retry on an entry whose size was deleted since (§9.3 #24) |
| `EntryNotDismissable` | CONFLICT | Dismissing a failed read's entry: it closes when a read works again (§9.3 #23) |
| `EntryNotRetryable` | CONFLICT | Retry on an Offer Stopped or an Off or Draft entry, which a read never closes (Q27): staff open the offer or the product instead (screens step 6's review, 2026-10-19) |
| `StoreOff` | FORBIDDEN | A Sync read or action - the report, a read, Sync now, Retry, Dismiss, the Provider page and its changes - in a store that is off, by someone who may not switch stores (pricing.md §4.3.1 Q1, shared by every stage 5 screen; screens step 6's review, 2026-10-19). The system's own reads of an off store go on (§1.1 rule 8) |
| `InvalidSyncInput` | INVALID | A store that does not exist, an address that is not HTTPS, an empty key (the secret may be empty, amendment 6), a provider we do not have — named by its field; an address also by the rule it broke (`address_https`, `address_malformed`, `address_query`, `address_no_path` - Odoo's is the API's full address, amendment 6; §2.4); a host that is, or resolves to, a loopback, private, link-local, unique-local or unspecified address (`address_internal`; §2.4); a secret that is not 32 to 128 letters and digits (`secret`, rule `secret_format`) - **[WAITING: built with the webhook, §1.2]** |

A notification with a bad signature or an old timestamp is answered `401` with no body: it is not a
staff error.

---

## 8 · Test scenarios

1. **Wiring**: only a Super Admin; the test read must pass; the key and secret encrypted, never
   returned; a full read queued; the store wired at once (Pricing and Inventory refuse hand changes).
2. **Notifications**: a good signature queues one read of those codes; a wrong signature, an old
   timestamp or too many calls refused; the call itself never reaches the provider.
3. **Prices**: a new price applied (source `PROVIDER`), unchanged changes nothing; unknown code,
   archived, 0, too many decimals — each reported and skipped; off and draft sizes
   priced, left as they are, listed; a price past the ceiling stops the sale on that size (one-size
   sale ended or removed), reported.
4. **Stock**: a new number a `PROVIDER` movement; the same number nothing; a retried read counted once;
   a fraction skipped; below 0 kept as 0; the returned extra back to 0; orderable and "last pieces"
   pushed.
5. **Reads**: hourly, nightly, Sync now, one code; one read per store at a time; the nightly read
   reports our sizes the provider does not know.
6. **Failures**: retried 3 times then `FAILING` and reported; one bad code skips only itself; a crash
   mid-read keeps the batches written.
7. **The report**: one open entry per kind and size; closing by a read, by staff, by unwiring; the
   count; only `sync.report.view` holders; 90 days then gone.
8. **Unwiring**: the count shown first; nothing cleared; hand changes allowed at once; orderability
   worked out again; the returned extra added.
9. **Isolation**: two wired stores — a read, a failure or unwiring in one changes nothing in the other.
10. **Permissions and audit**: every use case's permission in that store only; one audit entry per
    read; a connection's change audited without the key.

---

## 9 · Questions

### 9.1 The provider's team - answered (owner, 2026-10-19)

The owner answered the questions sent to the provider's team (2026-10-13); several had been settled
already (§9.2 #9: the base price only, nothing written back).

| # | Question | Answer |
|---|---|---|
| 1 | Standard API or one built for us; a test copy | **Replaced 2026-11-09: Odoo's own API, §2.4.** Before that: **A custom API built for us**: our code runs in their Odoo, shaped as we write it (§2.4, to be written and accepted). **No test copy** (owner, 2026-10-19): we only read, and a read changes nothing in Odoo - the adapter is tested against the live account before the store opens |
| 2 | How we sign in, per store | **Each store is its own Odoo account** - its own address, database, token and prices; **no two stores share a token**. A **token per store**, typed on the Provider page by a Super Admin (§1.2); how it reaches the Super Admin is outside the system |
| 3 | The calls, fields, examples | **Ours to write** (§2.4); they follow it |
| 4 | The code; one per size? | **One code per size (variant)**; Odoo keeps only the name, code, price and stock - **we read price and stock by code, nothing else**. Their codes are **3 or 4 digits** (`123`, `1234`); **sent as text** exactly as kept, compared as written (§9.2 #15) |
| 5 | Currency, VAT | **No currency** (one account = one store and region, its price in the store's currency); **no VAT, no discount: the base price only** (§9.2 #9). VAT, offers, discounts and shipping are ours |
| 6 | Which stock | **Available to order, per size**; warehouses are not ours to see (inventory.md §9.1 #1) |
| 7 | Changed since a time; how many | **Replaced 2026-11-09: no, the hourly read reads everything (§2.4).** Before that: **Yes**, besides the hourly read; **about 700 products**, growing |
| 8 | Limits, hours to avoid | **No hours to avoid**; calls within Odoo's own policy: *"throttled calls are typically acceptable for unsustained usage at a rate of 1 call/second, with no parallel calls"* (Odoo Cloud Acceptable Use Policy, odoo.com/acceptable-use) - the adapter makes **one call at a time per store, at least 1 second apart**. The limit counts calls, not products: **one call answers many products** (a page of up to 1,000 - about 700 today, so a full read is one call) |
| 9 | Their notice | **Replaced 2026-11-09: Odoo's webhook with a secret in the address (§2.4).** Before that: **Our format accepted** (§1.3, as written in the 2026-10-13 request): `POST /sync/notify/{store id}`, `{"codes": [...]}`, signed with the store's secret. **Their server's clock must be right**: the timestamp is universal seconds (the same number in every time zone), refused when more than 5 minutes off; the times staff see stay in each store's own zone (KSA: Riyadh time) |
| 10 | Writing to Odoo | **Never** - nothing is written to the provider (§9.2 #9; inventory.md §1.9) |

### 9.2 Answered (owner, 2026-10-13)

| # | Question | Answer |
|---|---|---|
| 1 | How we learn of changes | **The provider notifies us of price and stock changes**, plus **Sync now**, a **nightly** full read and a light **hourly** read (§1.3) |
| 2 | The provider's price takes a sale past the ceiling | **Take the price, stop the sale on that size, report it** (§1.4 #5) |
| 3 | Unwiring | **Keep the last prices and stock; the store is unwired at that second and staff own everything** (§1.8) |
| 4 | Codes of off, draft and archived sizes | **Off and draft: take the values, stay as they are, listed for staff; archived: skipped, listed** (§1.4, §1.5) |
| 5 | Who is told, where | **A Sync report page per store with a menu count** (§1.6) |
| 6 | Where the key is kept | **Encrypted in our database** with the app's key, typed by a Super Admin, never shown again — the notification secret too (§1.2); CONVENTIONS.md's rule on secrets gets this written exception |
| 7 | How long the report and the log of reads are kept | **90 days** (§1.6) |
| 8 | "Our invoice shows the base price and the price after discount" | **Our order page, confirmation email and receipt show both**; tax invoices stay outside — the Sales spec (stage 6) |
| 9 | What is read from the provider | **The base price only**, and stock; every sale and discount is ours, never written to the provider (§1.1) |
| 10 (A) | Saving a connection whose test read fails | **Refused**, the reason shown (§1.2) |
| 11 (B) | A provider stock number below 0, or not whole | **Below 0 kept as 0; not whole skipped**; both reported (§1.5) |
| 12 (C) | Unwiring: a stock-dependent size's returned extra | **Added into its stock** (a `CORRECTION` movement, noted with Inventory's own code `UNWIRED`, written in the page's language - inventory.md §1.6, stage 5 step 10; before, the text "unwired") (§1.8) |
| 13 (D) | The permissions' place in the role editor | **A new "Sync" group** holding View the Sync Report and Run Sync Reads; wiring stays Super Admin only (§3) |
| 14 (E) | Notifications per store | **At most 60 a minute, up to 1,000 codes each**; one refused is answered "too many" and the hourly read covers it (§1.3) |
| 15 (F) | How codes are compared | **Exactly as written, spaces trimmed** (`0123` ≠ `123`) (§1.1) |
| 16 (G) | A sale stopped on a size | **The size leaves the sale; a sale left with none ends (running) or is removed (scheduled)**, audited as Sync's and reported (§1.4) |

### 9.3 Answered (owner, 2026-10-17) — while Sync was being built

Category discounts (pricing.md §1.12) came after this spec; these answers fill the gap and add two
things the owner asked for. They change §1.4 #5, §1.6, §3 and §5 as below.

| # | Question | Answer |
|---|---|---|
| 17 | The provider's price takes a running or scheduled **fixed-amount category discount** past the store's ceiling on a size (a percentage one goes as deep on every price, so a price never does that) | **The price is taken; the discount skips that size** while it would be too deep — as it already skips a size it would take to 0 — and reaches it again by itself once the price allows. The rest of the category keeps the discount. Reported: a new kind **`DISCOUNT_SKIPPED`** (the size, the discount), closed when the discount reaches the size again, or by staff. Only in a wired store: elsewhere staff setting such a price are still refused (pricing.md §1.12). |
| 18 | Who is told when the provider undoes staff's work | **A panel notification** to staff holding **View the Sync Report** in that store — a new staff notification topic, switched off like the others — when **a sale stops on a size (`SALE_STOPPED`), a discount skips a size (`DISCOUNT_SKIPPED`), or a read fails after its retries (`READ_FAILED`)**. Every other entry waits on the report and its count. |
| 19 | Seeing each read | **A page of the store's reads** — when, which kind, who asked, how many prices and stock numbers changed, how many skipped — each opening on its sections: **prices changed** (before → after), **stock changed** (before → after), and **reported**; each line links to the product, the sale or the discount, to be changed there, as the bulk import's product page does. The provider's prices stay read-only. For staff with View the Sync Report. A read's lines are kept with the read: **90 days**, then deleted with it (a new table, `sync.read_lines`). |
| 20 | In a wired store, a size a fixed-amount discount already skips (#17): does it still block lowering the ceiling, or saving or adding a fixed-amount discount? | **No: it is skipped and named, not a reason to refuse** (owner, 2026-10-17). In a wired store the ceiling may be lowered and such a discount saved or added; the sizes it cannot reach are named on its page and in the Sync report. A percentage is still held to the ceiling as before. Elsewhere nothing changes: staff are refused (pricing.md §1.12). |
| 21 | Saving a connection tests it first (#10), but no call to the provider happens in a web request (§1.1 rule 4) | **One quick test read in the Super Admin's save, 10 seconds at most** — the one exception to rule 4; every real read stays a queued job. Saving (or changing the key) queues a full read at once (§1.2), and **Sync now** (§1.3) reads the store whenever staff know something changed, without waiting for the provider's notice. |
| 22 | A read's "reported" section: what that read saw, or the entries a later read took over | **Exact per read** (owner, 2026-10-18): each read keeps its own list of what it reported, as it was that day (`sync.read_reports`), deleted with the read after 90 days |
| 23 | Dismissing a failed read's entry | **Refused** (owner, 2026-10-18): it closes only when a later read of the store succeeds (§1.6); staff press Retry or Sync now |
| 24 | Retry on a failed read's entry, or on a size deleted since | **A failed read's: the whole store is read** (as Sync now); **a deleted size: refused**, "this size no longer exists", so staff dismiss it (owner, 2026-10-18) |
| 25 | A size already told of, then another sale stopped or another discount skipped on it | **Told again** (owner, 2026-10-18, accepting the recommendation): a different sale or discount is a new thing undone; the same one seen again by a later read is not told twice |
| 26 | A price in another currency than the store's | **The provider sends no currency** (owner, 2026-10-18): every price is the store's currency; §1.4 #3 and §2.1 say so |
| 27 | A burst of notices piling codes into the one waiting read | **Past 5,000 codes, one full read of the store instead** (owner, 2026-10-18), and 600 calls a minute at most from one address |
| 28 | A "discount skipped" entry once the ceiling is raised, or the discount changed or ended | **Closed at once** (owner, 2026-10-18): Pricing tells Sync when a discount reaches the size again |
| 29 | An entry or a read of a store the person holds nothing of Sync's in | **Not found**, as one that does not exist (owner, 2026-10-18): nothing tells them it is there; their own store's viewer pressing an action is still refused |

### 9.4 Proposals for the screens (2026-10-18) - built as written unless the owner says otherwise

| # | Proposal | Why |
|---|---|---|
| S6 | **A Sync section in the admin menu** (platform.md §9.4: `sync` joins the menu's business areas, after Pricing; its icon `sync`, Lucide's `RefreshCw`) | The owner chose the screens by module (2026-10-18); the permissions already sit in their own Sync group (access.md amendment 68) |
| S7 | **`ViewConnection` gains the last full read and the notice address** (to copy into the provider's settings) | The Super Admin wiring a store needs the address the provider calls; the last full read says when the night's read last worked |
| S8 | **`SyncStatus`**, a read for the report's viewers: the provider and its state, the last reads, the failure's reason - never the address, settings or key | The report's header needs the state; `ViewConnection` is the Super Admin's alone |

### 9.5 Amendments during the build

Changes to the spec accepted on 2026-10-13, each with the owner's agreement, applied in place in the
sections named.

| # | Where | Change | Source |
|---|---|---|---|
| 1 | §2.2 | **Reads and problems per day, for Ops' daily report** (ops.md §1.11 item 6: "stock reads from Sync and their problems"; ops.md §2.3). Sync's first Public contract: **`Modules\Sync\Public\Contracts\SyncApi::readsAndProblemsPerDay(list<StoreId> $stores, string $fromDay, string $toDay, DateTimeImmutable $until): list<SyncDayDto>`**. (a) **The day** is each store's own calendar day (`Y-m-d`) in its own time zone (Platform's `timezone`): from midnight to the next midnight - a day of 23 or 25 hours where the clocks change - and the day `$until` falls in is cut at `$until` (the moment the button is pressed, or the email's time; ops.md §1.11). `$fromDay` to `$toDay`, both included; a day that has not begun by `$until` in a store is left out for that store. (b) **One `SyncDayDto` per store and day**, in the stores' order given (a store named twice answered once), then by day, **zeros when nothing happened** - a store never wired too: `storeId`, `day`, `readsDone`, `readsFailed`, `readsStopped` (each a count per read kind - `NOTIFIED`, `HOURLY`, `NIGHTLY`, `NOW`, `CODE` - every kind present), `pricesChanged`, `stockChanged`, `skipped` (the day's totals over every read counted), `problemsOpened` (a count per report kind, the nine of §1.6 since amendment 2, every kind present), `complete`. Ops adds up the all-stores totals itself. (c) **A read counts on the day it finished** (`finished_at`, state `DONE` or `FAILED`); one waiting or running at `$until` is not counted. **Done**: `DONE`. **Stopped**: `FAILED` by Sync itself - `UNWIRED`, `STOPPED_REWIRED`, `SUPERSEDED` (§4.1.1, Q31) - which opens no Read Failed entry. **Failed**: every other `FAILED` read - the provider's reasons, `WORKER_GONE`, `JOB_FAILED`. A done read's prices, stock and skipped are its own counts; a failed or stopped read's are counted from what it wrote, as the Reads tab counts them (Q30). (d) **Problems are the report entries opened that day** (`opened_at`), per kind, `READ_FAILED` included; an entry already open and seen again that day is not counted again. (e) **Kept 90 days** (§1.6): a day that began more than 90 days before now answers what remains, with **`complete: false`**; every later day `true`. (f) **Who may call it**: module to module, no permission checked - Ops' use case checks `ops.report.daily` (as `InventoryApi`). An off store is answered too (§1.1 rule 8). Refused with `InvalidSyncInput`: a store that does not exist (`store`), a day that is not one or `$fromDay` after `$toDay` (`day`). (g) **A fixed number of queries** whatever the stores and days: the stores' time zones from Platform (`allStores`), one grouped query over `sync.reads`, one over `sync.report_entries`, each joined to the stores' day windows passed as one list. | Ops' daily report needs Sync's reads and problems for each store's own day (ops.md §1.11); Ops never reads Sync's tables (deptrac). | Owner, 2026-10-28 ("accept all recommended": entries opened that day per kind; a read on the day it finished; stopped reads counted apart; per state and kind with the day's totals; `complete: false` past 90 days) |
| 2 | §1.4, §1.6, §5, §6 | **A provider's price that makes a campaign skip a size** (content.md §1.7 #17, §9.4 A12; pricing.md §9.6 #5). Accepted with content.md; **built in Content PR 5** (2026-11-10): the entry's `detail` names every run skipping the size (`runs`, in id order), one rejoining leaves the others named, and a run new to an open entry tells staff again. The read writes its entries after Pricing's batch has committed, outside the store's lock, so it keeps only the runs Pricing still has skipping the size (`CampaignPrices::skippingRuns`): a run ended meanwhile is never named, re-opened or told again. An entry left naming no run is closed by `PRICING` (the coordinator's pick, 2026-11-10); the next read naming another run opens it again and tells staff. `DISCOUNT_SKIPPED` has the same window, but Pricing keeps no list of a discount's skips to read: left as it is. (a) **§1.4 #7**: a price that would take a scheduled or live campaign past the store's ceiling on a size is taken, and **the campaign skips that size** while it would be too deep, rejoining once the price allows, as a fixed-amount category discount (§1.4 #6). (b) **§1.6**: a new kind **`CAMPAIGN_SKIPPED`** — opened when a read makes a campaign skip a size, naming the size and the campaign (its run); closed by staff. **Open for the Pricing and Sync builders**: it is meant to close by itself when the size rejoins the campaign, or the campaign ends or is cancelled, but nothing yet tells Sync either moment; a discount's entry closes on Pricing's `DiscountReachChecked` (§6, §9.3 #28), and an event like it owed by Pricing is the likely way, settled when built. **Settled at the build (Content PR 5)**: Pricing's `CampaignReachChecked` (pricing.md §6.1) names the sizes it priced again and the runs still skipping them; Sync closes the rest, by `PRICING` (a read pricing the size within the ceiling closes it by `READ` too). **Not built yet**: the campaign's name and link in the Detail - the name is Content's and Sync has no arrow to Content; the entry keeps the run's id until a name source exists (PR 6). Its badge **Campaign Skipped** amber; its Detail "Past the ceiling at the provider's price." with the campaign named, a link when the reader may open it (both words for the wording review, reminder 16). (c) **`SyncNeedsAttention`** is sent for it as for `SALE_STOPPED`, `DISCOUNT_SKIPPED` and `READ_FAILED` (§6), so S4 reaches holders of `sync.report.view` by their switches (ops.md §1.6). (d) **§5**: `report_entries.kind`'s CHECK gains it, and the entry keeps the run's id in `detail`. Content's campaign page reads its skipped sizes from Pricing (pricing.md §9.6 #8, `CampaignPrices::skippedSizes`), not from Sync (the build coordinator's pick, 2026-11-10). | Owner, 2026-11-10 ("skip it from campaign so the new price active but no campaign and notice the staff about it so nothing is missed") |
| 3 | §1.2, §1.3, §1.4, §2.1, §2.4, Y3, §9.1 | **Odoo's own API replaces the custom one.** `POST` to the account's `/json/2/product.product/read` with `ids` and `fields`, a plain list back, in Odoo's names (`id`, `list_price`, `free_qty`), which stay in the adapter. Every full read asks by our own codes; the hourly read reads everything; products Odoo has and we lack are not reported. The webhook is Odoo's built-in action, two rules to one address per store, the secret in the address; 600 calls a minute per store. Gone: `/touchwood/v1`, `changed_since`, paging, the signature headers and `{"codes": [...]}`. | Odoo's team has an API already; the custom one was never built. | Owner, 2026-11-09 (the request and answer as pasted; codes are Odoo ids; missing ids left out; `list_price` without VAT; limit raised; "Yes, add a secret") |
| 4 | §1.2, §2.1, §2.4, Y3, §5, §7 | **The read part built** (2026-11-10): Sync Now, the hourly and the nightly reads call Odoo's `POST /json/2/product.product/read`. (a) **The address typed is the account's alone** (`https://<account>.odoo.com`); the path is Odoo's standard one and lives in the adapter; a path, a query or a fragment is refused under the box. (b) **500 ids a call**. (c) **Every full read asks every size not archived** (drafts and off sizes too), from Catalog's new `variantCodes` (catalog.md amendment 44). (d) **A code Odoo cannot have as an id** (a leading zero) is not sent; the night's read reports a switched-on one as Not at Provider. (e) **`403`** has its own reason, `ODOO_REFUSED_ACCESS`; an answer not a list, or an item with no whole-number id, fails the read (`ODOO_ANSWER_NOT_LIST`, `ODOO_ITEM_WITHOUT_ID`); the old paging reasons are gone. (f) `connections.last_read_at` dropped (the hourly read asked from it). (g) **The webhook waits**: the notice receiver is unchanged until Odoo's side is set up. | The owner's go for the read part (AskUserQuestion, 2026-11-10: "build the READ part now; the webhook receiver waits"); (a)-(f) are the build's picks within §2.4 | Owner, 2026-11-10; picks marked in the build's report |
| 6 | §1.2, §2.4, Y3, §5, §7 | **The full address and an optional secret** (flags-2026-11.md S6). (a) **The address box takes the API's full address**, its path included, and the read and the test call it exactly as saved; an address with no path is refused, `address_no_path` ("Type the API's full address, its path included: https://example.odoo.com/json/2/product.product/read.", F11). Reverses amendment 4(a). (b) **The secret is optional** ("Webhook Secret (optional)", "Only for Odoo's webhook. Leave it empty if you don't use one."); `secret_encrypted` may be empty. (c) **A new address asks the key again, never the secret** (F12): `secret_again` is gone. (d) **The Notice Address shows only with a secret stored.** (e) The migration gave Odoo's path to Odoo addresses saved as the account's alone (local and test rows only). (f) **A Super Admin can remove the secret** (owner, 2026-11-19): Change Connection's "Remove the webhook secret" tick empties it; the webhook is then off, the Notice Address gone, and only the hourly and nightly reads go on; audited as removed, never its value. | The owner's flagged list, answered 2026-11-17/18 | Owner, 2026-11-18 (flags-2026-11.md S6, picks F11, F12) |
| 5 | §1.2, §2.4, §7 | **The read's review** (2026-11-10). (a) **One id Odoo refuses** (`403`, `400`, another `4xx`; never `401` or `429`) is found by asking halves and reported as a `BAD_VALUE` naming the status (`provider_refused`); the rest of the read goes on; past 10 in a read, or every id of a read of more than one, the read fails. (b) **Ids past 2,147,483,647** (Odoo's int4) are never sent, as other codes that cannot be ids. (c) **An answer past 5 MB** stops (`ODOO_ANSWER_TOO_LARGE`). (d) **No host inside our network** (`address_internal`), checked as saved. (e) **One log line per read**: ids, calls, seconds. (f) A stored reason whose code is gone reads "The provider could not be read." (g) The secret's 32-128 rule (§1.2, §7 `secret_format`) marked as waiting with the webhook. | The build coordinator's review of the read part (PR #377) | The build's picks: the BAD_VALUE kind, 10 ids, 5 MB, a new reason code for (c), the check at save time only |
