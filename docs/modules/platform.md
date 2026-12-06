# Platform — Module Specification

**Status:** **APPROVED** by the owner, 2026-09-16. Changes from here on are amendments and need
the owner's agreement.
**Tier:** 3 (foundation). **Depends on:** nothing. **Needs from shared plumbing:** nothing (it
publishes events but consumes none, so the §5.6 event tables are not needed yet). **Build stage:** 1.
**Source:** `docs/HANDOFF.md` §1, §4, §5, §7.5, §10.3, §14, §17–§20.

Platform owns the things every other module needs before it can do anything: which stores
exist, what currency they use, their tax rate, configurable settings, uploaded media, and the
audit log. It also owns **store context** — how a request or a job knows which store it is in.

Items once marked **[ACCEPTED]** were design choices where the handoff is silent; all are accepted (owner, 2026-12-06). Items marked
**[DECIDED]** are the owner's answers to this spec's questions; §9 records them. Items marked
**[QUESTION n]** still need an answer.

---

## What this module does not own

| Concern | Owner |
|---|---|
| Staff users, roles, who may do what | Access |
| Per-store address formats | Access |
| Payment gateway configuration | Payments |
| Carriers and rate tables | Shipping |
| Loyalty configuration, discount ceiling, bank-transfer settings | Their modules, stored through Platform settings (§1.3) or their own tables |
| Invoices | The external accounting system (§12.6) |

---

## 1 · Aggregates and invariants

### 1.1 Store

A country storefront: `sa`, `eg`, `ae`, and any added later.

| Attribute | Invariant |
|---|---|
| `code` | 2–8 lowercase letters, never a reserved top-level path — such a store could never be reached. **[DECIDED 2026-09-18]** The reserved paths are a registry (`ReservedPaths`) every module adds to in its service provider's `register()`; Platform reserves `up`, `build`, `storage`, `admin`, `api`, builds the `{store}` route pattern from the registry at boot, then locks it. Creating a store with a reserved code is refused. Unique. **Immutable** — it is the URL segment (`brand.com/sa`) and part of every slug history. |
| `name` | Arabic and English both required and non-empty. |
| `country_code` | ISO 3166-1 alpha-2. **Immutable.** |
| `currency_code` | Must reference an existing currency. **Immutable** — every price, order and point balance in the store is denominated in it. |
| `tax_rate_basis_points` | 0–10000 (15% = `1500`). **[DECIDED 2026-09-18]** stored as basis points, an integer, so no DECIMAL and no float ever holds it. Changing it affects only quotes computed afterwards; orders keep their own snapshot (Sales). |
| `timezone` | A valid IANA identifier (`Asia/Riyadh`). Used at the presentation edge to show local times. |
| `position` | Display order in store switchers. |
| `is_active` | **On or off** (owner, 2026-10-01; §9.5). Only a Super Admin turns a store either way. A new store is created **off**. |
| `is_base` | **The base store** (owner, 2026-10-02): exactly one store carries the mark — seeded on KSA, never named in code (handoff §2 rule 2) — and it is **always on**: turning it off is refused. The mark is set by the seed and does not move. |

- **[DECIDED 2026-10-01, owner] A store is on or off**, which reverses the 2026-09-18 "no status
  column and no lifecycle" (handoff §1, §16). A store is still created **complete, in one command**
  — every required attribute at once — so it can never exist half-configured; but it is created
  **off**, and a Super Admin turns it on once its products, prices and stock are in. An off store
  is not visible outside the admin (§1.6).
- Stores are never deleted.

### 1.2 Currency

Global, not store-scoped.

| Attribute | Invariant |
|---|---|
| `code` | ISO 4217, three uppercase letters. Primary key. Immutable. |
| `exponent` | 0–6. **Immutable once any store uses the currency** — changing it would silently reinterpret every stored minor-unit amount. |
| `name` | Arabic and English both required. |
| `abbreviation` | Arabic and English both required — the letters, e.g. `ر.س` / `SAR`. Always available. |
| `sign` | Optional — the official currency sign as one Unicode character, e.g. `U+20C1`. |

`Money` never assumes an exponent (handoff §5.1); it is always read from this row.

**One currency, one store** (owner, 2026-10-06): a currency is used by **at most one store** — a unique key on `platform.stores.currency_code` — so two stores never share one (§9.7 #4).

**A currency no store uses — on or off — may be deleted** by a Super Admin; one any store uses
never is (`CurrencyInUse`), since a store's currency never changes (§1.1). The currencies screen
names the stores using each currency (§9.7, owner 2026-10-04).

**[DECIDED] How a price shows its currency:** the `sign` when the currency has one; otherwise
the `abbreviation` in the page's language. If a sign cannot be displayed — no Unicode character
yet, or the site's font has no glyph for it — the `sign` is cleared on the currency row and every
price falls back to the letters. That is a data change, never a code change or a deploy.

### 1.3 Setting

A configurable value, either global or for one store: OTP resend limits, points expiry days,
hours to verify a bank transfer, and so on.

- **Every key is declared in code by exactly one module** through a `SettingDefinition`:
  key, scope (`GLOBAL` or `STORE`), value type and validation rules, default value, and the
  permission required to change it. An undeclared key cannot be written.
- Keys are named `{module}.{area}.{name}` — for example `loyalty.points.expiry_days`. The prefix
  must be the declaring module.
- Values are validated against the definition on every write.
- **[DECIDED 2026-09-29] A text setting may be marked "may be empty"** (B2B step 5, §9.4): its value
  may then be the empty text — "not set yet" — and its default usually is. Every other text setting
  stays refused when empty. The rules still apply to a value that is not empty.
- **[DECIDED 2026-09-29] A module may show one line at the top of its section of the settings page**
  (B2B step 5, §9.4): what its settings add up to in the store the page shows, in the reader's
  language — Payments' says whether online payment and bank transfer are on (payments.md §1.2, moved from B2B). The module answers when the
  page is shown; Platform only places the line. It is shown with the section, so only to someone who
  sees one of its settings.
- Reading a declared key that has no stored row returns the definition's default. Reading a
  declared key never fails.
- A `STORE` key is never stored without a store, and a `GLOBAL` key never with one.
- **[DECIDED 2026-09-18] Never a secret.** API keys, passwords and credentials live only in server
  environment variables; a key with a segment that names one (`password`, `pass`, `secret`,
  `token`, `api_key`, `private_key`, `access_key`, `signing_key`, `encryption_key`, `hmac_key`,
  `passphrase`, `merchant_key`, `license_key`, `credentials`, even with more words after it, as in
  `secret_key_live`) is refused at boot. A key whose last segment is a policy about a secret — its
  length, lifetime, attempts or days (`password_min_length`, `token.lifetime_minutes`) — is not a
  secret and is allowed. A definition may be marked
  **sensitive**: the audit log then records only that it changed, never its values, because the
  log is kept forever. Admin screens must not display a sensitive value in full.
- **[DECIDED 2026-09-18] The rule for what is a setting:** a single tunable value is a setting.
  Anything with rows, relationships or its own lifecycle (carriers, gateways, address formats,
  free-shipping rules per store) is a table in its owning module.

### 1.4 Media

An uploaded file in object storage (handoff §5.5). Global, not store-scoped.

- The original file is immutable. Replacing an image means uploading a new Media.
- `checksum` is the SHA-256 of the original bytes. **[DECIDED 2026-09-16]** Uploading an
  identical **public** image returns the existing Media instead of creating a duplicate.
  **[DECIDED 2026-11-10, P10 (a)]** If that Media's variants **failed**, uploading it again is
  how the person asks for them again ("Upload this image again."): they are queued once more
  exactly as `RetryMediaVariants` queues them — `FAILED` → `PENDING`, `READY` when the job
  succeeds — audited as that retry, marked `by_upload`. The upload's own permission is enough: an
  upload through the library holds `platform.media.upload`, the permission Retry needs; a module's
  upload proves only that module's own permission, yet may retry an image first uploaded by
  someone else or another module. **That reach is intentional:** public files are shared by
  checksum, so the uploader holds the identical bytes and gets the same Media back anyway; the
  retry only queues variants again; the audit entry records `for_module` and `under_permission`,
  so the log says who asked and under what; and private files are never reached, because they are
  never deduplicated. Two uploads of it at once queue it once (each reads the row again under its
  lock). If the Media is deleted between the check and the lock, the upload stores the file anew,
  so it never returns a deleted id. An existing `PENDING` or `READY` Media is returned unchanged.
  **Private files are never deduplicated:** two companies uploading the same receipt get two
  separate Media, so neither ever sees the other's file name or shares its document.
- **[DECIDED 2026-09-16] Every original is kept private**, public images included: a phone photo
  carries metadata such as its GPS location. A public image is shown only through its variants,
  which carry no metadata. Until its variants are ready, it has no URL at all.
- Images get width and height recorded at upload, **as displayed**: a sideways phone photo
  records its upright size.
- Image variants — `thumb`, `card`, `detail`, `zoom`, each as AVIF, WebP and JPEG — are generated
  **once, after upload, by a queued job**. Never at request time.
  - **[DECIDED 2026-09-16]** Each size keeps the whole image and its shape (no cropping) and
    limits only the longest side: thumb 200px, card 600px, detail 1200px, zoom 2400px. A smaller
    original is never enlarged. Photos are turned upright and their metadata is stripped.
  - **[DECIDED 2026-09-18]** Quality: AVIF 60, WebP 80, JPEG 82 (progressive). Transparent areas
    become white in the JPEG copy.
  - **[DECIDED 2026-09-18]** Only **public** images get variants. Private files
    (documents, receipts), including private JPEG and PNG, are served as uploaded: variants exist
    for CDN display, and private files never go through the CDN.
  - The job tries three times; then the image is `FAILED` and staff can retry it, or upload the
    same image again (above).
    **[DECIDED 2026-09-18]** It waits 10 seconds before the second try and 60 before the third,
    and each try is stopped after 80 seconds.
  - **[DECIDED 2026-09-16] A lost job is recovered.** If the job never runs — the queue was down
    at upload, or a worker died — the image would stay `PENDING` forever. So an image still
    `PENDING` **15 minutes** after it was queued is queued again, both by a scheduled sweep every
    10 minutes and by staff pressing Retry. Queuing twice is harmless: a finished job does nothing.
    **[DECIDED 2026-09-18]** One sweep queues at most 100 images.
- **[DECIDED 2026-09-18]** An image over 12,000px on a side or 50 million pixels
  is refused as too large, whatever its file size — a small file can decode into a bitmap that
  exhausts memory. An animated WebP is refused: it cannot be resized.
- **[DECIDED 2026-09-18]** Only the base name of the uploaded file is kept (no
  directories, no control or invisible formatting characters such as a right-to-left override),
  at most 255 characters. On S3-compatible storage a private file downloads under this name.
- **[DECIDED 2026-09-18] Media another module uses: detach or block.** Each module that stores
  media ids declares, for its own references, whether deleting the media **detaches** it (a
  product photo or a banner: the module removes its reference) or is **blocked** (a company's
  registration document, a bank-transfer receipt: legal records). Platform asks every module
  first; if any blocks, the delete is refused naming the records that use it (`MediaInUse`); otherwise every
  module detaches, and the media is deleted, all in one transaction. **[DECIDED 2026-09-18]**
  Detaching changes the module's own data, so the module checks the acting person's permission for
  that change itself, in the stores concerned: deleting needs `platform.media.delete` *and* the
  right to every change it causes. A refusal cancels the whole delete. **[DECIDED 2026-09-18]**
  Every stored media id sits in its own column or a link table with an `ON DELETE RESTRICT` foreign
  key (cross-schema foreign keys are allowed, handoff §4.3) — never inside JSON — so the locked media
  row stops new references during the delete, and the foreign key is the backstop. The delete is
  retried up to three times if it deadlocks with a module attaching the same media.
- Deleting removes the original and all variants from object storage **after** the database
  commit.
- **[DECIDED]** Every file lives in this one table, with a visibility:
  - `PUBLIC` — catalog and content images. Their variants are served from the CDN.
  - `PRIVATE` — company registration documents and bank-transfer receipts. Stored on a private
    disk and served **only** through short-lived signed URLs, never the CDN.
    **[DECIDED 2026-09-16]** A link works for **30 minutes**. Platform does not know who may see
    a private file: the module that owns it (B2B, Payments) checks its viewer before asking for
    the link.
- **[DECIDED]** Upload limits, checked before anything is stored:

  | Visibility | Accepted types | Maximum size |
  |---|---|---|
  | `PUBLIC` | JPEG, PNG, WebP | 10 MB |
  | `PRIVATE` | PDF, JPEG, PNG | 10 MB |

  The type is detected from the file's contents, not its name or the browser's claim. The size
  limits are global settings (`platform.media.max_public_bytes`, `platform.media.max_private_bytes`)
  so they can change without a deploy; the accepted types are fixed in code for safety.
  **[DECIDED 2026-09-18]** "10 MB" is 10 MiB (10,485,760 bytes). Each limit can be set between
  1 byte and 100 MB, and changing one needs `platform.settings.update`.
- **[DECIDED]** No third-party media package: `spatie/laravel-medialibrary` links each file to
  another module's database model, which the boundary rule forbids (handoff §4.3). Resizing uses
  Intervention Image.

### 1.5 Audit entry

A permanent record of who changed what.

- **Append-only.** Database triggers reject every `UPDATE`, `DELETE` and `TRUNCATE`.
- Recording an entry outside a transaction throws: the change and its entry must commit together.
- Written **in the same transaction** as the change it records. If the change rolls back, so
  does the entry. There is no audited change without its entry.
- Every entry has: when, action, actor (staff, customer, guest, integration or system), subject,
  and the store when the change is store-scoped.
- **[DECIDED 2026-09-18]** A queued job acts as the **system**; when a person's or an integration's
  action queued it, the entry also records that **requester**. Their permission is checked when they
  start the action. Every actor id is a ULID; an integration's is its settings record.
  **[DECIDED 2026-09-18] An id is never a secret:** a guest's id is safe to keep in the audit log
  forever, and whatever proves a cart is theirs (an encrypted cookie, an app's token, stored only
  as a hash and never logged) is kept apart from it.
- **[DECIDED 2026-09-18]** `changes` never stores the *values* of personal fields (name, email,
  phone, address, uploaded file names) — only that the field changed. Account anonymization
  (handoff §7.9) then never has to rewrite audit history. **[DECIDED 2026-09-18]** The code
  refuses the values of an attribute named like personal data (`email`, `contact_phone`,
  `billing_address`, `first_name`, `national_id`, `iban`, `whatsapp`, camelCase included). A plain
  `name` is allowed — stores and currencies have names — and so are `city` and `postal_code`
  (a shipping zone's are not personal); a customer's name and address must be marked personal by
  their module.
- **[DECIDED 2026-09-18] Not audited:** uploading a public image identical to one already stored
  (nothing is created; the existing image is returned), and the system's own maintenance (the
  variants job and the stuck-image sweep). Every change a person makes is audited — so an
  identical upload that queues a failed image's variants again **is** audited, as
  `platform.media.variants_retried` marked `by_upload` (§1.4, 2026-11-10).
- **[DECIDED 2026-09-18] The correlation id is always ours.** Every request gets a new ULID;
  an `X-Correlation-Id` sent by the caller is ignored, so nobody can write an id of their choice
  into the audit log.
- **[DECIDED]** Entries are **kept forever**. Nothing deletes or archives them.
- **[DECIDED 2026-09-18] Every entry has a source**, worked out by Platform and never passed in:
  `WEB` (a browser or admin request), `INTEGRATION` (a request made by an integration, e.g. a
  payment webhook), `CONSOLE` (an artisan command run by hand), `JOB` (a queued job — scheduled
  work is always queued as a job, **[DECIDED 2026-09-18]**) or
  `IMPORT` (history from the old system).
- **[DECIDED 2026-09-18] Nothing can be back-dated.** `occurred_at` and `recorded_at` both come from
  PostgreSQL's clock and must be equal, except for an import: only `recordImportedAudit` may give a
  past date (with the original actor), only the system may call it, and `recorded_at` still shows
  when the row was really written.
- **[DECIDED]** When a staff member changes something through a web request, the entry records
  their **IP address**. No other entry records an IP: not customers, not the system, and not a
  staff member working from the console.

### 1.6 Store context

Not an aggregate — a rule that holds for every request, job and command.

- A storefront request resolves exactly one store from the first path segment:
  `brand.com/sa/...` → the `sa` store. An unknown code returns 404.
- **[DECIDED 2026-10-01, owner] An off store is as if it were never there** for everyone outside
  the admin's history:
  - its storefront paths answer **404, exactly as an unknown code** — nothing says it exists;
  - the country chooser and the shop's store switcher list **on** stores only; a cookie naming an
    off store counts as no store;
  - staff screens about it disappear: it is not offered as a store to work in, and its settings are
    not shown. It remains **only in history** — orders, the audit log — where it is named as it was;
  - ~~in the panel's store switcher, a staff member who covers the off store sees it marked Off and
    disabled~~ **[REPLACED 2026-10-06, owner — §9.10 #4]** the panel has no store switcher: no list
    in the panel offers an off store to anyone but a Super Admin, and asking for one by its code is
    refused;
  - **a Super Admin** still sees it, in the stores screen, to turn it back on, and **[2026-10-03,
    owner] may work inside it to prepare it before it opens**: every store filter, Home's switcher
    and View Store offer it to them, marked Off (§9.10 #4), and its settings, address format and
    B2B lists can be set (§9.6 #5);
  - work already under way in it continues: its open orders stay with staff to finish, and jobs
    dispatched in it still run;
  - **[2026-10-05, the staff view — access.md §1.11]** a staff member viewing the shop from the
    panel - a Super Admin only (owner, 2026-10-06) - sees the off stores: their pages open to look only (a form sent there is still
    a 404), and the shop's store switch lists them marked Off. Platform does not know who that is: it asks the **off-store viewers** other modules
    register (§2.7), and with none saying yes, the store is a 404 as above (§9.9).
- **[DECIDED 2026-09-18] The language is the second segment:** `brand.com/sa/ar/...` and
  `brand.com/sa/en/...`, so search engines see one address per language. The supported languages
  are `ar` and `en` (every name in the system has both); anything else is a 404. The page, its
  links and its error messages follow that language.
- Visiting a store remembers the store and the language in cookies. **[DECIDED 2026-09-18]**
  They last one year.
- Redirects to a store keep the query string (`utm_source`, `gclid`), so ad and campaign
  parameters survive; only named parameters are kept.
- **[DECIDED 2026-09-18]** `brand.com/sa` with no language redirects to the visitor's remembered
  language, otherwise Arabic — one default for every store.
- **[DECIDED]** `brand.com/` with no store segment: if the cookie names a store that still
  exists, redirect there (in the remembered language, otherwise Arabic); otherwise show a page to
  choose a country, in that same language. No IP-based detection.
- **[DECIDED 2026-09-18] Outside the storefront:** emails and SMS use the customer's stored
  language (Access/Ops); the admin panel uses the staff member's own language (Access); webhooks
  and other machine endpoints have no language.
- A queued job runs in the store it was dispatched from. The store travels with the job
  automatically; the job does not have to pass it by hand.
- A console command that touches store-scoped data takes an explicit `--store=` option or
  loops over all stores.
- **Querying a store-scoped model with no store context throws.** It never silently returns
  every store's rows. This is the guard against the "forgotten `where store_id`" bug from
  handoff §4.1.
- Reading across stores is an explicit opt-out, allowed only in read models (`Application/Query`)
  and Ops reports. An architecture test enforces where the opt-out may appear.

---

## 2 · Public contract

### 2.1 `Modules\Platform\Public\Contracts\PlatformApi`

```php
interface PlatformApi
{
    // Stores and currencies — served from the cache; a warm request reads only the cache table.
    public function store(StoreId $id): ?StoreDto;
    public function storeByCode(string $code): ?StoreDto;

    /** @return list<StoreDto> ordered by position */
    public function stores(): array;

    public function currency(string $code): ?CurrencyDto;

    // Settings — the definition's default when nothing is stored.
    public function setting(string $key, ?StoreId $store = null): SettingValueDto;

    // Media
    public function media(string $mediaId): ?MediaDto;

    /** Signed, expiring URLs for PRIVATE media; CDN URLs for PUBLIC media. */
    public function mediaUrls(string $mediaId): ?MediaUrlsDto;

    /** As mediaUrls(), for a page of media in one query; keyed by the lower-cased id, unknown ids left out. */
    public function mediaUrlsOf(array $mediaIds): array;

    /** As media(), for a page of media in one query; keyed as mediaUrlsOf(). */
    public function mediaOf(array $mediaIds): array;

    // Audit — called by other modules inside their own command-handler transaction.
    public function recordAudit(AuditEntryDto $entry): void;

    // Data migration only: old history with its real date and actor, marked IMPORT. System only.
    public function recordImportedAudit(AuditEntryDto $entry, Actor $actor, DateTimeImmutable $occurredAt): void;
}
```

### 2.2 `Modules\Platform\Public\Contracts\SettingsRegistry`

Used once, at boot, by each module's service provider.

```php
interface SettingsRegistry
{
    public function define(string $module, SettingDefinitionDto ...$definitions): void;
}
```

`$module` was added during implementation: without it the registry cannot enforce §1.3's rule
that a key's prefix is the declaring module. A malformed, foreign or duplicate key, or a default
that fails its own rules, throws `InvalidSettingDefinition` (a `LogicException`, not a
`DomainError`) at boot.

**A setting's guard** (`SettingGuards::register(key, guard)`, added 2026-10-13 for Pricing's discount
ceiling): the declaring module's say over a change its rules cannot judge alone. `UpdateSetting` asks
every guard of the key inside its transaction, after the stored value is locked and before the new
one is saved; a guard refuses by throwing its own `DomainError`, which holds the change back with
its note.

**`MediaUsages` and `MediaUsage`** — how a module that stores media ids takes part in deleting
media (§1.4, owner's decision 2026-09-18). It registers its class once, in its service provider;
Platform resolves it only when media is deleted.

```php
interface MediaUsages
{
    public function register(string $module, string $usage): void;   // a MediaUsage class name
}

interface MediaUsage
{
    /** @return list<MediaUseDto> every place this module uses the media; empty when none */
    public function usesOf(string $mediaId): array;

    /** Removes this module's references; checks its own permission and audits its own change. */
    public function detach(string $mediaId): void;
}
```

`MediaUseDto`: `subjectType` (`catalog.product`), `subjectId`, `blocksDelete`. Both methods run
inside the delete's transaction, with the media row locked, so no new reference can appear
meanwhile. A class that is not a `MediaUsage`, or one registered twice, throws a `LogicException`.

### 2.3 DTOs (`Public/Dto`)

**[DECIDED 2026-09-18] One style:** every DTO crossing a module boundary is a plain `final readonly`
PHP class — no package at the boundary, nothing converted behind the caller's back, one pattern for
every module to copy (an architecture test enforces it). `AuditChanges` is the one mutable class: a
builder. spatie/laravel-data stays available for the presentation layer (forms, page props).

| DTO | Fields |
|---|---|
| `StoreDto` | `id`, `code`, `name` (ar, en), `countryCode`, `currencyCode`, `currencyExponent`, `currencySign`, `currencyAbbreviation` (ar, en), `taxRateBasisPoints`, `timezone`, `position` |
| `CurrencyDto` | `code`, `exponent`, `name` (ar, en), `abbreviation` (ar, en), `sign`; `displaySymbol(locale)` returns the sign, or the abbreviation when there is no sign |
| `SettingDefinitionDto` | `key`, `scope`, `type` (checked strictly before any rule), `rules` (further Laravel validation rules), `default`, `permission`, `sensitive` (audited only as "changed"), `mayBeEmpty` (a text setting whose empty text means "not set yet"; its rules then apply only to a value that is not empty, §1.3) |
| `SettingValueDto` | `key`, `storeId`, `isDefault`; typed readers `int()`, `bool()`, `string()`, `list()` that throw if the stored type does not match |
| `MediaDto` | `id`, `visibility`, `mime`, `bytes`, `width`, `height`, `originalFilename`¹, `altAr`, `altEn`¹, `variantsStatus` |
| `MediaUrlsDto` | `original` (PRIVATE only: the expiring link; null for a public image, whose original is never served), `variants` (size slug → format extension → CDN URL, empty until ready), `expiresAt` (PRIVATE only) |
| `MediaUseDto` | `subjectType`, `subjectId`, `blocksDelete` — one place a module uses media (§2.2) |
| `AuditEntryDto` | `action`, `subjectType`, `subjectId`, `storeId`, `changes`. The actor, requester, source, dates, correlation id and staff IP are filled in by Platform. |
| `ShopPolicyDto` | `policyId`, `kind` (`PolicyKind`), `version`, `title`, `slug`, `updatedAt`: a store's published policy in one language (§2.8, 2026-11-20) |

`StoreDto` carries the currency exponent, sign and abbreviation so a price can be formatted with one call.

¹ Changed in implementation. `originalFilename` is the download name of a private document (it is
already a §5.4 column). Alt text is two separate nullable fields instead of a `TranslatedTextDto`,
because a name needs both languages while alt text may be written in one language or none yet.

### 2.4 Enums (`Public/Enums`, stored as strings)

`SettingScope` (`GLOBAL`, `STORE`) · `SettingType` (`INTEGER`, `BOOLEAN`, `TEXT`, `LIST`) · `MediaVisibility` (`PUBLIC`, `PRIVATE`) ·
`MediaVariantsStatus` (`PENDING`, `READY`, `FAILED`) · `MediaSize` (`THUMB`, `CARD`, `DETAIL`, `ZOOM`) ·
`ImageFormat` (`AVIF`, `WEBP`, `JPEG`) · `PolicyKind` (`TERMS`, `PRIVACY`, `RETURNS`, `SHIPPING`, `WARRANTY`,
`PAYMENT_METHODS`, `COMPLAINTS`, `COMPANY_TERMS`, `OTHER`; §2.8, 2026-11-20)

### 2.5 Additions to the Shared kernel

Every module needs these, and Platform cannot own them because modules below it in the graph
cannot import Platform's interior. They count toward the ~20-class ceiling.

| Type | Where | Purpose |
|---|---|---|
| `StoreId` | `Shared/Domain/ValueObject` | Already listed in handoff §4.5. |
| `StoreContext` (interface) | `Shared/Application` | `current(): StoreId` (throws `MissingStoreContext`), `has()`, `runIn(StoreId, callable)`. Implemented by Platform. |
| `Authorizer` (interface) + `PermissionScope` | `Shared/Application` | `authorize(string $permission, PermissionScope $scope): void`, throws `Unauthorized`; `storesWith(string $permission): ?array` returns the stores the actor may use it in (`null` = every store) for admin listings. `PermissionScope` is `global()` (nothing store-related), `store($id)` (one store) or `allStores()` (the change reaches every store). **[DECIDED 2026-09-18]** — the earlier `?StoreId` meant both "no store" and "all stores", which Access could not tell apart. Implemented by Access. |
| `ActorContext` (interface) + `Actor` | `Shared/Application` | Who is acting: staff, customer, guest, integration or system, and their ULID. Inside a queued job the actor is the system with `requestedBy` — whoever queued it (**[DECIDED 2026-09-18]**); Platform wraps every `ActorContext` binding to do this, so it must be registered with `bind()`/`scoped()`. Implemented by Access. |
| `BelongsToStore` trait + `StoreScope` | `Shared/Infrastructure/Persistence` | The Eloquent global scope every store-scoped model uses. It also refuses to create, move, save or delete a row of another store (`CrossStoreWrite`). |
| `VersionedCache` | `Shared/Infrastructure/Cache` | Added 2026-09-19 (owner, Access spec amendment 6): moved from Platform's interior so Access, and later modules, cache by the same never-stale rule. |
| `DomainError` + `ErrorCategory` | `Shared/Domain` | The base of every expected business error, and the short list of error kinds. See §7. |
| `LatinDigits` | `Shared/Domain/Text` | Added 2026-10-06 (owner: Latin digits everywhere, frontend.md §1.8): `of(string): string` turns Arabic-Indic (U+0660–0669) and Extended Arabic-Indic (U+06F0–06F9) digits into 0–9 and leaves everything else as it is. Used by every module's value objects that save typed identifiers and addresses. |

Until Access exists, Platform's own code runs with a system actor from console commands, and
tests bind fakes for `Authorizer` and `ActorContext`.

### 2.6 `Modules\Platform\Public\Contracts\HomeCards` — the admin home's cards (§9.8)

The admin home (frontend.md §2.2) is built the way the admin menu is: **every module registers its
own cards** in its service provider, and Platform keeps the list because it sits below everything.
A module built later adds its cards without the home changing.

| Type | Purpose |
|---|---|
| `HomeCardDto` | `module`, `key` (its words at `{module}::home.{key}…`: `title`, each figure's label, the list's heading, and `open` — the words of the link to its whole screen), `permission` — per-store actions: one, or several any one of which is enough — `card` (the class of a `HomeCard`), `position`, and `storeFree` — store-free actions that show the card too, in either scope. A store-free action held at all is held "everywhere", so it never offers All Stores: listed with the per-store ones, it would offer it to an admin of one store (the review of P5). |
| `HomeCard` (interface) | `data(HomeScope $scope): ?HomeCardData` — what the card shows for the scope, or nothing. Resolved only for a reader the card is offered to, and still asks the `Authorizer` itself, as a read across stores does (handoff §19): a card reading another module's data returns nothing for a scope wider than the reader's stores, and a figure that needs a permission of its own asks for it. A card whose links lead to a list links to it for the same stores, so the two agree. |
| `HomeScope` | The stores the card speaks for: **one** — the store chosen in Home's switcher (§9.10) — or **all stores** (`stores(): ?list<StoreId>`, null for all). **Since the dashboard (dashboard.md §6.1):** also the `period` (`HomePeriod`: today, 7days, month, 3months, year; This Month first) and the moment `at` the page was read; `range(timezone)` gives the period and the one before it in a store's clock (`HomeRange`, with its points by day, by month for the Year). |
| `HomeCardData` | `figures` (a label key, a number, a unit — `count` or `bytes` — and an optional link and tone), `rows` (a short list: a label already in words, an optional detail, moment and link), and an optional link to the card's whole screen. **Since the dashboard:** a `size` (`HomeSize`: full, two-thirds, half, third, quarter), `metrics` (a figure per store with its change and small trend, and a count's total), `panels` (one per store: a `series` for a chart, `splits` for a ring or a bar, a `table` with photos) and an `action` (a greeting-row button); the newer kinds carry their words already in the reader's language. `HomeCardDto` gains a `band` (`HomeBand`: greeting, overview, attention - Needs Attention by default). |
| `HomeCards` (registry) | `register(HomeCardDto ...)`; `forCurrentActor(?string $store, bool $allStores)`: the cards the reader may see, in order, each with its data — **one store**: a permission held in the store chosen in Home's switcher (§9.10); **All Stores**: held for every store; a Super Admin sees every card in either; a store-free action shows its card in either. `offersAllStores()`: whether the reader holds any card's per-store action for every store. **Since the dashboard:** `forCurrentActor` takes the period; `offeredTo()` and `read()` split it in two, so the home can keep what each card answered (5 minutes, D11). |
| `HomeStores` | **Since the dashboard (§3.2, D8):** `for(HomeScope, permission)` — the stores a card speaks for, the base store first, an off one only for whoever may switch stores; null where the reader does not hold the permission. Bound scoped (`AuthorizedHomeStores`). |

Platform never reaches into Access: who holds what is asked of the Shared `Authorizer`
(`isUnlimited()`, `storesWith()`). What a card shows is not protection — every screen it links to
still asserts its own permission.

### 2.7 `Modules\Platform\Public\Contracts\OffStoreViewers` — who may see an off store in the shop (§9.9)

An off store is a 404 in the shop (§1.6). The one exception — a staff member viewing the shop from
the panel (access.md §1.11) — is Access's to recognise, and Platform sits below Access, so Access
tells Platform through a registry, as it does for the audit log's names.

| Type | Purpose |
|---|---|
| `OffStoreViewer` (interface) | `mayView(StoreId $store): bool` — whether the request now being answered may see this off store's shop. Asked only about an off store. |
| `OffStoreViewers` (registry) | `register(string $module, string $viewer)` — a class implementing `OffStoreViewer`, one per module, resolved each time it is asked so it reads the request being answered. Platform's own side asks whether any registered viewer says yes; none registered: no. |

`ResolveStore` asks it for an off store's code before answering 404 — **for a request that only
reads** (GET, HEAD): a form sent into a closed store would write into it, so it stays a 404 for
everyone (the review of P6); `ShareStorefront` asks it for
each off store before leaving it out of the shop's store switch, and lists the ones it may show with
`isActive: false`. Nothing else changes: `PlatformApi::storeByCode()` and `stores()` still answer as
if an off store were not there, for every other caller.

### 2.8 `Modules\Platform\Public\Contracts\ShopPolicies` — a store's published policies (§9.4, 2026-11-20)

Content keeps the policies (content.md §1.11b; flags-2026-11.md S3). Sales needs the Terms a checkout
ticks (sales.md §9.11), Access the Terms and Privacy Policy sign-up names (access.md amendment 99),
and B2B the Company Terms an application ticks (b2b.md amendment 36), and **none of them may depend
on Content** (owner, 2026-11-20: "a Platform contract"). So Platform declares the contract, as it
does `StaffNames` for Access, and Content binds it.

| Type | Purpose |
|---|---|
| `ShopPolicies` (interface) | `published(StoreId $store, PolicyKind $kind, string $locale): ?ShopPolicyDto` — the store's published policy of a kind in the language asked (`ar` or `en`), null when it has none; a store has at most one of each kind but Other, and asked for Other it answers the first in the store's order. `allPublished(StoreId $store, string $locale): list<ShopPolicyDto>` — every policy the store has published, in `PolicyKind`'s order (the footer's, F19). `versionAddresses(StoreId $store, list<array{0: string, 1: int}> $versions, string $locale): array<string, string>` — where each policy's version was last read in the store's shop, keyed `"{policyId}:{version}"`, a version never in force there left out; its page is `/{store}/{locale}/policies/{slug}?version={version}&policy={policyId}`, which opens even after the policy is switched off there (the owner's decisions of 2026-11-20; content.md §1.11b rule 12) |
| `PolicyKind` (enum, `Public/Enums`) | The nine kinds, in the spec's order: `TERMS`, `PRIVACY`, `RETURNS`, `SHIPPING`, `WARRANTY`, `PAYMENT_METHODS`, `COMPLAINTS`, `COMPANY_TERMS`, `OTHER`. Content's own kind carries the same values |
| `ShopPolicyDto` (`Public/Dto`) | `policyId`, `kind`, `version` (the published text's number, F14: what a customer accepts), `title` and `slug` in the language asked, `updatedAt` (when that version was published: "Last updated", F15) |
| `ShopPolicyLinkData` (`Public/Dto`, `#[TypeScript]`) | **A published policy as a page names it beside a tick**: `policyId`, `version`, `url`. Checkout, sign-up and the company application send the id and version back with the tick, so the server refuses when what is live now is another (owner, 2026-11-20: "stop and re-tick"). The asking module writes the address; `of(ShopPolicyDto, string $url)` builds it. Platform's, as the shape every such page reads, as `MoneyData` is (`02e7e344`) |
| `NoShopPolicies` (`Application/Policies`) | **Platform's stand-in until a module binds the contract**: no store has any policy (`null`, `[]`, `[]`), bound `scoped` in `PlatformServiceProvider`, as `UnnamedStaff` stands in for Access's names. **Content replaces it** with `ContentShopPolicies` (registered after Platform), so the stand-in answers only where Content is not loaded |

No permission is checked inside the contract: the calling use case checks its own (§2). The ids and
versions the callers keep are plain values with no foreign key to Content's tables.

---

## 3 · Use cases

Permissions follow `{module}.{resource}.{action}`. **Reserved** means Super Admin only: the
permission exists so every handler asserts one, but it is never offered in the role editor.
**[DECIDED 2026-09-18]** Creating a store, creating or changing a currency, and the variants job
stay reserved: each reaches every store at once. Deleting a currency no store uses joins them
(§9.7).

| Use case | Who | Permission | Store-checked |
|---|---|---|---|
| `CreateStore` — all attributes at once; created **off** (§1.1, 2026-10-01); its currency one no store uses (`CurrencyTaken`), or a new one made in the same transaction, which needs `platform.currency.create` too (§9.7 #3, #4) | Super Admin | `platform.store.create` (reserved) | Global |
| `ActivateStore` / `DeactivateStore` — the on/off switch; the base store cannot be turned off (`BaseStoreAlwaysActive`); audited (owner, 2026-10-01) | Super Admin | `platform.store.switch` (reserved) | Global |
| `UpdateStore` — name, tax rate, timezone, position | Staff | `platform.store.update` | That store |
| `ListStores` / `ViewStore` (admin) | Staff | `platform.store.view` | Only stores in the actor's scope; an **off** store only to a Super Admin (§1.6) |
| `CreateCurrency` | Super Admin | `platform.currency.create` (reserved) | Global |
| `UpdateCurrency` — name, abbreviation, sign (including clearing it); exponent only while no store uses it | Super Admin | `platform.currency.update` (reserved) | Global |
| `DeleteCurrency` — only while no store, on or off, uses it (`CurrencyInUse`); audited (§9.7) | Super Admin | `platform.currency.delete` (reserved) | Global |
| `ViewSettings` | Staff | `platform.settings.view` | That store; ``GLOBAL` keys need all-stores access |
| `UpdateSetting` | Staff | **The permission in the setting's definition**, e.g. `loyalty.settings.update`. Platform's own settings (the media upload limits) use `platform.settings.update` **[DECIDED 2026-09-18]** | That store; `GLOBAL` keys need all-stores access |
| `UploadMedia` — the same public image again returns it, and queues its variants again if they failed (§1.4) | Staff | `platform.media.upload` (no other for that retry) | Global (media belongs to no store) |
| `UpdateMediaAltText` | Staff | `platform.media.update` **[DECIDED 2026-09-18]** — handoff lists only upload and delete | Global |
| `DeleteMedia` — detaches it from every module that uses it, or refuses if any use blocks (§1.4) | Staff | `platform.media.delete`, plus each module's own permission for the change it makes | Global; each module checks its stores |
| `RetryMediaVariants` — a `FAILED` image, or one `PENDING` for 15 minutes | Staff | `platform.media.upload` | Global |
| `GenerateMediaVariants` | Queued job | System — `platform.media.variants.generate` (reserved) | Global |
| `RequeueStuckMediaVariants` — every 10 minutes | Scheduler | System — `platform.media.variants.generate` (reserved) | Global |
| `ViewAuditLog` | Staff | `platform.audit.view` | Entries for stores in scope; entries with no store need all-stores access |
| `RecordAuditEntry` | Other modules | System — called inside an already-authorized handler | Global |
| `ListFailedJobs` / `ViewFailedJob` — the queue's failed work, and one job's whole error | Admin | `platform.jobs.manage` (**admin-only**) | Global (a job belongs to no store) |
| `RetryFailedJob` — puts that one job back on its queue | Admin | `platform.jobs.manage` | Global |
| `DeleteFailedJob` — removes that one job for good, unrun | Admin | `platform.jobs.manage` | Global |
| `AddAddressCountry` / `RetireAddressCountry` / `RestoreAddressCountry` — the countries a customer may choose in an address; an ISO code; retiring refused while a store ships there (`AddressCountryInUse`); adding a retired one refused (`AddressCountryRetired`): restore it (stage 7) | Super Admin | `platform.places.manage` (reserved) | Global |
| `AddPlace` / `RenamePlace` / `RetirePlace` / `RestorePlace` — regions, cities, districts; names unique under one parent (`PlaceNameTaken`); never under something retired (`PlaceRetired`); retiring hides what is under it (stage 7) | Super Admin | `platform.places.manage` (reserved) | Global |
| `AddStoreCountry` / `RemoveStoreCountry` — a store's ship-to countries: one store per country (`CountryShippedByAnotherStore`), a country with its place list (`CountryWithoutPlaces`), never the store's own (`StoreOwnCountry`); removal asks the registered `ShipToCountryGuard`s (stage 7) | Super Admin | `platform.store.countries` (reserved) | Global |
| `ResolveStoreContext` | Every storefront request | None | — |
| `ChooseStore` — the country page at `brand.com/`, and the cookie redirect | Any visitor | None | — |

**Delivery [DECIDED 2026-09-18].** Stage 1 builds the domain, persistence, store resolution, the
public contract, and console commands to create stores and currencies (seeding `sa`, `eg`, `ae`).
Admin screens for these use cases arrive once Access (login, permissions) and the frontend
exist, because a screen with no login cannot be protected. Until the Content module builds the
real homepage, `brand.com/sa/ar` shows a placeholder page with the store's name.

**[DECIDED 2026-09-29] Failed jobs** (owner, during the B2B stage — so they are reached at once,
not by reading logs). A job that fails its last attempt waits in Laravel's `failed_jobs` (§5.6);
Platform shows them on an admin screen (frontend.md E7):

- **One permission, `platform.jobs.manage`, admin-only** — a Super Admin always, an admin when a
  Super Admin gives it to their role — covers seeing, retrying and deleting. A failed job's error
  can quote the values it was writing, personal data among them, and a job belongs to no store, so
  it is global. It sits in a new business area, **System**.
- **The list**: what the job was, in the words of the module that owns it (a job no module names
  shows its technical name), when it failed, how many tries it was allowed, and the error's first line —
  oldest first, **50 at a time** with "Show more", as the media library and the audit log page.
  **Opening one** shows its whole error and the queue it ran on.
- **Every queued job states its own tries** (second review of the screen): the worker's default
  otherwise applies, and the screen could not say what it was. A test holds every queued class to it.
- **Retry one**: the job goes back on its own queue, attempts counted afresh, and leaves the list;
  if it fails again it comes back. **Only a job that failed on the database queue is retried** —
  the queue in the same database, so the retry and the list change together; any other (none today)
  can only be deleted, and its Retry is not offered (`FailedJobNotRetryable`). **Delete one**: gone
  for good, unrun. No bulk actions.
- **Kept until handled**: nothing deletes a failed job on its own.
- **Noticed without opening the screen**, by those who hold the permission: the menu entry shows how
  many are waiting — as a dot on its icon while the sidebar is collapsed — and the admin home says so
  while any is.
- Retrying and deleting are audited, with the job's name and when it failed — **never its error or
  its data**, which may hold personal data (the audit log is kept forever).

---

## 4 · State machines

### 4.1 Media variants

```
          upload (public image)
                   │
                   ▼
             ┌─────────┐    job succeeds     ┌───────┐
      ┌────▶ │ PENDING │ ──────────────────▶ │ READY │   (final — originals never change)
      │      └─────────┘                     └───────┘
      │        │     ▲
      │        │     │
      │        │     │ RetryMediaVariants (staff), or the same image uploaded again
      │        ▼     │
      │      ┌────────┐
      │      │ FAILED │ ◀── entered when 3 attempts fail
      │      └────────┘
      │
      └── still PENDING 15 minutes after queuing: queued again
          (scheduled sweep every 10 minutes, or staff Retry)
```

A `PENDING` image queued again keeps its status and gets a new queue time
(`variants_queued_at`), so it is not stuck again for another 15 minutes.

Files without variants — PDFs and every private file — have no status (empty).

### 4.2 No other state machines

- **Store:** **off ⇄ on** (owner, 2026-10-01; was "none, by design"). Created off; a Super Admin
  turns it either way; the base store is always on, so it never leaves on.
- **Currency:** the exponent lock is derived from "is any store using it", not a stored state.
- **Setting, audit entry:** no states.

### 4.3 The screens of the places and the ship-to countries (stage 7's screens, part 1) — **[ACCEPTED by the owner, 2026-10-29]**

**Written 2026-10-28** by the screens session, on stage 7 step 1's backend (PR #253): the handlers and
reads of §3 and §2.1, with no routes, controllers or pages. Each pick marked **(Q n)** is the owner's
answer to §9.12's question n (2026-10-29: Q4 the screens session's pick from our references, every
other question (a)).

**What every screen keeps** — as every panel screen: Geist's rules on shadcn's code (frontend.md §1.11),
nothing built that either has (the shared `CountryCombobox`, `PanelDialog`, `DestructiveActionDialog`,
`Empty`, `Item`, `Badge`, `ActionButton` with its disabled reason), every box checking itself as it is typed
with the server's own rules — a place's name **1–100 characters in each language, both required**, digits
made Latin as typed (§9.12 is not asked about these: they are step 1's rules, amendment of 2026-10-28) —
names in the page's language first and the other language under them, lists sorted as the page's language
sorts (Q7 of step 1), every page at a phone's width with nothing scrolling sideways, and **each refusal in
its own words** (§7.3's ten new errors, already worded in `lang/{ar,en}/errors.php`). **Both permissions
are reserved** (`platform.places.manage`, `platform.store.countries`): no role can carry them, so only a
Super Admin is ever offered a button, and every handler asks again. A button the item's state stops is
**shown out of reach, with the reason** (Feedback's rule); a refusal the page could not foresee (a change
made by someone else meanwhile, Shipping's carriers on a country) comes back from the server in its own
words. Every change is audited by step 1 (`PlaceAudit`); the audit log shows it (Q18).

#### E8 · Countries and places — `/admin/places` (Q1, Q17)

**The menu**: an entry **Countries and Places** in **Store Settings**, after Currencies (position 30),
offered for `platform.places.manage` — so to Super Admins only (Q1, Q17).

**The list of address countries** (Q9) — each country a row (a card on a phone):
- its **name** in the page's language, the other language and its **code** under it;
- **Ships from**: the store whose ship-to list holds it (a link to that store on the Stores page; an off
  store marked **Off**), or **No store**;
- **No place list yet** (amber) when it has no region in use (owner, 2026-10-29) — the address form then asks for typed places
  there, and no store may ship to it (`CountryWithoutPlaces`); else its counts: **:regions regions · :cities
  cities** (in use; the numbers here and below are the words' placeholders, not real figures);
- **Retired** (grey) when it is retired;
- **Open** (its places, below); **Retire** — out of reach while a store ships there, with the reason
  "Ships from the store ":store" — take it off that store's countries first" and a link (Q8); a
  retired country offers **Restore** instead.
- **Add Country** at the top: the shared country combobox, every ISO country not on the list, searchable
  in both languages; a retired country is not offered there — it is on the list with Restore (Q10).
  **The owner, 2026-10-29** (the address form's round, frontend.md §8.4): the list **starts with five countries —
  Saudi Arabia, Egypt, the UAE, Qatar and Bahrain** (Oman withdrawn the same day; a Super Admin may add it later) —
  and a customer's address offers only the list, never the whole world. Super Admins keep editing it here (Add
  Country, Retire, Restore). Built (stage 7, 2026-10-29): the migration `2026_10_29_200000_load_address_countries_and_places`
  puts the five on the list and loads their places (§9.4, the row of that date).
- Sorted by name; retired countries after the others, and only while **Show retired** is on (off at first)
  (Q5). No paging: the list is short (our stores' countries, then what Super Admins add — step 1, Q8).

**A country's places — one page per level, with a trail** (Q4, the owner's "the best, and matching our
references": shadcn's `Breadcrumb` over the panel's table; neither Geist nor shadcn has side-by-side
columns, and Catalog's folded tree loads its whole tree at once, while a country's districts can run into
the thousands):
- `/admin/places/{country}` — its **regions**;
- `/admin/places/{country}/{region}` — the region's **cities**;
- `/admin/places/{country}/{region}/{city}` — the city's **districts**.

Each page opens with the trail — **Countries › :country › :region › :city** — each step a link back, the
last the page itself, and the page's marks (the country's as above; a region's or city's Retired). An
address with a place of another country, or a city outside the region named, is not found (the panel's
not-found page). The pages stand at a phone's width as they are, the trail shortening to its last two steps
with an ellipsis menu for the rest (shadcn's `BreadcrumbEllipsis`).

Each level's page:
- a **filter box** at the top, narrowing the list as it is typed, by either language's name (Q6) — the
  level is loaded whole, so nothing is asked of the server;
- **Add Region** / **Add City** / **Add District** — a dialog with **Arabic name** and **English name**
  (Q11); refused when a sibling has either name (`PlaceNameTaken`, naming it) or the place above is
  retired (`PlaceRetired`);
- the table: the name in the page's language and the other under it; on a region or a city, its count —
  **:count cities**, **:count districts** (in use) — and the row a link to its page; **Retired** (grey) when
  retired; a row menu (`RowMenu`) with **Rename** (the same dialog, filled) and **Retire**, or **Restore**
  on a retired one;
- retired rows after the others, only while **Show retired** is on (Q5);
- empty: **No regions yet** / **No cities in this region yet** / **No districts in this city** — "A city
  needs no districts: the address form then asks for none." (`Empty`, with the Add button).

**Under something retired** — the page of a retired country, region or city (reached with Show retired
on, or by its address): a note at the top, "This region is retired, with everything in it: none of it is in
the address form or the price pickers until it is restored." Its Add button is out of reach with that
reason, and its rows keep their own marks (step 1, Q4: restoring the region brings back what was in use
under it).

**Retire** — `DestructiveActionDialog` (Q7): "Retire ":place"? It leaves the address form and the
shipping price pickers, with its :cities cities and :districts districts. Addresses and prices that already name them
keep them. You can restore it." **Restore** asks nothing: it is undone by Retire.

**Not on these screens**: adding many places at once (the lists are seeded by the backend from the list
the owner reviews — Q12); moving a place under another parent (no such command — Q13); deleting (a place is
never deleted, shipping.md §9.3 #4).

#### E1 addition · A store's ship-to countries, on the Stores page (Q2, Q3)

Each store's card on the Stores page (E1) gets a part **Ships to**:
- the store's countries, each a `Badge`-like item with its name; **the store's own country first, marked
  Own**, never removable — no Remove on it (`StoreOwnCountry` is the server's guard) (Q14);
- **Add Country** (Super Admins): a combobox of the address countries in use. A country another store ships
  to is listed **out of reach** with "Ships from ":store"", one with no place list with "No place list yet —
  add its places first" and a link to its places (Q14);
- **Remove** on each other country: a `DestructiveActionDialog` saying what follows (Q15): saved addresses
  there stay; until another store ships there, orders to it are staff-handled — no carrier, the fee
  confirmed later, no online payment (shipping.md §1.2, `OUTSIDE`). Refused while the store has a
  carrier there (`CountryHasCarriers`, Shipping's, once its step 3 registers its guard): shown in its own
  words.
- Everyone who may open the Stores page sees the list; only Super Admins see Add and Remove (Q3).

#### What these screens need from the backend (Q16)

Step 1's reads are a picker's: nothing retired (§2.1). The panel needs, in Platform's Application layer,
behind `platform.places.manage` (the ship-to part behind the Stores page's own read) — **built by the backend session** (Q16):
- **B1** — the address countries **with the retired ones**, each with: retired or not, the store that ships
  there (id, code, name, on/off), whether it has its place list, its regions and cities in use (counts);
- **B2** — a level's page: a country's regions, a region's cities, a city's districts, **with the retired ones**, each with:
  its own retired mark, whether it is hidden by something above it, and the count of what is under it in
  use (cities of a region, districts of a city), sorted by name in the page's language;
- **B3** — for Retire's dialog, what goes with a place: its cities and districts in use (or B2's counts,
  if they are enough — a region's districts are not among them);
- **B4** — each store's ship-to countries on the Stores page's read (`ListStores`), with each country's
  name, and the address countries a Super Admin may add for each (in use, not shipped by another store,
  with the store that ships it and whether it has its place list, for the out-of-reach reasons).

---

## 5 · Tables

All in the `platform` PostgreSQL schema. Timestamps are `timestamptz` in UTC. Enum columns are
strings. IDs are ULIDs (`char(26)`) except where noted.

### 5.1 `platform.currencies`

| Column | Type | Rules |
|---|---|---|
| `code` | `char(3)` PK | `CHECK (code ~ '^[A-Z]{3}$')` — **[DECIDED 2026-09-18]** the natural ISO code is the key rather than a ULID, because `Money` carries the code and it never changes |
| `exponent` | `smallint` NOT NULL | `CHECK (exponent BETWEEN 0 AND 6)` |
| `name` | `jsonb` NOT NULL | `{"ar": "...", "en": "..."}` |
| `abbreviation` | `jsonb` NOT NULL | `{"ar": "...", "en": "..."}` |
| `sign` | `varchar(8)` NULL | One Unicode character; NULL means show the abbreviation |
| `created_at`, `updated_at` | `timestamptz` | |

### 5.2 `platform.stores`

| Column | Type | Rules |
|---|---|---|
| `id` | `char(26)` PK | ULID |
| `code` | `varchar(8)` NOT NULL | UNIQUE; `CHECK (code ~ '^[a-z]{2,8}$')` |
| `name` | `jsonb` NOT NULL | ar and en |
| `country_code` | `char(2)` NOT NULL | `CHECK (country_code ~ '^[A-Z]{2}$')` |
| `currency_code` | `char(3)` NOT NULL | FK → `platform.currencies(code)` ON DELETE RESTRICT; unique (`stores_one_per_currency`, 2026-10-06): one currency, one store (§9.7 #4) |
| `tax_rate_basis_points` | `integer` NOT NULL | `CHECK (tax_rate_basis_points BETWEEN 0 AND 10000)` |
| `timezone` | `varchar(64)` NOT NULL | |
| `position` | `smallint` NOT NULL DEFAULT 0 | |
| `is_active` | `boolean` NOT NULL DEFAULT false | 2026-10-01. The stores that exist when the column is added are **on**: they are live today |
| `is_base` | `boolean` NOT NULL DEFAULT false | 2026-10-02. Unique where true (`stores_one_base`); `CHECK (NOT is_base OR is_active)` (`stores_base_always_active`). The migration marks KSA (`sa`) as the base store, and the seed does the same — infrastructure may name a store; `Domain/` and `Application/` never do (handoff §2 rule 2) |
| `created_at`, `updated_at` | `timestamptz` | |

Indexes: unique `(code)`; unique `(currency_code)` (`stores_one_per_currency`).

### 5.3 `platform.settings`

| Column | Type | Rules |
|---|---|---|
| `id` | `bigint` identity PK | |
| `store_id` | `char(26)` NULL | FK → `platform.stores(id)`; NULL means a global setting |
| `key` | `varchar(150)` NOT NULL | |
| `value` | `jsonb` NOT NULL | |
| `updated_by` | `char(26)` NULL | Staff user id. No foreign key: Access comes later in the build order |
| `updated_at` | `timestamptz` NOT NULL | |

Indexes: `UNIQUE NULLS NOT DISTINCT (store_id, key)` — one row per key per store, and one global row per key.

### 5.4 `platform.media`

Columns from handoff §5.5, plus `original_filename`, `variants_status`, `variants_queued_at` and
`variants_generated_at`, added by this spec.

| Column | Type | Rules |
|---|---|---|
| `id` | `char(26)` PK | ULID |
| `visibility` | `varchar(16)` NOT NULL | `PUBLIC` or `PRIVATE` |
| `disk` | `varchar(32)` NOT NULL | The private disk that keeps the original. Variants of public images are on the configured public disk |
| `object_key` | `varchar(255)` NOT NULL | The original's key |
| `original_filename` | `varchar(255)` NOT NULL | **[DECIDED 2026-09-18]** download name for private documents |
| `mime` | `varchar(100)` NOT NULL | |
| `bytes` | `bigint` NOT NULL | |
| `width`, `height` | `integer` NULL | Required for images, NULL for PDF |
| `checksum` | `char(64)` NOT NULL | SHA-256, hex |
| `alt_ar`, `alt_en` | `varchar(255)` NULL | |
| `variants_status` | `varchar(16)` NULL | `PENDING`, `READY`, `FAILED`; NULL for files without variants (PDFs and private files) **[DECIDED 2026-09-18]** |
| `variants_queued_at` | `timestamptz` NULL | When generation was last queued; set exactly when `variants_status` is. Finds images whose job was lost (§4.1) |
| `variants_generated_at` | `timestamptz` NULL | **[DECIDED 2026-09-18]** When the sizes were finished |
| `uploaded_by` | `char(26)` NULL | Staff user id |
| `created_at`, `updated_at` | `timestamptz` | |

Indexes:
- `UNIQUE (disk, object_key)`
- `UNIQUE (checksum) WHERE visibility = 'PUBLIC'` (`media_public_checksum_unique`) — the dedupe
  rule, for public images only
- `(created_at DESC, id DESC)` — keyset pagination for the media library screen
- `(variants_status, variants_queued_at) WHERE variants_status <> 'READY'` — finds failed
  generation, and stuck `PENDING` images oldest first

Variant object keys are derived, not stored: `{object_key without extension}/{size}.{format}`.

CHECK constraints (added in implementation, **[DECIDED 2026-09-18]** kept): `media_visibility`,
`media_variants_status`, `media_variants_queued` (a queue time exactly when there is a status),
`media_bytes_positive`, `media_dimensions` (width and height both set and positive, or both NULL),
`media_checksum_format` (64 lowercase hex characters). Each one is also a rule in `Media`, so the
code refuses a bad value with a clear error before the database would (§5.8).

**[DECIDED 2026-09-16]** Object keys contain the media's ULID (`media/01j8z3….jpg`). Handoff
§5.3's "never expose the ULID" is about identifiers people read and type, such as order numbers;
a file path is not one.

### 5.5 `platform.audit_entries`

| Column | Type | Rules |
|---|---|---|
| `id` | `bigint` identity PK | High-volume, append-only — `bigint` like the other ledgers (handoff §5.3) |
| `occurred_at` | `timestamptz` NOT NULL DEFAULT `now()` | When the change happened. Equal to `recorded_at` except for an import |
| `recorded_at` | `timestamptz` NOT NULL DEFAULT `now()` | **[DECIDED 2026-09-18]** When the row was written, always from the database clock |
| `source` | `varchar(16)` NOT NULL | **[DECIDED 2026-09-18]** `WEB`, `INTEGRATION`, `CONSOLE`, `JOB`, `IMPORT`. CHECKs: `audit_entries_source`; `audit_entries_job_acts_as_system` (a `JOB` entry's actor is `SYSTEM`); `audit_entries_backdated_import_only` (`occurred_at = recorded_at`, or an import dated in the past); `requested_by_*` only on `JOB` entries |
| `store_id` | `char(26)` NULL | FK → `platform.stores(id)` |
| `actor_type` | `varchar(16)` NOT NULL | `STAFF`, `CUSTOMER`, `GUEST`, `INTEGRATION`, `SYSTEM` |
| `actor_id` | `char(26)` NULL | A ULID; NULL only for `SYSTEM` |
| `requested_by_type`, `requested_by_id` | `varchar(16)`, `char(26)` NULL | **[DECIDED 2026-09-18]** Only on `SYSTEM` entries written by a queued job: whose action queued it. Both set or both NULL (CHECK `audit_entries_requested_by`); indexed for "everything one person asked for". |
| `action` | `varchar(100)` NOT NULL | e.g. `platform.store.updated`, `b2b.company.approved` |
| `subject_type` | `varchar(100)` NOT NULL | e.g. `platform.store`, `b2b.company` |
| `subject_id` | `varchar(64)` NOT NULL | |
| `changes` | `jsonb` NOT NULL DEFAULT `'{}'` | `{"tax_rate_basis_points": [1500, 1600]}`; personal fields record only `"changed"` |
| `correlation_id` | `varchar(64)` NULL | Links the entry to the request's logs |
| `ip_address` | `inet` NULL | Staff actors only. `CHECK (ip_address IS NULL OR actor_type = 'STAFF')` |

No retention job: entries are kept forever.

Indexes:
- `(subject_type, subject_id, occurred_at DESC)` — history of one thing
- `(store_id, occurred_at DESC)` — the audit screen for a store
- `(actor_type, actor_id, occurred_at DESC)` — everything one person did
- `(action, occurred_at DESC)`

Triggers: `BEFORE UPDATE OR DELETE` (per row) and `BEFORE TRUNCATE` (per statement — `TRUNCATE`
skips row triggers) raise an exception.

### 5.6 Shared infrastructure tables — **[DECIDED 2026-09-18]** in the `public` schema, not `platform`

Laravel's own tables and the event plumbing every module uses. They belong to
`Shared/Infrastructure`, not to Platform.

**[DECIDED 2026-09-16]** `processed_events` and `outbox_messages` are **not** built in Stage 1.
They are built together with the first module that consumes an event or publishes a critical
one, when the real need shapes them. Each module's spec lists what it needs from other modules
and from this plumbing, so the need is visible before its code starts.

| Table | Purpose |
|---|---|
| `processed_events` | `(event_id uuid, listener varchar)` PK, `processed_at` — the idempotent-consumer rule (handoff §4.5) |
| `outbox_messages` | The transactional outbox for the ~8 critical events |
| `failed_jobs`, `job_batches` | Laravel queue bookkeeping. A failed job stays until an admin retries or deletes it on the Failed jobs screen (§3, **[DECIDED 2026-09-29]**) |
| `sessions`, `cache`, `cache_locks`, `jobs` | **[DECIDED 2026-09-18]** Sessions, cache and queues run on PostgreSQL — no Redis until traffic needs it. The cache version is written inside the transaction of each change, so cached data is never stale. `sessions.user_id` is a ULID, like every account id. |

**[DECIDED 2026-09-18]** Laravel's starter `users` and `password_reset_tokens` tables, the
`App\Models\User` model and its factory are removed: Access creates its own customer and staff
tables (handoff §7.1). Laravel merges a default `users` auth provider back into the configuration,
so `config/auth.php` overrides it with no model; until Access exists, nobody can log in.

### 5.7 Seed data

| Currency | Exponent | Sign | Abbreviation (ar / en) |
|---|---|---|---|
| SAR | 2 | **[DECIDED]** Saudi Riyal sign, `U+20C1` (Unicode 17.0) | ر.س / SAR |
| EGP | 2 | none — Egypt has no official sign | ج.م / EGP |
| AED | 2 | **[DECIDED]** UAE Dirham sign, `U+20C3` (Unicode 18.0, September 2026) | د.إ / AED |

**Font check:** both signs are very new — `U+20C3` was published this month — so few fonts
include them yet. In the frontend milestone, each sign is checked on a real price in the chosen
font before that milestone is merged. Any sign the font cannot draw is cleared, and that
currency shows its letters until a font update supports it.

| Store | Country | Currency | Tax | Timezone | Position |
|---|---|---|---|---|---|
| `sa` | SA | SAR | 1500 (15%) | Asia/Riyadh | 1 |
| `eg` | EG | EGP | 1400 (14%) | Africa/Cairo | 2 |
| `ae` | AE | AED | 500 (5%) | Asia/Dubai | 3 |

These values live only in the seeder, never in `Domain/` or `Application/` (handoff §2.2).

### 5.8 Code first, the database last — **[DECIDED 2026-09-18]**

The database checks stay, but they are the last line of defence. Every rule a CHECK, a unique
index or a foreign key enforces is first checked in code, which refuses a bad value with a clear,
translated error, so the database should never receive a row it would refuse. A new CHECK comes
with its code rule and a test that the code refuses the value first.

How Platform's own constraints are covered: every CHECK has its code rule (the last one missing,
`media_checksum_format`, is now checked in `Media::upload`); the audit log checks its store, the
lengths of its columns, and the rules on requesters and imported dates before inserting; a PHP
enum stored in a column is tested against its CHECK's list. Two constraints are caught only by
the database, by design: a media foreign key held by another module is the backstop behind
"detach or block" (§1.4), and `UNIQUE (disk, object_key)` cannot be broken because every key
contains a new ULID.

---

## 6 · Events

### 6.1 Published — integration events (`Public/Events`)

IDs only, dispatched after commit, consumers idempotent on `eventId`. None of these are among
the critical outbox events.

| Event | Fields | Expected consumers |
|---|---|---|
| `StoreCreated` | `eventId`, `storeId`, `occurredAt` | Ops |
| `StoreUpdated` | `eventId`, `storeId`, `changed` (attribute names), `occurredAt` | Pricing (tax rate), Content (cached homepage), Ops |
| `StoreActivated` / `StoreDeactivated` (2026-10-01) | `eventId`, `storeId`, `occurredAt` | Content (cached pages), Ops. Nothing is deleted or rewritten when a store goes off: every read filters on the switch (§1.6) |
| `CurrencyUpdated` | `eventId`, `currencyCode`, `changed` (attribute names), `occurredAt` | Content, Ops |
| `SettingChanged` | `eventId`, `key`, `storeId`, `occurredAt` | Whichever module owns the key |
| `MediaVariantsReady` | `eventId`, `mediaId`, `occurredAt` | Catalog (refresh image URLs in `product_search`), Content |
| `MediaDeleted` | `eventId`, `mediaId`, `occurredAt` | Catalog, Content |

### 6.2 Consumed

None. Platform depends on nothing.

### 6.3 Notifications

None. Failed variant generation shows on the media library screen instead.

---

## 7 · Error hierarchy

**[DECIDED] One global standard; each module names its own errors.** Platform is the first
module, so this section fixes the pattern every later module follows.

### 7.1 The global standard — in `Shared`, written once

- **`DomainError`** — the abstract base of every *expected* business error in the system (a rule
  was broken, something was not found). It carries:
  - `type()` — a stable machine key, e.g. `platform.store_code_taken`
  - `category()` — one `ErrorCategory`
  - `context()` — the values the translated message needs, e.g. `['code' => 'sa']`
- **`ErrorCategory`** — the short, fixed list of error kinds. Domain code picks a category; it
  never knows HTTP.

  | Category | HTTP status |
  |---|---|
  | `NOT_FOUND` | 404 |
  | `FORBIDDEN` | 403 |
  | `CONFLICT` | 409 |
  | `INVALID` | 422 |
  | `UNSUPPORTED` | 415 |
  | `TOO_LARGE` | 413 |

- **One exception handler** (`App\Http\ProblemDetails`, registered in `bootstrap/app.php`) turns
  every `DomainError` into the same RFC 7807 response. The category-to-status table above exists
  only there. Anything that is not
  a `DomainError` is a bug: it is logged with the correlation id and answered with a generic 500
  that reveals nothing internal.
- **Global errors** — only the ones that genuinely belong to no module:
  `Unauthorized` (`FORBIDDEN`), `MoneyException` (`INVALID`), and Laravel's own validation
  errors, which use the same envelope. `MissingStoreContext` is a programming error, not a
  `DomainError`, so it always becomes a 500.
- **[DECIDED 2026-09-18] Errors from outside the modules:** invalid form input answers with type
  `validation_failed` and the field errors; any other HTTP error answers with type `http.{status}`
  (`http.404`, `http.403`) — the same JSON shape, in Arabic or English. A page request (not JSON)
  gets the error page for its status instead, showing the translated title, never the message
  written for developers.

### 7.2 Why module errors instead of one global list of errors

A single global list would be one file every module edits for every new rule. It would grow
without limit, break the ~20-class ceiling on `Shared`, and let one module's change touch every
other module. Keeping the *standard* global and the *errors* local gives consistent responses
everywhere, while each module owns the meaning of its own failures — and its own translations,
under the module's namespace (`platform::errors.store_code_taken`).

### 7.3 Platform's errors

```
PlatformError  extends DomainError        (abstract, module base)
├── StoreNotFound                         NOT_FOUND
├── StoreCodeTaken                        CONFLICT
├── StoreAttributeImmutable               INVALID     code, country or currency
├── InvalidStoreAttribute                 INVALID     code, country or position format  ¹
├── InvalidTaxRate                        INVALID
├── InvalidTimezone                       INVALID
├── MissingTranslation                    INVALID     an Arabic or English value is empty  ¹
├── CurrencyNotFound                      NOT_FOUND
├── CurrencyAlreadyExists                 CONFLICT  ¹
├── InvalidCurrencyAttribute              INVALID     code, exponent or sign format  ¹
├── CurrencyExponentLocked                CONFLICT
├── CurrencyInUse                         CONFLICT    deleting a currency a store uses (§9.7)
├── CurrencyTaken                         CONFLICT    opening a store with a currency another store uses (§9.7 #4)
├── UnknownSetting                        INVALID
├── InvalidSettingValue                   INVALID
├── SettingScopeMismatch                  INVALID
├── MediaNotFound                         NOT_FOUND
├── UnsupportedMediaType                  UNSUPPORTED
├── MediaTooLarge                         TOO_LARGE
├── MediaInUse                            CONFLICT
├── InvalidMediaVariantsTransition        CONFLICT    e.g. retrying an image that did not fail  ¹
├── InvalidMediaAttribute                 INVALID     file name or alt text too long / empty, bad checksum  ¹
├── FailedJobNotFound                     NOT_FOUND   retried or deleted already, or never there (2026-09-29)
├── FailedJobNotRetryable                 CONFLICT    it failed on a queue other than the database one: delete it (2026-09-29)
├── BaseStoreAlwaysActive                 CONFLICT    turning the base store off (2026-10-02)
├── AddressCountryNotFound                NOT_FOUND   not on the address list (stage 7)
├── AddressCountryRetired                 CONFLICT    adding in, or to, a retired country: restore it first
├── AddressCountryInUse                   CONFLICT    retiring a country a store ships to
├── PlaceNotFound                         NOT_FOUND
├── InvalidPlace                          INVALID     kind, parent, country code or name length
├── PlaceRetired                          CONFLICT    adding under a retired region or city
├── PlaceNameTaken                        CONFLICT    a sibling has the name, in either language
├── CountryWithoutPlaces                  CONFLICT    a ship-to country with no region in use
├── CountryShippedByAnotherStore          CONFLICT    a country ships from one store at most
└── StoreOwnCountry                       CONFLICT    taking a store's own country off its list
```

¹ Added during implementation, **[DECIDED 2026-09-18]** kept. The approved list had no error for
some rules in §1 and §8 (a malformed code, a missing translation, a duplicate currency, an invalid
variant transition, an over-long file name or alt text, a malformed checksum); these name them.

### 7.4 The response

```json
{
  "type": "platform.store_code_taken",
  "title": "رمز المتجر مستخدم",
  "status": 409,
  "detail": "Couldn't use the code \"sa\": another store already has it. Choose another code.",
  "correlation_id": "01J…"
}
```

`title` is translated into the signed-in person's **stored** locale (handoff §5.2); for a guest,
the locale of the page they are on. `type` is the error's stable key. `detail` never contains
stack traces, SQL, or another customer's data.
**[Owner, 2026-10-20]** Nor the message an error carries for developers: an error with no sentence
written says its status's. **[Owner, 2026-10-20; built in stage 5 step 10]** In words of its own, not the
admin panel's error page's: a call answers an action, not a page - `errors.json.{status}`, both languages,
"Couldn't do that: something changed meanwhile. Reload and try again." (the page keeps `errors.page.{status}`,
"Couldn't open this page: …"; frontend.md §2.6).

---

## 8 · Test scenarios

### Unit (no framework, no database)

- Store: rejects bad `code` format, missing Arabic or English name, tax rate outside 0–10000,
  invalid timezone; refuses to change `code`, `country_code` or `currency_code`.
- Currency: rejects bad code and exponent; refuses exponent change when in use; allows it when not.
- Currency display: shows the sign when set; shows the abbreviation in the page's language when
  the sign is empty; clearing the sign switches every price to letters.
- SettingDefinition: rejects a key whose prefix is not the declaring module; rejects duplicate keys.
- Setting write: rejects undeclared key, wrong scope, value failing the definition's rules.
- Setting read: returns the default when nothing is stored; typed reader throws on type mismatch.
- Media variants: `PENDING → READY`, `PENDING → FAILED`, `FAILED → PENDING`; `READY` cannot change.
- Media upload rules: public accepts JPEG, PNG, WebP; private accepts PDF, JPEG, PNG; the type
  comes from the file's contents, so a PDF renamed `.jpg` is rejected as public. A checksum that
  is not a lowercase SHA-256 is refused before the database would refuse it (§5.8).
- Audit changes: personal fields are recorded as `"changed"`, never their values; an attribute
  named like personal data is refused with its values.
- Reserved paths: collected from every module, kept out of the `{store}` pattern, and refused
  once the pattern is built.
- Actors: every id is a ULID, kept lowercase; the system actor may carry a requester.
- Every Platform error has a unique `type` and a category.

### Integration (PostgreSQL `touchwood_test`)

- Migrations create the `platform` schema, every table, check constraint and index above.
- Audit triggers reject `UPDATE`, `DELETE` and `TRUNCATE` on `audit_entries`.
- Settings uniqueness holds for both store rows and global (NULL store) rows.
- A currency used by a store cannot be deleted — by `DeleteCurrency` (`CurrencyInUse`, a store on
  or off), and by the database (`RESTRICT`); one no store uses is, by a Super Admin only, audited,
  and gone from the directory at once (§9.7).
- Deleting media another module uses: the module detaches it in the same transaction and the
  audit entry lists where it was used; a use that blocks refuses the delete with `MediaInUse`
  naming it, and nothing changes; a module refusing its own change cancels the whole delete; a
  reference no module reported is still refused by its `RESTRICT` foreign key → `MediaInUse`.
- `StoreScope`: throws with no store context; filters to the current store with one.
- Store context travels into a queued job dispatched inside it.
- `PlatformApi` returns DTOs, never Eloquent models.
- Store and currency caches are invalidated on update.
- An audit entry recorded inside a transaction that rolls back does not exist afterwards.
- The database refuses an IP address on a customer or system audit entry.
- Audit source: a console command is `CONSOLE`, a queued job `JOB`, an integration's request
  `INTEGRATION`, a person's request `WEB`; both dates come from the database clock.
- Imported history keeps its real date and actor and shows when it was written; only the system
  may import, and never with a future date.
- A job queued by a person runs as the system and its audit entry records who asked — through the
  real database queue and worker too; a job queued by a job keeps the original requester.
- A setting named like a secret is refused at boot; a sensitive setting is audited only as changed.
- The audit writer refuses, before the database would: an unknown store, a value too long for its
  column, an action or subject type not written as `module.resource(.event)`, control characters in
  an id, a NUL in a changed value, a requester outside a job or on an import, an import dated at or
  after the transaction's start; an imported date keeps its time zone.
- Every enum stored in a column allows exactly its PHP cases in the column's CHECK.
- Scheduled work is only ever queued jobs.

### Feature (HTTP and console)

- `/sa/ar/...` resolves the KSA store and the language, and remembers both in cookies; an unknown
  store or language returns 404; generated links keep both.
- `/sa` sends a returning visitor to their remembered language, anyone else to Arabic.
- `/` with a valid store cookie redirects to that store; with no cookie, or a cookie naming a
  store that does not exist, it shows the country page in the remembered language or Arabic.
- Reserved paths are never treated as store codes, at any depth; a store code that only starts
  like a reserved word stays reachable; creating a store with a reserved code is refused.
- **A warm request resolves the store from the cache table alone** — two tiny reads, never the store tables — measured against the real database cache (the query-count guard).
- `platform:store:create` refuses an incomplete store and creates a complete one with its audit entry.
- Seeding creates `sa`, `eg`, `ae` with the values in §5.7.
- Upload: an identical public image returns the existing media; identical private files stay
  separate; unsupported type → 415; oversize → 413.
- Upload inside a caller's transaction that rolls back leaves no file behind.
- Variants job writes all 12 variant objects, each really in its format, to the public disk and
  publishes `MediaVariantsReady`; deleting the media mid-run leaves no variant behind.
- An image stuck in `PENDING` 15 minutes is queued again by the sweep and by staff Retry; a
  recent one is not.
- A private media URL is signed, asks the storage to download under the original file name, and
  stops working after it expires; no original and no private file is ever on the public disk.
- Reading media never locks its row.
- A staff action's audit entry records the staff member's IP address.
- Every request gets a new correlation id; one sent in `X-Correlation-Id` is never used.
- Error responses match the RFC 7807 shape in both Arabic and English; each category gets its
  HTTP status; an unexpected exception returns a generic 500 with no internal detail.
- Admin-permission scenarios (403 for a staff member scoped to `sa` editing `ae`) are written in
  Stage 2, when Access provides real roles.
- **Failed jobs (2026-09-29):** a job that fails its last attempt is listed, oldest first, with its
  owner's name for it, when it failed, the tries it was allowed and the error's first line; opening it shows the
  whole error. Retrying puts it back on its queue and off the list, and it runs; deleting removes it
  unrun; each is audited without the error or the data; the same job retried or deleted twice
  answers `FailedJobNotFound` the second time. Nothing is ever deleted on its own. Only a holder of
  `platform.jobs.manage` — never a staff role, since it is admin-only — sees the screen, the menu
  count or the home notice.

### Architecture

- Every Platform command handler asserts a permission (the first real use of this §19 rule).
- The store-scope opt-out appears only in `Application/Query` and Ops.
- Platform enum columns are stored as strings.
- Every class in any module's `Domain/Exception` extends `DomainError` (applies to all later modules).
- `ErrorCategory` → HTTP status mapping appears only in the exception handler, never in `Domain/`.
- No `spatie/laravel-medialibrary` dependency exists.

---

## 9 · Questions

### 9.1 Answered by the owner — 2026-09-16

| # | Question | Decision |
|---|---|---|
| 1 | Errors: one global list, or errors per module? | **One global standard, errors per module** (§7). Recommended in review and accepted by the owner. |
| 2 | `spatie/laravel-medialibrary` or our own `media` table? | **Our own table.** The package is dropped; Intervention Image does the resizing. |
| 3 | Where private files live | **Same `media` table**, `PRIVATE` visibility, served only through expiring signed URLs. |
| 4 | What `brand.com/` does | **Redirect to the store in the cookie; otherwise show the country page.** No IP detection. |
| 5 | Upload limits | **10 MB.** Public: JPEG, PNG, WebP. Private: PDF, JPEG, PNG. |
| 6 | Audit retention and staff IP | **Kept forever. Staff IP address recorded.** |
| 7 | Saudi Riyal symbol | **The new official sign, `U+20C1`**, with fonts chosen to include it. |
| 8 | UAE Dirham symbol | **The new official sign, `U+20C3`** (Unicode 18.0). |
| — | Fallback | **Any currency whose sign has no Unicode character, or which the font cannot draw, shows its letters instead** — same rule for every store (§1.2). |
| 9 | Image variant sizes | **Keep the whole image, limit the longest side** (200 / 600 / 1200 / 2400 px), never enlarge (§1.4). |
| 10 | How long a private file link works | **30 minutes** (§1.4). |
| 11 | Build the event tables (`processed_events`, `outbox_messages`) now? | **No — with the first module that needs them** (§5.6). |
| 12 | Deduplicate identical private files? | **No — public images only.** Companies never share a document (§1.4). |
| 13 | Recover an image whose resize job was lost | **Both:** a sweep every 10 minutes and staff Retry, for images `PENDING` 15 minutes (§1.4, §4.1). |
| 14 | Public originals carry photo metadata (GPS) | **Keep every original private;** public images are shown only through their variants (§1.4). |
| 15 | ULIDs in image file paths vs handoff "never expose the ULID" | **Keep them:** the rule is about human-facing identifiers (§5.4). |

### 9.2 Decisions review — 2026-09-18

Every choice made during implementation without the owner's word was put to the owner.

| # | Question | Decision |
|---|---|---|
| 16 | Tax rate as basis points (15% = 1500) | **Keep** (§1.1). |
| 17 | ISO code as the currency's primary key | **Keep** (§5.1). |
| 18 | How long the store and language cookies last | **One year** (§1.6). |
| 19 | Admin screens and the "view" use cases | **After Access** (§3). |
| 20 | Variants for private images | **No — public images only** (§1.4). |
| 21 | Image limits: 12,000 px a side, 50 million pixels, no animated WebP | **Keep** (§1.4). |
| 22 | Variant quality: AVIF 60, WebP 80, JPEG 82; transparency white in JPEG | **Keep** (§1.4). |
| 23 | Upload limit 10 MiB, settable 1 byte–100 MB with `platform.settings.update` | **Keep** (§1.4). |
| 24 | Base file name only, 255 characters, invisible characters removed; storage paths | **Keep** (§1.4, §5.4). |
| 25 | Variants job: 3 tries, 10 s then 60 s apart, 80 s each; sweep of 100 images | **Keep** (§1.4). |
| 26 | Personal fields in the audit log | **Only "changed", never the values** (§1.5). |
| 27 | Not audited: a duplicate public upload, the system's own maintenance | **Keep** (§1.5). |
| 28 | Take the caller's `X-Correlation-Id`? | **Changed: always make our own** (§1.5). |
| 29 | `platform.settings.update`, `platform.media.update`, `platform.media.variants.generate` | **Keep these names** (§3). |
| 30 | Reserved permissions: create store, create/update currency, variants job | **Keep reserved** (§3). |
| 31 | `validation_failed` and `http.{status}` errors; error pages for page requests | **Keep** (§7.1). |
| 32 | What is a setting and what is a table | **Make it the rule** (§1.3). |
| 33 | Laravel's shared tables in the `public` schema | **Keep** (§5.6). |
| 34 | The CHECKs and errors added during implementation | **Keep all — and the code must catch every one before the database** (§5.8, §7.3). |
| 35 | Placeholder store home page | **Keep until the Content module** (§3). |

After the independent review of the repairs (2026-09-18):

| # | Question | Decision |
|---|---|---|
| 36 | Deleting media another module uses | **Each module detaches or blocks** its own references; all in one transaction; the foreign key stays as the backstop (§1.4). |
| 37 | Source of scheduled work in the audit log | **JOB**: the scheduler queues its work as a job (§1.5). |
| 38 | A guest's id in the audit log | **An id is never a secret**; proof of cart ownership is kept apart (§1.5). |
| 39 | `variants_generated_at` | **Keep** (§5.4). |
| 40 | Whose permission covers detaching media from another module's data | **Each module checks its own**, in the stores concerned; a refusal cancels the delete (§1.4). |
| 41 | May a module store media ids inside JSON? | **No: always a column or link table with a `RESTRICT` foreign key**, so the delete's lock and the backstop cover every reference (§1.4). |
| 42 | Are `city` and `postal_code` refused by name in the audit log? | **No**: a shipping zone's city is not personal; a customer address marks them personal itself (§1.5). |

### 9.3 Still open

To decide when hosting is chosen:
- **Database users for the audit log:** a restricted user for the app (insert and read audit
  entries only) and a separate owner for migrations, so nobody using the app's credentials can
  alter history. Today one user owns everything.
- **Trusted proxies:** which proxy's forwarded IP to trust, so staff IPs are real behind a CDN.
- **CDN purge:** removing a deleted public image's sizes from the CDN's cache.

With the frontend milestone:
- **Error pages** for 409, 413, 415 and 422. Laravel has no page for these statuses, so a page
  request shows only the status text (for example "Conflict"); JSON requests already get the
  translated title and detail. **Built for the admin panel** (2026-10-19, stage 5's screens step 8):
  a signed-in staff member's page request answered 403, 404, 409, 413, 415 or 422 gets the panel's own
  error page with the error's title and sentence (frontend.md §2.6, as built); since 2026-10-20 (owner) an
  admin address no route answers too, through Platform's last route (`PanelNotFoundController`), and a
  page refused on permission says "You don't have access to this page.". **The storefront's built too**
  (2026-10-20, step 9): a page read in a store's shop gets the shop's own error page, in the shop's frame, with
  a shopper's sentence ("This page isn't available. Check the address, or go back to the store.") and Back
  to the Store - a page refused (403) saying the same, so it can't be told from a missing one (owner,
  2026-10-20); a mistyped address under a store
  through Platform's last shop route (`ShopNotFoundController`). An unknown or switched-off store keeps
  Laravel's page (§1.6).

### 9.4 Additions asked for by later modules

Platform changes made while another module was being built, each agreed with the owner and recorded
in full in that module's specification.

| Added | For | What | Recorded in |
|---|---|---|---|
| Stage 2b | Access (staff avatars), B2B (company papers) | `PlatformApi::uploadMediaFor(ModuleUploadDto)`: a module uploads a file for its own use, checked against a permission the module names | `docs/modules/frontend-step-0.md` (P1) |
| B2B step 3 | B2B (replaced and discarded papers; later, anonymized accounts) | **`PlatformApi::deleteMediaFor`**, the mirror of `uploadMediaFor`: a module deletes a **private** file it created, checked against the permission it names; refused while any use of the file remains, and never detaching another module's use; logged as an upload is. Staff deletion of media is unchanged, except that a private file does not exist for staff who may not see private files (next row) | `docs/modules/b2b.md` amendments 4, 5 and 8 |
| B2B step 3 | B2B (company papers) | **Private files leave the media library**: listed only to holders of a new **admin-only** permission, `platform.media.private.view` — a Super Admin always, an admin when a Super Admin gives it to their role — who can already open the library (the permission opens it to nobody); a private row shows its name, upload date and where it is used, and the file is never opened there. **To anyone without the permission a private file does not exist**: describing, retrying or deleting it answers exactly as for an id that never existed. **A holder describes or deletes one with the library's usual permissions on top** (`platform.media.update`, `platform.media.delete`); a use that blocks a delete still refuses it. A private file never has sizes made, so it is never retried and never written to the public disk (§5.4, `variants_status`). **Choosing "private" when uploading in the library** needs the permission too: it is offered only to holders and refused from anyone else. **In the audit log**, a reader without the permission sees each entry about a private file with what was done, when, by whom and from where, but not which file nor what changed. A module's own upload (`uploadMediaFor`) and delete (`deleteMediaFor`) are unchanged | `docs/modules/b2b.md` amendments 5, 6 and 8; `docs/modules/access.md` amendment 49 |
| B2B step 5 | B2B (the bank account an approved company transfers to) | **A text setting may be marked "may be empty"** (§1.3): its value may be the empty text, meaning "not set yet", so a store whose bank account nobody has entered holds no made-up value. Nothing else about settings changes | `docs/modules/b2b.md` amendment 12(b) |
| B2B step 5 | B2B (whether bank transfer is on) | **A module's line in its settings section** (§1.3): one line at the top of the module's section of the settings page, answered by the module for the store shown — "Bank transfer: on", or "Bank transfer: temporarily off — fill in all three to turn it on". Shown only with the section. Nothing else about settings changes | `docs/modules/b2b.md` amendment 13(c) |
| B2B step 6 | B2B (the same file in two sections) | **How the library keeps a file name, public** (§1.4): `Modules\Platform\Public\MediaFilename::kept()` answers a name as the media library would keep it — the name alone, without folders, control characters or invisible formatting characters, trimmed of spaces — so a module can compare a name it is given with the names of files it holds. The media model keeps names by the same function; nothing about what is kept changes | `docs/modules/b2b.md` amendment 17(d) |
| During the B2B stage | Everyone who runs the shop (owner, 2026-09-29) | **Failed jobs** (§3): an admin screen for the queue's failed work — the list, one job's whole error, retry one, delete one — under one admin-only permission, `platform.jobs.manage`, in a new **System** area; a count in the menu and a notice on the admin home while any waits; nothing deleted on its own. The menu entry's count and the home's notice are small additions to the panel, built with it | This section, §3; `docs/modules/frontend.md` E7 |
| 2026-10-02 | Access (Super Admins are invisible) | **[Confirmed by the owner, 2026-10-03]** **`StaffNames`**, a public contract Platform defines and Access binds: the audit log asks it how each staff id on a page — actor, requester, subject — is named to the reader. A Super Admin, to anyone but another Super Admin, is "System administrator", and the entry then shows no id, no IP address, and, for an entry about them, no changes; filtering the log by their id answers no entries. Until a module binds it, nobody is named (`UnnamedStaff`). The audit rows gain `actorName` (filled now), `requestedByName` and `subjectName` | `docs/modules/access.md` amendments 54 and 56 |
| 2026-10-03 | B2B (the type lists' menu entries), any module | **A menu entry offered for any of several permissions**: `MenuEntryDto` takes a list of permissions, and the entry is offered to whoever holds **any** of them in the store being worked in — **since 2026-10-06 in any store** (§9.10: the panel has no store worked in; the screen chooses one where the job is held). A single permission works as before; none still means a "coming soon" entry, shown to Super Admins only. What is offered is still not protection: the handler behind the screen asserts its own permission | `docs/modules/b2b.md` amendment 23(a) |
| 2026-10-07 | Catalog (its screens' photos; the shop's product gallery) | **`PlatformApi::mediaUrlsOf(list $mediaIds)`**: the addresses of a page of media **in one query**, as `mediaUrls()` answers one - a public image's sizes once ready, a private file's expiring link - keyed by the lower-cased id; an id that is not a ULID, or names no media, is left out. The caller still checks its viewer may see a private file first. `mediaUrls()` is unchanged; both read the same way inside | `docs/modules/catalog.md` §2.4 (owner, 2026-10-07, #10) |
| 2026-10-10 | Loyalty (its Points section) | **`points` joins the admin menu's business areas** (`InMemoryAdminMenu::GROUPS`), after Customers and before Staff, as handoff §14's tree has them; the area is Access's `PermissionGroup::Points`. Loyalty registers its entries ("Points settings · Redemptions") with its screens; until then the section is shown to nobody, as every area with no entry is. The role editor lists the areas in `PermissionGroup`'s own order, where Points comes after Companies (Sync and Marketing follow it since 2026-10-17) | loyalty.md §2.3; access.md amendment 66 |
| 2026-10-10 | Loyalty (its programme's settings), every module | **The settings page reads a number or a yes/no only from text that is one** (owner, 2026-10-10, from Loyalty step 1's review): an emptied number field, or text that is not a whole number, is refused with the setting's message instead of being saved as 0, and a switch takes only "true"/"false" (or "1"/"0") instead of reading anything else as off. Cleared, Loyalty's "most of an order points may pay" had saved 0 — redemption off — while the page said "Saved" | loyalty.md §1.5 |
| 2026-10-11 | Catalog (the shop answers each kind of account its own side) | **`ShopperType`, who is looking at the shop** (owner, 2026-10-07): a public contract Platform defines and Access binds, as `StaffNames` — `current(): ShopperKind`, a new public enum: `GUEST`, `INDIVIDUAL` or `COMPANY`. Access answers from the signed-in customer's account type; a staff member viewing the shop, and the system, are guests. **Platform's own answer, until a module binds it, is a guest** (`GuestShoppers`), bound scoped. Platform reads nothing for it | catalog.md §1.13, §2.4, amendment 14(a); access.md amendment 67 |
| 2026-10-12 | Catalog (the menu and the search box on every shop page) | **The shop frame's parts** (owner, 2026-10-07, #9): `ShopFrameParts` and `ShopFramePart`, public contracts — a module registers a class in its service provider (`register(module, class)`), and `ShareStorefront` carries each part's plain data with every page under a store as `frame`, by module (none on the country page). Resolved per request, so a part may depend on who is looking; Platform never knows what one holds. Catalog's is the category menu and the search box's words | catalog.md §4.5 |
| 2026-10-17 | Promotions (its Marketing section) | **`marketing` joins the admin menu's business areas** (`InMemoryAdminMenu::GROUPS`), after Customers and before Points, as handoff §14's tree has them ("Marketing … · Coupons · Segments" comes before "Points"); the area is Access's `PermissionGroup::Marketing`. Promotions registers its entries (coupons, segments, gift levels) with its screens; until then the section is shown to nobody, as every area with no entry is | promotions.md §3, §9.2; access.md amendment 69 |
| 2026-10-19 | Feedback (its Support section) | **`support` joins the admin menu's business areas** (`InMemoryAdminMenu::GROUPS`), after Marketing and before Points, as handoff §14's tree has them ("Support — Product questions"); the area is Access's `PermissionGroup::Support`. Feedback registers its entries (reviews, product questions) with its screens; until then the section is shown to nobody, as every area with no entry is | feedback.md §2.3, §3; access.md amendment 73 |
| 2026-10-18 (built 2026-10-19, stage 5's screens step 1) | Sync (its section, stage 5's screens) | **`sync` joins the admin menu's business areas** (`InMemoryAdminMenu::GROUPS`), after `pricing`; the area is Access's `PermissionGroup::Sync` (access.md amendment 68). Its icon `sync` (Lucide's `RefreshCw`) joins the panel's short list in `MenuIcon`. | sync.md §4.1, §9.4 S6 |
| 2026-10-19 | Loyalty (its screens; the Points menu's Settings entry) | **A settings card can be opened by address**: each module's card on the settings screen gets the `id` `settings-{module}`, and the screen scrolls to the card the address's `#` names once it has drawn — so Loyalty's Points › Settings entry opens the screen at the Points card instead of Platform keeping a second settings screen. **Two icons join `MenuIcon`'s list**: `points` (the area; Lucide's `Coins`) and `redemptions` (Lucide's `TicketPercent`). | loyalty.md §4.1 L6, §9.4 #5 |
| 2026-10-27 (stage 7, **[ACCEPTED by the owner, 2026-10-28]**) | Access (the address form), Shipping (prices by place), Payments | **(a) The places**: Platform keeps the **countries a customer may choose in an address** (Super Admins' list — owner, 2026-10-27 R1) and, per country, its **regions, cities and districts** in both languages, seeded at deployment — KSA and Egypt first, UAE later (C5) — from a list the owner reviews first (S9); **Super Admins may add, rename and retire** them in the panel (C3); a place is **never deleted, only retired** (shipping.md §9.3 #4). **(b) Each store's ship-to countries** — a list per store, set by Super Admins (R2); **a country in one store at most** (R3; a unique key). Reads: `PlatformApi::addressCountries()`, `regions(country)`, `cities(region)`, `districts(city)`, `place(ids)`, `storeCountries(StoreId)`, `countryStore(countryCode)`. **(c) A new error category `UNAVAILABLE`** (HTTP 503) in Shared's `ErrorCategory`, for a gateway that does not answer (payments.md §7). | shipping.md §9.2, payments.md §7 |
| 2026-10-28 (stage 7 step 1, built) | Access, Shipping, Sales | **The places as built, with the owner's answers to step 1's eight questions** (2026-10-28, all as recommended): (1) a store opened in a country another store ships to is refused (`CountryShippedByAnotherStore`) until a Super Admin moves the country off that store; a new store's country joins the address list, a retired one brought back; (2) an address country a store ships to cannot be retired (`AddressCountryInUse`); (3) a retired country or place can be **restored**; (4) retiring a region or a city takes everything under it out of the pickers, their own marks untouched, so restoring brings them back; nothing new is added under a retired place (`PlaceRetired`); (5) a country **has its place list** when it has a city in use (neither it nor its region retired) — `CountryWithoutPlaces`, refused by Platform, which owns the ship-to list; (6) two places of one kind under one parent never share a name, in either language, case aside (`PlaceNameTaken`; a unique index behind it); (7) the lists are sorted by name as the page's language sorts, so the reads take the locale: `addressCountries(locale)`, `regions(country, locale)`, `cities(regionId, locale)`, `districts(cityId, locale)`, `citiesOf(country, locale)`; (8) the address list begins with only our stores' countries on it (not every country); Super Admins add others. Also: `countryStore(country)` answers the store (`?StoreDto`, an off store too); `place(ids)` marks retired whatever is retired itself or under something retired; names keep Latin digits and at most 100 characters; two reserved, store-free permissions, `platform.places.manage` and `platform.store.countries`; the hook `ShipToCountryGuards`, which Shipping fills in its step 3; `UNAVAILABLE` answers 503. No screens: the screens session builds them. | The spec named the places and the reads; the build needed these rules settled. |
| 2026-10-29 (stage 7, built) | Access (the address form), Shipping (the ship-to list) | **The lists loaded, and what a list is** (owner, 2026-10-29): (1) a country **has its place list when it has a region in use** — changing step 1's answer (5): a list may stop at its regions, the customer picking the region and typing the city (`hasPlaces`, the panel's **No place list yet**, `CountryWithoutPlaces`; the repository's `hasLiveRegion`); (2) the address list **starts with five countries**, Saudi Arabia, Egypt, the UAE, Qatar and Bahrain, in use and shipped to by no store that did not already (Oman withdrawn); (3) the migration `2026_10_29_200000_load_address_countries_and_places` loads each country's list once, only into a country with no places yet, from `Infrastructure/Persistence/Places/` (its README names the sources and licences): Saudi Arabia 13 regions, 4,354 cities, 3,721 districts (the national address data; English region names read "… Region"); Egypt 27 governorates, 389 cities; the UAE 7 emirates, Qatar 8 municipalities, Bahrain 4 governorates (the city typed). The migration does nothing while tests run, so tests start from the world before it; `PlaceListsLoadTest` runs the load itself. | The owner had the lists fetched from the web rather than sent, and chose a migration so every server gets them by itself. |
| 2026-10-30 (stage 7 step 4, built) | Shipping | **Every place of a country in one read** — `PlatformApi::placesOf(countryCode)`: the regions, cities and districts in use, in no order (nothing retired, nor under something retired, as the other lists). Shipping reads it for the country-wide "Select all" and its "Places no carrier serves" (shipping.md §1.4, §1.6); asking a city at a time would be one read per city (Saudi Arabia: 4,354). |
| 2026-10-30 (stage 7 step 5, built) | Shipping (asked by the screens session) | **A setting may stay off the Settings page** — `SettingDefinitionDto::$onSettingsPage` (default true): `ListSettings` leaves a definition out when it is false; it is still read and changed through Platform (`UpdateSetting`, its permission) as any other. For a setting its module's own screen edits in its own words: Shipping's store-wide free-shipping amount (in the currency, on Carriers) and box padding (on Boxes). |
| 2026-11-02 | Ops (its panel bell) | **The panel frame's parts** (ops.md §4.15 O1; the owner accepted it with the spec, 2026-11-02): `AdminFrameParts` and `AdminFramePart`, public contracts, the panel's twin of `ShopFrameParts`. A module registers a class in its service provider, and `ShareAdminPage` carries each part's plain data with every panel page for a signed-in staff member as `panelFrame`, by module, never on a partial reload. Platform never knows what one holds. What a part reads is counted in `AdminFrameQueryBudgetTest` | ops.md §4.15 |
| 2026-11-10 (accepted with content.md; built in Content 2/13, #366; `keepMarks` tested on the real account 2026-11-10) | Content (the Translate button), later Feedback F2 and F5 | **A text translator** — `Public/Contracts/TextTranslator`: `isReady()`, and `translate(list $texts, $from, $to, bool $keepMarks = false)` (with `keepMarks`, the texts are XML whose tags the service keeps: content.md §1.3 (a)) answering the same count in the same order, or `TranslationFailed` with a reason (`QUOTA`, `BUSY`, `REFUSED`, `UNREACHABLE`) and never the service's text or the token. Adapters chosen by configuration: DeepL over `deeplcom/deepl-php`, its token `DEEPL_API_KEY` in `.env` only, and a fake for development and tests. In Platform so a module below Content may bind to it | content.md §2.2, §2.3 L1 |
| 2026-11-10 (accepted with content.md, not built) | Content (the old site's addresses) | **An address nobody answers** — `UnmatchedAddresses`, a registry a module adds to: for a GET, the first registered class that answers a redirect wins (the writer's pick). Asked from the two places a path fails today: the 404 for a path no route matches (`/flash-deals`; `/product/x`, as `{locale}` is only a language), and `StoreWithoutLanguageController`'s unknown-store branch, since a single word of 2 to 8 small letters matches `{store}` (`InMemoryReservedPaths::routePattern`; `/blog`). A reserved first segment is never asked (the writer's pick). Nobody registered: the same 404 as today. The second place has the shop's session open; the lookup writes nothing to it | content.md §1.15, §2.3 L2 |
| 2026-11-10 (accepted with content.md, not built) | Content (its menu section) | **`content` joins the admin menu's business areas** (`InMemoryAdminMenu::GROUPS`), after `marketing`, with its icon (`MenuIcon`: Lucide's `LayoutTemplate`); its name in Access's `permission_groups` words | content.md §4.3, §2.3 L3 |
| 2026-11-10 (accepted with content.md, not built) | Content (the store's home) | **`storefront.home` moves to Content**: `StoreHomeController` and `Platform/Storefront/Home.tsx`, the placeholder of §3, are removed and their tests move; Content registers the route under the same middleware. **`/` with no remembered store answers 302 to the base store's Arabic home** (`ChooseStoreController`; handoff §4.1, owner 2026-11-10, content.md Q20 (a)); with one, as today. **Open for PR 10**: whether the country page stays reachable at an address of its own; content.md says only that a shopper changes store with the header's country switch | content.md §1.14, §2.3 L4, §9.4 A3 |
| 2026-11-10 (accepted with content.md; **built with Content PR 4**) | Content (SEO) | **One canonical host**: a request on `www.` + `APP_URL`'s host answers 301 to the same path on the canonical one, without www (content.md Q13 (a)); any other host is untouched. *As built:* `CanonicalHost`, the first global middleware; 301 to a read and 308 to anything else (keeps a body); the target from `APP_URL` alone, path and query kept; an `APP_URL` on the `www.` host is refused at boot when serving HTTP (never in the console, so `config:clear` can mend it). **`ReservedPaths::isReserved(string $segment): bool`** joins the public contract, so Content refuses a redirect from a reserved first word (content.md §1.15) | content.md §1.14, §2.3 L5, §9.3a |
| 2026-11-10 (accepted with content.md; **the robots half built with Content PR 4**: `public/robots.txt` removed, Content's generated `/robots.txt` and `/sitemap.xml` routes in place; the theme middleware waits for PR 9) | Content (the live theme on the shop's pages; robots) | **`StorefrontArea::MIDDLEWARE` gains Content's `content.storefront-theme` after `STORE`** (and `MIDDLEWARE_FINISHING`), which shares `theme.campaign` and `theme.style`; `HandleInertiaRequests` is unchanged and knows no module. `theme.style` holds only values Content's server builds from media ids. **`public/robots.txt` is removed**, as a static file would win over Content's generated one; `ReservedPaths` needs nothing (`/robots.txt` and `/sitemap.xml` hold a dot and never match `{store}`) | content.md §1.8, §1.14, §2.3 L6 |
| 2026-11-20 (built: Content build 4 step 1, `fbd14c05`; Content binds it in `cd1e262f`; `ShopPolicyLinkData` in `02e7e344`; `versionAddresses` 2026-11-21) | Sales (checkout's Terms), Access (sign-up's Terms and Privacy Policy), B2B (the Company Terms) | **A store's published policies** — `Public/Contracts/ShopPolicies` (`published`, `allPublished`, `versionAddresses`), `Public/Enums/PolicyKind`, `Public/Dto/ShopPolicyDto` and `ShopPolicyLinkData`, and Platform's stand-in `NoShopPolicies` (no store has any) until Content binds `ContentShopPolicies`. Platform keeps no policy: the three modules read Content's through it, so none depends on Content (owner, 2026-11-20) | §2.4, §2.3, §2.8; content.md §1.11b, §2.1; sales.md §9.11; access.md amendment 99; b2b.md amendment 36 |

### 9.5 The owner's new direction — 2026-10-01 and 2026-10-02

Decided by the owner after a client request; applied in place in the sections named. Handoff §0.1
records the same change for the whole system.

| Date | Sections | Change | Why |
|---|---|---|---|
| 2026-10-01 | §1.1, §1.6, §3, §4.2, §5.2, §6.1, §7.3 | **A store is on or off**, switched by a Super Admin only (`ActivateStore` / `DeactivateStore`, the reserved `platform.store.switch`). A new store is created off. An off store answers 404 like an unknown code, leaves every chooser and switcher, and disappears from staff screens except history and the audit log; a Super Admin still sees it to turn it on. Work under way in it continues. Reverses the 2026-09-18 "no status, no lifecycle" | A store is set up before it opens, and may be closed without losing its history |
| 2026-10-02 | §1.1, §5.2, §7.3 | **The base store**: one store carries the mark (KSA, set by migration and seed), and it is always on (`BaseStoreAlwaysActive`, a CHECK behind it) | The owner: KSA is the main store; the others may all be on, never all off. A mark on the row, not a store code in the business code (handoff §2) |

### 9.6 Choices made while building the switch — 2026-10-02

Taken during an unattended build, where the spec did not settle the point, as the builder
recommended. **Settled by the owner on 2026-10-03:** #1, #2, #3 and #4 are confirmed as built, #6 was replaced after the review of the foundation (access.md amendment 58(f)),
and #5 is replaced (below).

| # | Sections | Choice | Why |
|---|---|---|---|
| 1 | §2.1, §2.3 | **[Confirmed by the owner, 2026-10-03]** **What other modules are told.** `PlatformApi::stores()` lists **on** stores only — every chooser, switcher and store picker reads it. `storeByCode()` answers an off store's code exactly as an unknown one: a code arrives from a URL, a cookie or a form. `store($id)` still answers **any** store, on or off, so an id from an order, an address or an audit entry names the store as it was. A new `allStores()` lists every store, for work that must reach a store before it opens (Access's starting address format and B2B's starting type lists use it). `StoreDto` gains `isActive` and `isBase` | The safe default for a module that forgets: whatever `stores()` offers is open. History keeps its names |
| 2 | §3, §5.7 | **[Confirmed by the owner, 2026-10-03]** **The seed** turns on each launch store it creates, at once, through `ActivateStore` (audited, as the system), and marks KSA the base store when no store carries the mark. A store that already existed is left as it is, so running the seed again never undoes a Super Admin's switch | The launch stores are live; the seed must not fight the switch |
| 3 | §3, §1.6 | **[Confirmed by the owner, 2026-10-03]** `UpdateStore` on an off store answers `StoreNotFound` to anyone who may not switch stores — the stores screen lists it only to them; a Super Admin may still edit it | "As if it were never there" for every use case, not only the list |
| 4 | §1.5, §6.1 | **[Confirmed by the owner, 2026-10-03]** **Audit**: `platform.store.activated` and `platform.store.deactivated`, each with `is_active` before and after; `platform.store.created` also records `is_active` (false). A switch to the state the store is already in writes, audits and announces nothing | Each switch is a change someone may ask about later; nothing happened when nothing changed |
| 5 | §1.6 | **[Replaced by the owner, 2026-10-03]** The overnight pick, that an off store was a store to work in for nobody, a Super Admin included, is replaced. **A Super Admin may work inside an off store, to prepare it before it opens**: the panel's store switcher offers it to them, marked Off, and they may choose it as the store they work in and set its settings, address format and B2B lists. A staff member who covers it sees it in the switcher, marked Off and disabled with the reason, and cannot choose it. Anyone else never sees it. The shop, customers, guests and other modules still treat it as never there (§1.6) | The owner: a store is prepared before it opens, without showing it half ready (access.md amendment 58(a)) |
| 6 | §1.6 | **[Replaced by the owner, 2026-10-03, after the review of the foundation: access.md amendment 58(f)]** The overnight pick read: the handlers that change one store's data by id — a setting, an address format, a B2B list — do not refuse an off store themselves; no screen offers it. Refused in code: choosing the panel's store, saving a customer's address, and the stores screen's own update (#3) | Kept small for the night; the screens are where an off store must not appear |

### 9.7 The owner's fix list — 2026-10-04 (point 11, currencies)

The owner asked what creating a currency does, and how to know whether one is used. Answered: a
currency is only a store's currency, fixed when the store is opened (from the command line); adding
one changes nothing until a store is opened with it. **The owner's answer (D15):** keep "Add
Currency"; add **Delete** for a currency no store uses; **name the stores** using each; fix "1
stores" and the digits.

| # | Sections | Decision |
|---|---|---|
| 1 | §1.2, §3, §7 | **`DeleteCurrency`**: a Super Admin (`platform.currency.delete`, reserved like creating and changing one) deletes a currency **no store — on or off — uses**; any store using it refuses the delete (`CurrencyInUse`), with the foreign key's `RESTRICT` behind it. The currency row is locked before the stores are counted, so a store opened with it at the same moment cannot slip through. Audited (`platform.currency.deleted`, with what it was); the directory's cache is invalidated in the same transaction. |
| 2 | frontend.md E3 | **The currencies screen names the stores** using each currency — "Used by Saudi Arabia, Egypt", an off store marked Off — instead of a count (which read "1 stores"), and "No store yet" otherwise; the exponent's lock names them too. A card no store uses offers **Delete Currency…**, confirmed in Geist's Destructive Action Modal by typing the code. Numbers in a sentence are in Latin digits, as every number is since 2026-10-06 (frontend.md §1.8). |
| 3 | §3, frontend.md E1 | **Stores are created on the stores screen too** (owner, 2026-10-06), replacing [DECIDED 2026-09-19] "a console command only". A Super Admin's **Add Store** form takes everything at once — code, both names, the country (picked from a list), the currency, the tax rate, the time zone (filled from a country that has only one, changeable) and the position — so a store is still never half-configured; it is created **switched off**, to be prepared and turned on (§1.6). `CreateStore` is the one use case behind both the form and the command, which stays. |
| 4 | §1.2, §3, §5.2, §7 | **One currency, one store** (owner, 2026-10-06): a currency serves at most one store — refused in `CreateStore` (`CurrencyTaken`) and by a unique index on `platform.stores.currency_code`. The form's currency is **never typed**: it is picked from the currencies **no store uses**, or **created in the same form** — "New Currency" is always offered, and is the form itself when no currency is free; the new currency and the store are made in one transaction (`CreateStore` carries the new currency, asking `platform.currency.create` too). A store's currency still never changes; a currency's names and sign are changed on the currencies screen. |

### 9.8 The admin home — 2026-10-04/05 (the owner's fix list, point 6)

The owner asked for a home with "a brief of
everything", for one store or all stores. **Answers:** D11 (a) — the frame and the first cards now;
D12 — the first cards are **Company Approvals** and **Stores, failed jobs, storage**, and the sales
figures (products sold, money taken, each store's sales, products about to run out) come with the
modules that hold them; the home opens on **All Stores** for a reader whose reach is every store.

| # | Sections | Decision |
|---|---|---|
| 1 | §2.6 | **The home-card contract**: modules register cards as they register menu entries; each card has its permission and speaks for a scope — one store or all stores; the home shows only the cards the reader may see in that scope (frontend.md §2.2). |
| 2 | §2.6 | **Platform's card, Stores and System**: stores on and off (`platform.store.view`; in All Stores only — a single store's state is on the stores screen; **stores off only to whoever may switch stores**, `platform.store.switch`, as the stores screen lists off stores only to them, §1.6), failed jobs (`platform.jobs.manage`, linking to them), and storage used by the media library (any media permission). Each figure is shown only with its own permission; the card, with any of them. Failed jobs and storage belong to no store, so they read the same in either scope, and are the card's `storeFree` actions. |

### 9.9 The staff view's off stores — 2026-10-05 (the owner's fix list, point 13)

D14: the staff
view shows the shop as a visitor sees it, **plus the stores that are switched off** (access.md §1.11,
amendment 60).

| # | Sections | Decision |
|---|---|---|
| 1 | §1.6, §2.7 | **An off store opens in the shop for a Super Admin's staff view — to look only** (GET, HEAD), and the shop's store switch lists it marked Off; for everyone else it stays a 404 and unlisted. Platform asks the **off-store viewers** registered by other modules (`OffStoreViewers`), because only Access knows a staff view; `storeByCode()` and `stores()` are unchanged for every other caller. Whose staff view it is is Access's to know: a Super Admin's only (owner, 2026-10-06: "staff cant view an off store, only super admin can"). |

### 9.10 No store "worked in" — 2026-10-06 (the owner, after looking at the panel)

The owner: the sidebar's logo goes Home only; Home chooses its own store for its figures; every store
screen has its own store filter; times in the screen's store, else KSA (frontend.md §2.2, §1.10;
access.md amendment 64).

| # | Sections | Decision |
|---|---|---|
| 1 | §2.6 | **Home's scope is the store chosen on Home** (`/admin?store=<code>`), or All Stores where offered — no longer the store worked in. `HomeCards::forCurrentActor(?string $store, bool $allStores)` keeps its shape; the caller passes the chosen store. A store outside the reader's list is refused (403). |
| 2 | §9.4 | **A menu entry offered for any of several permissions is offered when one is held in any store** — the panel has no store worked in; the screen then chooses a store where the job is held. |
| 3 | §1.3, §3, frontend.md E4 | **Settings has its own store filter** for a store's own settings (`?store=<code>`): the stores where the reader may read store settings — a Super Admin every store, an off one marked Off; anyone else their stores that are on. Saving a store's setting sends the store's code. **`UpdateSetting` refuses an off store to anyone but a Super Admin** (`StoreNotFound`, as `UpdateStore` does, §9.6 #3): the store picker used to guarantee it. With no store asked, the page shows the first store that is on: nobody lands in an off store without choosing it, a Super Admin included (kept from the review of the foundation, 2026-10-03; confirmed by the owner, 2026-10-07). The same holds for every store filter (`StoreChoices::chosen`). |
| 4 | §1.6 | **A Super Admin's off stores are offered in every store filter, marked Off**, to prepare them before they open (§9.6 #5). Anyone else's filters list only stores that are on. |
| 5 | frontend.md §1.10 | **Times in the panel** are written in the zone of the store the screen is filtered to, else the **base store's** zone (the store marked `is_base`, KSA). The base zone is a shared page value (`panelTimezone`); a store screen sends its store's zone beside it as its own page value (`storeTimezone`), which the page reads first. A page value never takes a shared value's name. |

### 9.11 The panel's frame, read once per request — 2026-10-08 (the owner: "recommended for all, 15 is the page's own")

Measured with access.md amendment 65: the admin panel's frame asked the settings snapshot three times
and the store directory twice on every page, each a read of the cache table (2 queries).

| # | Sections | Decision |
|---|---|---|
| 1 | §1.3, §5 | **The settings and the store directory are read once per web request.** `DatabaseSettings` and `CachedStoreDirectory` are bound **scoped**, no longer as singletons, and keep the snapshot they read for the rest of the request. A wrapper could only have remembered each answer apart, so the snapshot is kept by the class itself. **Never for the system**: a console command or a queued job reads the cache every time, as before. **A change forgets**: after `invalidate()` the rest of the request reads the cache, so a change made in the request is never answered from memory; a change another process commits while the request runs is seen by the next request. **Never inside a transaction opened after the request began** (access.md amendment 65 (h), kept by the owner, 2026-10-09): a check made there, after its locks - an off store refused, say - reads the cache as before, and nothing read there is kept. Nothing outlives a request or a job: Laravel forgets scoped instances before each queued job, and a web server process serves one request. A warm storefront request reads the store directory once, 2 queries, though two parts of the page ask (`StoreResolutionTest`). |
| 2 | frontend.md §5 | **15 queries is a page's own budget**; the panel's frame is counted apart, with its own recorded number (access.md amendment 65 (f)). |

### 9.12 The places screens' questions — round 1 (2026-10-28)

Asked by the screens session for §4.3. Option **(a)** is the recommended one in each. **Answered by the owner,
2026-10-29**: Q4 — "what's the best and matches our references, go with it": **(c)**, a page per level with a
trail (shadcn's Breadcrumb; §4.3 says why); **every other question (a)**. No round 2.

| # | Question | Options and their effect |
|---|---|---|
| 1 | Where do the places live in the menu? | **(a)** an entry in Store Settings, after Currencies — beside the other Super Admin lists. (b) The System group — with Audit and Failed Jobs, less where one looks for addresses. |
| 2 | Where is a store's ship-to list set? | **(a)** On the Stores page, a **Ships to** part in each store's card — the store is where one thinks of it, no new page. (b) Its own page per store — more room, one more page. (c) On the places page, a **Ships from** store picker per country — one place for both, but a move is two steps underneath (remove, then add) and Shipping's carriers can stop the first. |
| 3 | Who sees a store's ship-to list? | **(a)** Everyone who may open the Stores page, read-only; Add and Remove for Super Admins only. (b) Super Admins only — admins would not know which countries a store serves. |
| 4 | How is a country's place list laid out? | **(a)** Three columns side by side — regions, the chosen region's cities, the chosen city's districts; one column at a time on a phone, with Back. Quick to work through hundreds of places. (b) One tree that opens level by level — long once a city has many districts. (c) A page per level with a trail (country › region › city) — one more page load per step. |
| 5 | Retired countries and places? | **(a)** Listed after the others, greyed, marked Retired, with Restore — shown only while **Show retired** is on (off at first). (b) Always listed at the end. (c) Hidden, with only "3 retired — show". |
| 6 | Finding a place? | **(a)** A filter box on each column, narrowing it as it is typed, in either language — the column is already loaded, no server work. (b) One search across the whole country — needs a new backend read. (c) None. |
| 7 | Retire's confirmation? | **(a)** A dialog saying what goes with it — "its :cities cities and :districts districts leave the address form and the price pickers; what already names them keeps them; you can restore it" (needs counts from the backend, §4.3 B3). (b) A plain "Retire :place?" — no counts. (c) No dialog: Restore undoes it. |
| 8 | A country a store ships to cannot be retired (step 1, Q2). On the screen? | **(a)** Retire shown out of reach with the reason and a link to that store — Feedback's rule. (b) Offered, and refused by the server. |
| 9 | What does the countries list show? | **(a)** Name and code, **Ships from** (the store, or No store), **No place list yet** or its region and city counts, **Retired**; Open, Retire or Restore. (b) Name, code and Retired only — no backend read beyond the list, but no warning before a store is refused the country. |
| 10 | Adding an address country? | **(a)** The shared country combobox (as Add Store's), every ISO country not on the list; a retired one stays on the list with Restore. (b) A typed ISO code. |
| 11 | Adding and renaming a place? | **(a)** A small dialog: Arabic name, English name, both required. (b) Edited in the row itself — quicker, but two names do not fit a row on a phone. |
| 12 | Adding many places at once (a pasted list)? | **(a)** Not now: the lists are seeded by the backend from the list you review; the screen adds one at a time. (b) A paste box per column ("Arabic \| English" per line) — a new backend command. |
| 13 | Moving a place to another parent (a city to another region)? | **(a)** Not offered: retire it and add it again where it belongs — what already names the old one keeps it. (b) A Move command — new backend work, and a moved city would carry its prices into another region. |
| 14 | The ship-to Add picker? | **(a)** The address countries in use; one another store ships to, or one with no place list, listed out of reach with its reason and a link; the store's own country first, marked Own, with no Remove. (b) Only the countries that can be added — nothing says why one is missing. |
| 15 | Remove's confirmation for a ship-to country (the backend session's answer, 2026-10-28: saved addresses stay; each next quote applies the new rule — no store ships there: the order can still be placed, staff-handled, no carrier, the fee to be confirmed, no online payment; another store ships there: checkout refuses it and points to that store) | **(a)** A dialog that says so: "Remove :country from :store? Saved addresses there stay. Until another store ships there, orders to :country are handled by staff: no carrier, the fee confirmed later, no online payment." (b) A plain "Remove :country?" |
| 16 | Who builds the panel reads (§4.3 B1–B4)? | **(a)** The backend session, as in stage 6 (sales.md §9.4 R1-36) — the reads stay with whoever owns Platform's Application layer. (b) The screens session, in Platform's Application layer, with the screens — one session, one PR, but outside the screens session's usual layer. |
| 17 | The menu entry's and page's name? | **(a)** **Countries and Places** / **الدول والأماكن**. (b) **Places** / **الأماكن**. (c) **Address Places** / **أماكن العناوين**. |
| 18 | The changes' history? | **(a)** Nothing on these pages: the audit log already shows each change. (b) A History link on each row to the audit log, filtered to it — the audit log has no such filter today. |
