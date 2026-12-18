# Access — Module Specification

**Status:** **APPROVED** by the owner, 2026-09-19 (PR #24). Changes from here on are amendments and
need the owner's agreement (§9.4).
**Tier:** 2 (identity). **Depends on:** Platform. **Needs from shared plumbing:** nothing — it
publishes events but consumes none, so `processed_events` and `outbox_messages` (handoff §4.5)
are still not needed. **Build stage:** 2.
**Source:** `docs/HANDOFF.md` §4.1, §5.2, §5.3, §7, §14, §15, §16, §17; `docs/modules/platform.md`
(the shape this spec follows); the owner's answers to the Access questions, 2026-09-18 and
2026-09-19 (§9.1).

Access owns **who someone is and what they may do**: customer accounts and their verification,
staff accounts, roles and permissions, sign-in and sessions, addresses, and account deletion. It
replaces Platform's interim `ActorContext` and `Authorizer` with the real ones.

Items marked **[DECIDED date]** are the owner's answers (§9). Everything else follows directly
from the handoff or from Platform's approved rules.

**Delivery [DECIDED 2026-09-18]:** backend only — domain, tables, use cases, HTTP endpoints and
tests, like Platform's Stage 1. The HTTP endpoints are those of the sign-in flows; staff and role
management endpoints come with their screens (amendment 12). The screens (registration, sign-in, verification, the admin
sign-in and 2FA, staff and role management) are built in the **frontend foundation stage** that
follows Access, together with Platform's admin screens.

---

## What this module does not own

| Concern | Owner |
|---|---|
| Company data, documents, company status (`PENDING`…`SUSPENDED`), the company application | B2B (stage 3) |
| Carts, including merging a guest's cart into an account | Sales (stage 6) |
| Wishlists | Feedback (handoff §13.1) |
| Order, marketing and operational notifications; newsletters | Ops (stage 8) |
| The email and SMS **providers** long term | Ops — Access sends its own security messages until then (§2.3) |
| Stores, settings storage, media, the audit log, store context | Platform |
| The final "may place an order" decision (needs the company status) | Sales, combining Access and B2B (§2.1) |

---

## 1 · Aggregates and invariants

### 1.1 Customer

A person or company that buys. **One account for every store** (handoff §4.1: customer identity
is global).

| Attribute | Invariant |
|---|---|
| `id` | ULID. Also the actor id in the audit log. |
| `email` | Required, a valid address, unique regardless of letter case. **Never changes** **[DECIDED 2026-09-18]**: a customer who needs another email registers again. |
| `password` | Stored only as a hash. Rules in §1.8. |
| `first_name`, `last_name` | Required at registration **[DECIDED 2026-09-18]**, editable. Personal data: audited only as "changed". |
| `account_type` | `INDIVIDUAL` or `COMPANY`, chosen at registration, **immutable** (handoff §7.2, §16). |
| `status` | `ACTIVE` or `BLOCKED` (handoff §7.4). Controls **sign-in** only. |
| `email_verified_at` | Set when the verification link is used. |
| `phone` | E.164 (`+9665…`), **any country, unique across customers** **[DECIDED 2026-09-18]**; digits typed on an Arabic keyboard are taken as 0–9 (amendment 63). Null until the first phone is verified; **never null again** once set (handoff §7.3). |
| `phone_verified_at` | Set with `phone`. |
| `locale` | `ar` or `en`: the page's language at registration, editable. Emails and SMS use it (handoff §5.2). |
| `home_store_id` | **The store the account was registered in, fixed [DECIDED 2026-09-19].** It decides which store's staff see the customer (§3.3). The customer can shop in every store. **When it is off** (owner, 2026-10-01, amendment 53), the account keeps working: they sign in and shop in the stores that are on; their home store's pages are closed to them like to everyone. |
| `last_store_id` | The last store the customer used. After signing in — on any device — they land there **[DECIDED 2026-09-19]**; emails sent later (not during a request) link to it. When that store is off, they land on the store chooser instead (amendment 53). |
| `terms_policy_id`, `terms_policy_version`, `privacy_policy_id`, `privacy_policy_version`, `terms_accepted_at` | The store's published Terms and Conditions and Privacy Policy accepted at registration by the one tick - each Content's policy and the version of its text the form showed, read through Platform's `ShopPolicies` - and when **[DECIDED 2026-09-19; flags-2026-11.md S3.4, F18; amendment 99]**. Each policy with its version, or neither. **A store with no published Terms still lets people sign up** and records none (owner, 2026-11-20): it takes no orders until it has them (sales.md §9.11). `terms_version`, the retired typed setting's value, is kept for the accounts made before 2026-11-20 and empty since. |
| `deletion_scheduled_for` | Set while a deletion is pending (§1.10). |
| `anonymized_at` | Set once the account is anonymized. |

**Ordering eligibility.** Handoff §7.4 defines `canPlaceOrder`. Its company part needs the
company's status, which B2B owns, and B2B depends on Access — so Access cannot evaluate the whole
rule. Access exposes the person's part (`ACTIVE`, email verified, phone verified, no deletion
pending) and the account type; **Sales**, which depends on both, combines it with B2B's
`company.status == APPROVED`, with no branching beyond the account type (handoff §7.4).

**A company account [DECIDED 2026-09-19].** At registration the customer chooses individual or
company, and the flow differs: a company enters its company data and documents (handoff §8.1).
Access registers the account (the responsible person's name, email, password); **B2B** owns the
company application that follows. The frontend presents both as one wizard. Until B2B exists, a
company account can register and sign in but has no company, so it cannot order.

### 1.2 Registration and email verification

Handoff §7.2: register (email + password) → email verification link → add phone → SMS code →
ordering unlocked.

- Registering needs: email, password, first and last name, account type, and acceptance of the
  terms and privacy policy **[DECIDED 2026-09-19]**. ~~the accepted version is recorded (the current
  version is a setting staff change when the terms change)~~ **Since 2026-11-20 (amendment 99;
  flags-2026-11.md S3.4, F18)** the sentence "I accept the Terms and Conditions and the Privacy
  Policy." names the store's published ones, each a link opening its page in a new tab, its name
  plain text while the store has none published; the account keeps the policy and the version of
  each that the form showed. The typed setting `access.customer.terms_version` is retired. No
  address is asked (§1.9). The account starts `ACTIVE`, unverified.
- The verification link is signed, single-purpose, and expires after **24 hours**
  **[DECIDED 2026-09-18]**. It can be resent; resending is rate-limited, and a send that fails is
  said and not counted (amendment 93).
- An unverified customer can sign in, browse and build a cart; only ordering needs both
  verifications.
- **An email already registered** is told plainly: "You already have an account — please sign in"
  **[DECIDED 2026-09-19]** — in the same words whether it belongs to a customer or to a staff
  account, so staff addresses cannot be found by trying them (amendment 39).
- **Registering signs the customer in at once** (amendment 39): they arrive on the store's page
  signed in, with the verification email on its way, and order once both verifications are done.
  If the email fails they still land signed in, and can ask for the link again (amendment 93).

### 1.3 Phone

Handoff §7.3. One phone per account; adding and changing both go through an SMS code.

- **First phone:** the customer enters a number → an SMS code → on the right code, `phone` and
  `phone_verified_at` are set.
- **Change:** a pending change (handoff §7.3's `pending_phone_changes`, here a `phone_codes` row
  with purpose `CHANGE`, §5.2) holds the new number and the code's hash. The old number stays live
  until the new one verifies; then they swap and the pending row is deleted. There is no way to
  remove a phone.
- A number already used by another customer is refused when it is **entered**, not after the code.
- **SMS codes [DECIDED 2026-09-18]** (provisional until the SMS provider is chosen, handoff §15.3):
  6 digits, valid **5 minutes**, resend after **60 seconds**, at most **3 per hour** per number
  (amendment 28), at most **5 per hour** per account and **500 per hour** in the store (amendment 85),
  **5 wrong tries** and the code is dead — a new one must be requested. Codes are stored only as a
  hash.

### 1.4 Staff user

Handoff §7.6.

| Attribute | Invariant |
|---|---|
| `id` | ULID. |
| `email` | Required, unique regardless of case. The invitation goes there. An email belongs to a staff account **or** a customer account, never both (amendment 13). Changed only through a link sent to the new address (amendment 17); someone invited who has not accepted gets a new invitation there instead (amendment 25). |
| `password` | Set by the staff member when accepting the invitation; the admin never knows it. Rules in §1.8. |
| `first_name`, `last_name`, `job_title`, `date_of_birth`, `country`, `address` | The profile (handoff §7.6). Personal data. **Required at invitation** except the address (amendment 15): names and job title up to 100 characters, the date of birth in the past and after 1900, `country` any ISO 3166-1 alpha-2 code, the address free text up to 500. |
| `phone` | E.164 (digits typed on an Arabic keyboard taken as 0–9, amendment 63), **verified by SMS before first sign-in**: it receives the 2FA codes **[DECIDED 2026-09-18]**. Entered by the admin at invitation, verified — or first corrected — by the invitee when accepting (amendment 15). **Unique among staff** (amendment 13). |
| `avatar_media_id` | Optional **public** Platform media **[DECIDED 2026-09-19]** — a column with a `RESTRICT` foreign key, registered as a detachable `MediaUsage` (Platform rule, 2026-09-18). |
| `locale` | The **communication language**: every email and SMS code to this person uses it. Chosen at invitation (default: the inviting admin's), changed in the person's own settings. The panel's EN/AR switch changes only what is displayed, at once, and does not change it (amendment 16). |
| `status` | `INVITED`, `ACTIVE`, `DISABLED` or `CANCELLED` (§4.3, amendment 29). **Never deleted** **[DECIDED 2026-09-18]**: the audit log names them forever. |
| `is_super_admin` | Only set by the console command (§1.6). |
| `critical_sms` | Whether Ops' critical SMS reaches the person (amendment 81): **on by default**; the switch is shown, and may be changed, only by a Super Admin, the only one sent it; changing it is audited. |
| `was_super_admin` | Set with `is_super_admin` and **never cleared**: a revoked Super Admin stays hidden from everyone but a Super Admin, and is listed to them as a former one (amendment 57). |

**Phone.** It receives the 2FA codes, so it is verified by an SMS code when the invitation is
accepted. A staff member changing their own phone **gives their current password first** (amendment
46(b)) — a wrong one counts towards the same lockout as signing in — and then confirms the new
number with a code before it takes effect. An admin with `access.staff.update` may change it (a lost phone); the staff member
then verifies the new number at their next sign-in. A Super Admin's phone is changed only by the
Super Admin themselves (confirmed by a code) or by console command (§1.6).

**Password reset** works as for customers, by an email link, valid **30 minutes** for staff
(amendment 31). It never skips the SMS code at sign-in.

**Notification preferences** (handoff §7.6): for each topic — new orders, company applications,
low stock, campaign expiry, Sync problems (amendment 71) — an email toggle and an in-panel toggle. Access stores them; Ops reads
them later through `AccessApi`. A new staff member starts with every in-panel toggle on and every
email toggle off (amendment 19).

### 1.5 Roles, permissions and assignments

Handoff §7.5, with the owner's answers **[DECIDED 2026-09-18, 2026-09-19]**:

- **Our own tables**, not `spatie/laravel-permission`: the store scope lives on each role
  assignment, which that package cannot express (handoff §3 amended).
- **One role per staff member.** The role has a name in Arabic and English and a set of permissions
  — **at least one** **[DECIDED 2026-09-19, amendment 7]**.
- **Assigning a role [DECIDED 2026-09-19]:** the admin picks a saved role, then either keeps it as
  it is — the staff member holds that saved role — or edits it: every action is shown, ticked or
  not, the admin changes them within their own permissions, and the result is saved as that staff
  member's personal role.
- **Saved roles** are shared: many staff can hold the same one, and **editing a saved role changes
  it for everyone who holds it**. Admins can create new saved roles and clone one into a new
  saved role (a copy at creation time, never live inheritance). **Saved role names are unique in
  each language, ignoring case** **[DECIDED 2026-09-19, amendment 7]**.
- **Editing a staff member's role from that staff member's page** gives them a **personal role**:
  a copy of the saved role with the change, belonging to that one person. Nobody else changes. A
  personal role never appears in the list of saved roles; editing it again changes only that person.
  It starts with the saved role's names, which the admin may change, or is built from scratch; it
  is **deleted when its holder is moved to a saved role** **[DECIDED 2026-09-19, amendment 7]**.
- **Stores are chosen per staff member, with exceptions [DECIDED 2026-09-19].** The role holds only
  the actions, so a saved role such as "Order fulfilment" works in any store. For each staff
  member the admin ticks the actions' stores once — KSA, UAE, Egypt, or all stores, now and
  added later — and that choice, **Where It Reaches**, applies to **every action** in the role and
  **bounds every one of them** (amendment 59): no action reaches a store outside it. With two or
  more stores, or every store, any single per-store action can then be given **Custom** stores for
  that person, ticked among the reach's stores only, at least one: *view orders in KSA and UAE,
  refund only in KSA*. With one store there is no per-action choice. A choice equal to the reach is
  not kept, and a smaller reach cuts every custom choice to it (one left empty stops the save,
  naming the action). An action added to a saved role later reaches each holder in their chosen
  stores. The screen: the role, its actions, Where It Reaches, then each action's stores — All
  Selected Stores or Custom — only for a reach of two or more stores or every store.
- A staff member's **stores**, for who may see and manage them (§3.3), are their reach alone
  (amendment 59, replacing amendment 9's "plus every store an exception adds").
- **Nobody grants more than they hold** **[DECIDED 2026-09-18]**: a role can contain only
  permissions its author holds, and an assignment can cover only stores its author covers, for
  those permissions. Among people, only a Super Admin is unlimited; so is the system when a
  console command acts, while a queued job acts under the permissions of whoever queued it.
  Checked in code on every change.
- **Editing a saved role** reaches every store where it is held, so only a **Super Admin** or an
  admin who **covers every store of every holder** (and holds every permission in it) may edit it
  **[DECIDED 2026-09-19]** — covering meaning holding `access.staff.assign_role` there (amendment 11). A KSA + Egypt admin can edit a role held only in KSA and Egypt, never
  one held in UAE; a single-store admin has no authority over another store.
- **Reserved permissions** (e.g. `platform.store.create`) exist so handlers can assert them but
  are never offered in the role editor and can never be put in a role: only a Super Admin holds them.
- **Deleting a saved role** that anyone holds needs a **replacement** **[DECIDED 2026-09-19]**: the
  admin picks another saved role and every holder moves to it (the no-escalation rule applies to
  the move). Without a replacement the delete is refused, listing the holders.

**Three levels: Super Admin → admins → staff [DECIDED 2026-09-19, amendment 9].**

- Every role has a **level**, `ADMIN` or `STAFF`. Whoever holds an admin role is an **admin**;
  whoever holds a staff role is **staff**.
- **Admin-only actions** — the five management ones (`access.staff.invite`,
  `access.staff.update`, `access.staff.assign_role`, `access.staff.disable`,
  `access.role.manage`), the two that reach a customer's account (`access.customer.block`,
  `access.customer.delete`, amendment 43), `access.staff_settings.update`, the numbers that
  decide how staff sign in (amendment 46(a)), and Platform's `platform.media.private.view`, which
  lists private files in the media library (amendment 49) — can be put only into admin roles.
  Staff manage no roles and no people, and change no rule of signing in. A **store's own**
  settings — how many addresses, its verification numbers — stay an ordinary action,
  `access.settings.update`.
- **Only a Super Admin** creates, clones, edits or deletes admin roles, gives anyone an admin role,
  and manages admins. No admin manages another admin, or themselves.
- **Admins** create and edit saved staff roles, and manage staff.
- **An admin manages a staff member only if the admin covers all of that person's stores** — holds
  the management action being used in every one of them (amendment 11). This holds for changing
  their role and for every action on the whole account: disabling them, their profile and phone,
  their invitation. A KSA-only admin manages KSA-only staff. A KSA+UAE
  staff member is managed by a KSA+UAE admin, an admin with more stores, or a Super Admin.
- **Redirecting an account** — a new email or phone, a resent invitation — also needs every action
  of the person's role, in the stores it reaches for them (amendment 26): otherwise an admin could
  take over an account holding more than they do.
- **Nobody works without a role** (amendment 27, as amendment 45(b) settled it). There is no
  account without one: revoking a Super Admin is a console action, so it **closes the account** —
  `CANCELLED`, no password, every session ended, the email and phone free at once — and a former
  Super Admin who is to stay is invited again. Deleting a role its holders still hold needs a
  replacement: without one the delete is refused, listing the holders (`RoleInUse`).
  `EnableStaff` still takes the role it enables with, for the one account a migration or an import
  could leave without one.
- **A staff member's stores** are the store row chosen for them — their reach — alone: an action's
  own stores lie inside it (amendment 59). A staff member with one store is listed under that store; one
  with two or more is listed as **centralized**, and only an admin with the same stores or more
  manages them. "Centralized" is not stored anywhere: it is what the screens call a staff member
  whose stores number more than one, read from the assignment.
- `access.staff.view` is an ordinary action that a staff role may hold. Its holder sees the staff
  whose stores all lie within their own stores for that action: a KSA-only holder never sees
  KSA+UAE staff, and a KSA+UAE holder sees KSA, UAE and KSA+UAE staff.

**Store-free permissions [DECIDED 2026-09-19, amendment 4].** Each permission is declared either
**per store** or **store-free**. A store-free permission concerns nothing that belongs to one
store, such as uploading or deleting media, or managing roles. Holding it is enough, whatever the
person's stores. The role editor shows its store boxes ticked and disabled: it has no store
choice and no exception. A handler checks a store-free permission only with
`PermissionScope::global()`, and a per-store one only with `store()` or `allStores()`. Any other
check is a programming error and fails at once.

**"Every store" [DECIDED 2026-09-19, amendment 5].** A change that reaches every store
(`PermissionScope::allStores()`, e.g. a global setting) needs the permission with **All stores**.
Ticking every current store one by one is not enough, because the change also reaches stores
opened later.

**The permission catalog.** Every permission is declared in code by the module that checks it,
with its labels in Arabic and English, whether it is reserved, and whether it is per store or
store-free. Platform publishes its list in its public contract (a small Platform addition, §2.5);
modules above Access declare theirs through `PermissionCatalog` (§2.2). A role can only hold
declared permissions. Permission names follow `{module}.{resource}.{action}`.

**Renamed and removed permissions [DECIDED 2026-09-19, amendment 3].** A module that renames or
removes a permission declares it (`renamed()`, `removed()`, §2.2; a new one given once to the holders of another, `copied()`, amendment 92). At the end of every
`php artisan migrate` — also when there is nothing to migrate — Access moves every role and every
exception from the old name to the new one, and takes removed permissions out of every role,
auditing each change. A name in a role that is neither declared nor declared removed is left
alone and reported: it grants nothing, and a module switched off by mistake cannot wipe anyone's
roles.

**Automatic permissions.** Every command handler asserts a permission (handoff §19), including
actions no role grants: signing in, registering, a customer editing their own profile, a staff
member changing their own password. Each permission has an **audience**:

| Audience | Held by | Examples |
|---|---|---|
| `ROLE` | Staff, only through their role | `access.staff.invite`, `platform.store.update` |
| `EVERY_STAFF` | Every active staff member, automatically | `access.own_account.update`, `access.staff_view.open` |
| `EVERY_CUSTOMER` | Every active customer, automatically | `access.account.update`, `access.address.manage` |
| `EVERY_GUEST` | Every visitor not signed in, automatically | `access.account.register`, `access.session.sign_in` |

Only `ROLE` permissions appear in the role editor. An automatic permission lets a person act on
**their own** data only: the handler takes their id from the session, never from the request
**[DECIDED 2026-09-19]**.

### 1.6 Super Admin

Handoff §7.5: bypasses every check, non-deletable, non-editable, sees every store, the only one who
creates admins and sets their store scope.

**[DECIDED 2026-09-18, flow 2026-09-19]:**

- **Created only by a console command on the server:** `php artisan access:super-admin:create
  {email} {first_name} {last_name}` with the full profile as required options — `--job-title`,
  `--date-of-birth`, `--country`, `--phone`, `--locale` (amendment 18) — creates the account and
  emails an invitation that works **24 hours** (amendment 30); unaccepted by then, the system
  cancels the account and frees its email and phone. `access:super-admin:resend-invitation {email}`
  sends a new 24-hour link and `access:super-admin:cancel {email}` cancels the invitation account
  at once. They open the link, set a password and verify their phone by
  SMS code, and are signed in at once (amendment 36: the console named them; staff instead sign
  in afterwards like any sign-in). From then on they sign in at `/admin` like any staff member:
  password, then an SMS code, with a trusted browser for 12 hours (amendment 61). Run with the email of an existing staff member, the command
  **promotes** them: their role is removed (a Super Admin has none); an active person keeps their
  password and phone, and someone who never accepted gets a fresh invitation (amendment 18).
- **Removed only by a console command:** `php artisan access:super-admin:revoke {email}` takes the
  power away and **closes the account** with it (amendment 45(b)): `CANCELLED`, no password, every
  link, code and session gone, and the email and phone free at once for a new account. Someone who
  is to stay is invited again like anyone else. An invited Super Admin who never accepted is
  cancelled the same way, and freed (amendment 30). **The last
  active Super Admin cannot be revoked** — one who has accepted their invitation must remain — so
  the business is never locked out (amendment 18).
- **A lost phone:** `php artisan access:super-admin:reset-phone {email}` removes the phone and
  ends every trusted browser; at the next sign-in, after the password, they enter a new number and
  verify it by SMS code (amendment 14).
- Never from the admin panel: nobody — not even another Super Admin — can create, edit, disable or
  remove a Super Admin there, so a hijacked admin session cannot mint or remove one. A Super Admin
  edits only their own profile, password and phone. More than one may exist.
- A Super Admin holds every permission in every store, including reserved ones. They have no role.
- **Invisible to admins and staff** (amendment 43(a); owner, 2026-10-02, amendment 54): not
  listed, not counted, not named — not even their existence — and asked for by id, the answer is
  the one for an id that never existed. Only Super Admins see each other, in a **Super Admins
  section of their own**, never inside the admins section. Wherever a staff member is named to
  someone else — the audit log's actor, "invited by", a decision's "decided by" in another module —
  a Super Admin reads, to anyone but a Super Admin, as **"System administrator"**, with no name, no
  id and no link. The entry or the record itself stays.

### 1.7 Guest

A visitor with no account (Platform actor type `GUEST`) **[DECIDED 2026-09-18]**: browses and keeps
a cart, no favourites.

- A guest's id is a ULID, created the first time something needs it (the first cart line), not on
  every page view, so bots create nothing.
- It lives in an **encrypted, HTTP-only cookie**, which lasts **a year** (amendment 39): a cart left
  for a while is still theirs when they come back. Access only reads that cookie; whoever first
  needs a guest writes it. **An id is never a secret**
  **[DECIDED 2026-09-18]**: the audit log may keep it forever; proof that a cart belongs to someone
  is the encrypted cookie, which cannot be forged or read without the server's key.
- No guest table: the id exists only in the cookie and in the records that use it (carts).
- When a guest **registers**, their cart moves to the new account; when a guest **signs in**, their
  cart **merges** into the account's cart **[DECIDED 2026-09-19]**. Access publishes
  `GuestBecameCustomer` (§6); Sales does the moving and merging in stage 6.

### 1.8 Sign-in, sessions and security

Handoff §7.7: session authentication (no JWT, handoff §16). All numbers below are **settings**, so
they change without a deploy; customer settings are per store (handoff §7.7), staff settings global.

- **Customers sign in with email and password only** **[DECIDED 2026-09-18]**. Password reset is
  by an email link valid **60 minutes**.
- **Passwords [DECIDED 2026-09-18]:** customers at least **8** characters, staff at least **12**; no
  composition rules; every new password is checked against known leaked passwords (Laravel's
  `uncompromised()` rule: only the first 5 characters of the password's SHA-1 hash leave the
  server). When the leak service cannot be reached, the password is accepted and the outage logged
  (amendment 20).
- **Lockout [DECIDED 2026-09-18]:** 5 wrong passwords for one account → that account is locked for
  **15 minutes**; a separate limit per IP address stops one machine trying many accounts — for
  staff, **10 wrong passwords in 15 minutes** make that address wait 15 minutes (amendment 31). A
  wrong email or password is answered "wrong email or password", without saying which.
- **Staff password reset:** by an email link valid **30 minutes** (amendment 31); it ends every
  session and trusted browser, so the next sign-in asks the SMS code.
- **Signing out** ends the session only: the browser stays trusted (amendment 31). An email link
  (invitation, email change) opened in a browser signed in to the admin panel signs that session
  out first, then continues.
- **Customer sessions:** "remember me" keeps a customer signed in **30 days**; without it, **2 hours**
  idle ends the session. Both are per-store settings; the storefront session's cookie and row are
  given the longest "remember me" any store may set (a year, amendment 39), so the framework never
  ends a session before Access does.
- **The lockout counts on its own keys per side** (amendment 39): a shop's busy address never makes
  the admin panel wait, or the other way round.
- **Staff sessions:** **30 minutes** idle ends the session; **12 hours** at most after sign-in.
- **Staff two-factor [DECIDED 2026-09-18]: an SMS code**, asked after the password. The browser can
  be marked **trusted for 12 hours** (a setting; owner, 2026-10-05, amendment 61 — it was 30 days), after which no code is asked on it until the trust expires.
  Trust is a random token in a cookie, stored only as a hash, tied to one staff member; disabling
  the staff member or changing their password or phone ends every trust.
- **Or an authenticator app** (owner, 2026-10-31, amendment 91): a Super Admin setting ticks SMS,
  Authenticator or both (Authenticator only at go-live); the first sign-in is still by SMS, and the app
  is set up right after it when it is the person's method. Ten recovery codes; resets by a Super Admin
  or, for a lone Super Admin, the console.
- **The admin area uses its own session cookie**, separate from the storefront's, so its idle
  limit, 2FA and sign-out never touch a customer session in the same browser — and a staff member
  can also be a customer. It keeps its rows in its own table as well (`access.admin_sessions`,
  amendment 40), so neither side's housekeeping can end the other's sessions. **The staff view**
  (§1.11) crosses to the shop with a pass of its own, never by widening the admin cookie.
- **Registrations and reset requests are limited per address**: 10 an hour, a per-store setting
  (amendment 40).
- Signing in regenerates the session id; changing or resetting a password ends every other session
  of that account.
- A `BLOCKED` customer or a `DISABLED` staff member cannot sign in, and their open sessions end at
  once. A blocked customer is told so, after the right password: "Your account is blocked — please
  contact us" **[DECIDED 2026-09-19]**.

### 1.9 Addresses

Handoff §7.8: each store owns its address shape, so a change to one country's format cannot affect
another. **[DECIDED 2026-09-19]:**

- **The customer first picks the country**, from our stores' countries only (KSA, UAE, Egypt). The
  address belongs to that country's store, and **that store's scheme** appears.
- **An off store** (platform.md §1.6, owner 2026-10-01, amendment 53): its country is not offered,
  and the addresses saved in it are **hidden, not deleted** — the address book, checkout and every
  other module's read (`AccessApi::address()`, `addresses()`) leave them out while the store is off,
  and they return as they were when it is turned back on. **[2026-10-03, owner] Staff** still see
  them on the customer's page (G2), **marked Off**; the customer cannot use them until the store is
  on again (amendment 58(d)).
- **One scheme for all three today**, but each store keeps its own copy, so one country's scheme
  can change later — as data, with no deploy — without touching the others.
- The scheme's fields: `country_code` (from the chosen store), `administrative_area` (region,
  governorate or emirate), `city`, `district`, `street`, `building`, `unit`, `floor`,
  `postal_code`, `additional_number`, `po_box`, `short_address`, `landmark`,
  `additional_information`, and a map pin (`latitude`, `longitude`).
- **Required:** country, administrative area, city, district, street, building. The rest are
  optional; the map pin is both coordinates or neither, within valid ranges. For now only lengths
  are checked; country-specific rules come later, per country.
- An address's field values keep their digits in Latin, however they were typed (amendment 63).
- Every address also has a `label` ("Home"), the `recipient_name` and `is_default` — **no phone**:
  a customer has one phone, the account's SMS-verified one, and delivery always uses it (amendment
  89). An address may be saved before the phone is verified. A customer keeps **as many addresses
  as they need in every store**, with **one default** per store — at most **10** (amendment 41), a per-store
  setting. The first address saved in a store becomes its default; deleting the default moves the
  flag to the newest remaining address.
- **Not asked at registration**, but **required before an order, in the store being ordered from**
  **[DECIDED 2026-09-19]**: an order is shipped within that store's country, so checkout asks for
  an address there when there is none (Sales, stage 6, through `AccessApi::addresses()`). A customer
  whose home store is KSA and who has only a KSA address adds a UAE address before their first UAE
  order; it stays on their account for next time. The home store never limits where they shop or
  keep addresses.
- **Store address formats** are data: the fields (key, labels in both languages, required,
  validation, order) and a display template for orders and shipping labels. A store with no format
  (a new country, before its scheme is entered) refuses addresses with a clear error. Every store
  starts with the scheme above — written when the schema is migrated, and when a store is opened
  later (amendment 41) — so nothing waits for the staff screen. A value whose key the format does
  not define is refused. The template is plain text with `{field}` placeholders: an empty one
  disappears, and a line left empty is dropped.
- **A format that changes later leaves saved addresses alone**, but an address that no longer
  satisfies its store's format — a field asked for, shortened or dropped — cannot be used for an
  order until the customer completes it (`AddressDto.isComplete`, amendments 41 and 42).
- **Every value is text on one line** (amendment 42): what a customer types reaches a shipping
  label, so control characters are refused; a form holds at most 60 fields and one address 4,000
  characters in all.
- Every address field is personal data: audited only as "changed". The owner's rule: `city` and
  `postal_code` are not refused by name in the audit log, so Access marks them personal itself.

### 1.10 Account deletion

Handoff §7.9: anonymize, never hard-delete. **[DECIDED 2026-09-19]:**

- The customer asks from their account page, confirming with their **password**. Staff can do it on
  the customer's request, under an **admin-only** action that records a reason (amendment 43); the
  same action cancels a deletion for a customer who cannot sign in.
- The account is **locked at once** (it cannot order), **every session of theirs ends at once**
  (amendment 45: they are signed out of every device the moment they confirm), and it is
  **anonymized 14 days later**. The customer is told once, when it is scheduled: the date, and that
  signing in cancels it (amendment 43).
- **Signing in during those 14 days cancels the deletion** (after a password reset if needed), so a
  hijacked or regretted request can be undone.
- Anonymizing (a scheduled job, queued like all scheduled work, daily at 03:00 in Riyadh): name →
  "Deleted customer", email → `deleted-{id}@deleted.invalid`, phone → null, addresses purged, and
  every live code or link of theirs deleted. The account can never sign in again, and nothing may
  send it a reset link or set a password on it. The row keeps its id, account type, home store and dates, so
  counts stay honest and other modules' keys still resolve. The email becomes free: the same person
  may register again as a new account.
- Orders keep their snapshot; reviews and questions survive as "Deleted customer" (handoff §7.9) —
  Access publishes `CustomerAnonymized` and those modules keep their own copies.

### 1.11 The staff view (amendment 60)

The owner's fix list of 2026-10-04, point 13 — D13 (b), D14: a staff member moves from the admin
panel to the shop **as themselves**, sees it as a visitor does plus the stores that are switched off,
and cannot order; and moves back.

- **View Store**, in the admin panel's header, opens a store's shop home page, **in the same tab**
  **[ACCEPTED as built, owner 2026-11-10; was PROVISIONAL]**, in the panel's language — every store offers both (platform.md §1.6). **Which
  store** (owner, 2026-10-06, amendment 64): with one store the button opens it; with two or more a
  short menu lists the stores the person may view — their own stores that are on; a Super Admin every
  store, an off one marked Off. No store, no button. Every
  active staff member may — admins, Super Admins and staff (the owner's words): an automatic
  permission, `access.staff_view.open`.
- **A pass, not a session** **[ACCEPTED as built, owner 2026-11-10; was PROVISIONAL]**: opening it creates a row in `access.staff_views` and
  a random token in its own cookie, `tw_staff_view` — path `/`, HTTP-only, SameSite Lax, encrypted as
  every cookie is, **stored only as a hash** (as a trusted browser's). No secret is written in an
  address, a link or a log, and **the admin cookie stays on `/admin`**. The shop reads the pass on
  every page beside its own session and **never touches that session**: a staff member who is also
  a customer (§1.8) stays signed in to the shop underneath, and is shown again once the pass ends.
- **What the shop shows while the pass holds** (D14):
  - **the shop as a visitor sees it**: the request stays a **guest** for everything the shop reads,
    and **no customer is identified** — so nothing customer-only opens (it sends them to the store's
    home page, as for a visitor) and **nothing can be ordered**;
  - **plus, for a Super Admin, the off stores** (platform.md §1.6) — **only a Super Admin** (the
    owner, 2026-10-06: "staff cant view an off store, only super admin can"); for any other staff
    member an off store stays a 404, even one in their stores. Its pages
    open **to look only** — a request that reads; a form sent there is a 404, so nothing is written
    into a closed store (the review of P6), and the email confirmation link, opened like a page but writing, is not found there either (owner, 2026-10-06) — and the shop's store switch lists them marked Off. A
    visitor still gets the 404. In a store that is on, a staff view may do what a visitor may;
    signing in or registering there ends the view;
  - the frame says so (frontend.md §2.3): a line under the header with **Back to Admin Panel**, and
    the person menu holds their name, **Admin Panel** and **Leave Staff View**, with no Sign in.
- **A pass ends with the admin session it came from** **[ACCEPTED as built, owner 2026-11-10; was PROVISIONAL]**: it keeps a hash of that
  session's id, and every shop page checks the session's row is still there — so it ends once that
  session is signed out, ended from another device (the account's sessions list), replaced by
  signing in again, found idle, expired or out of date on a panel request, or ended by **sign out
  everywhere**. It ends at the next shop page when the staff member is disabled or their session
  version changes (a password change or reset), and **12 hours after that admin sign-in** (the staff
  maximum, §1.8) whatever happens in the shop. It keeps **its own idle clock** on shop pages — the
  staff idle limit, 30 minutes — so a staff member busy in the shop keeps it while the panel sits
  idle, up to that maximum. It ends too when they **Leave Staff View** (a post to the shop's top
  level, `/staff-view/leave`, which an off store's pages cannot take), and when that browser **signs
  in as a customer** (or registers). One pass per admin session: View Store again replaces it.
- **Audited**: `access.staff_user.staff_view_opened`, with the store. Leaving is not, as signing out
  is not.

---

## 2 · Public contract

### 2.1 `Modules\Access\Public\Contracts\AccessApi`

```php
interface AccessApi
{
    public function customer(string $customerId): ?CustomerDto;

    /** The person's part of handoff §7.4: active, email and phone verified, no deletion pending. */
    public function customerMayOrder(string $customerId): bool;

    public function staff(string $staffId): ?StaffDto;

    /** @return list<StaffNotificationPreferenceDto> for Ops, when it sends staff notifications */
    public function staffNotificationPreferences(string $staffId): array;

    public function address(string $addressId): ?AddressDto;

    /** @return list<AddressDto> the customer's addresses in one store, default first — checkout needs one */
    public function addresses(string $customerId, string $storeId): array;
}
```

### 2.2 `PermissionCatalog`

Used once, at boot, by each module above Access (Platform's list reaches Access through Platform's
own contract, §2.5).

```php
interface PermissionCatalog
{
    public function declare(string $module, PermissionDefinitionDto ...$permissions): void;

    /** The roles holding $from get $to instead, at the next migrate (amendment 3). */
    public function renamed(string $module, string $from, string $to): void;

    /** Whoever holds $from gets $to as well, once, at the next migrate (amendment 92). */
    public function copied(string $module, string $from, string $to): void;

    /** Taken out of every role at the next migrate (amendment 3). */
    public function removed(string $module, string ...$names): void;
}
```

A permission outside the module's prefix, declared twice, or malformed is refused at boot. So is a
rename whose old name is still declared or whose new name is not, a name renamed twice, and a
removed name that is still declared.

### 2.3 `SecurityMessages` — sent by Access now, by Ops later **[DECIDED 2026-09-18]**

```php
interface SecurityMessages
{
    public function emailVerification(CustomerDto $customer, string $link): void;
    public function passwordReset(string $email, string $locale, string $link): void;
    public function phoneCode(string $phone, string $locale, string $code): void;
    public function staffInvitation(StaffDto $staff, string $link): void;
    public function staffEmailChange(StaffDto $staff, string $newEmail, string $link): void; // amendment 17
    public function staffSignInCode(string $phone, string $locale, string $code): void;       // amendment 34
    public function staffPhoneChanged(StaffDto $staff): void;                                // amendment 90
    public function staffAppCodeFailed(StaffDto $staff, DateTimeImmutable $at, bool $locked): void; // amendment 91
    public function customerDeletionScheduled(CustomerDto $customer, DateTimeImmutable $on): void;
    public function companyApproved(CustomerDto $customer, ?string $note): void;              // amendment 48
    public function companyRejected(CustomerDto $customer, string $reason): void;             // amendment 48
    public function companySuspended(CustomerDto $customer, string $reason): void;            // amendment 48
}
```

A staff sign-in code has its own message, which warns that the password was just used: "Your admin
panel sign-in code is …. If you did not try to sign in, change your password now." It takes the
number, not the staff member: a Super Admin whose phone was reset gets theirs on a number not yet on
the account (amendment 34). The customer messages (`emailVerification`, `customerDeletionScheduled`) arrive
with customer accounts (step 4).

Access binds a **temporary implementation**: Laravel mail with simple bilingual templates, and SMS
through an `SmsGateway` interface. The email provider is not chosen either (handoff §15.1): until
it is, mail goes to Laravel's `log` mailer. The **SMS provider is not chosen yet** **[DECIDED 2026-09-18]**:
a `log` driver writes codes to the application log for development and tests; the provider's
adapter is added when the owner names it — configuration, not a code change. When **Ops** is built
it binds its own `SecurityMessages` and the temporary one is deleted: one binding changes, nothing
else in Access. **Done in Ops step 3 (amendment 90):** Ops binds `SecurityMessages` and the new
`PhoneCountries`; the temporary sender, `SmsGateway` and `ACCESS_SMS_DRIVER` are gone.

Codes and links travel only through this interface — never inside events or queued job payloads,
which are stored in the database.

A provider's failure on the verification email, a staff invitation, a staff email change or a staff
sign-in notice never undoes the committed change (amendment 93).

### 2.4 DTOs (`Public/Dto`) — plain `final readonly` classes

| DTO | Fields |
|---|---|
| `CustomerDto` | `id`, `accountType`, `status`, `firstName`, `lastName`, `email`, `phone`, `emailVerified`, `phoneVerified` (false too while the phone's country is not listed, amendment 90), `phoneCountryAllowed` (amendment 90), `locale`, `homeStoreId` (amendment 48), `deletionScheduledFor`, `anonymized` (amendment 46) |
| `StaffDto` | `id`, `firstName`, `lastName`, `email`, `phone`, `locale`, `status`, `isSuperAdmin` |
| `AddressDto` | `id`, `customerId`, `storeId`, `label`, `recipientName`, `fields`, `latitude`, `longitude`, `isDefault`, `isComplete` (it still satisfies the store's format, amendment 41; and, where its country has a place list, its region was picked — amendment 76(j)), `formatted` (the store's display template applied, the country's name last — 76(h)), `countryCode`, `regionId`, `cityId`, `districtId` (Platform's places, NULL where typed — 76(e)) |
| `PermissionDefinitionDto` | `name`, `audience` (`ROLE`, `EVERY_STAFF`, `EVERY_CUSTOMER`, `EVERY_GUEST`), `reserved`, `kind` (`PER_STORE`, `GLOBAL` — store-free, amendment 4); its names in Arabic and English are the module's translations at `labelKey()` — `{module}::permissions.{resource}.{action}` (amendment 1, §9.4) |
| `StaffNotificationPreferenceDto` | `topic`, `email`, `panel` |

| `CustomerAccountPageDto` (amendment 50) | `module`, `key`, `routeName`, `onlyFor` (an `AccountType`, or null for every account), `position`; named at `labelKey()` — `{module}::account_pages.{key}` |
| `ShopperLineDto` (amendment 50) | `text` (already in the page's language), `routeName`, `tone` (`ShopperLineTone`: `info`, `warn`, `bad`) |

Enums: `AccountType`, `CustomerStatus`, `StaffStatus`, `AccessLevel`, `PermissionAudience`,
`PermissionKind`, `StaffNotificationTopic`, `ShopperLineTone` (amendment 50) — stored as strings.

**[DECIDED 2026-09-30] What other modules add to the shop's frame** (amendment 50). The shop's
frame is Access's — who is signed in, and the account pages — and two registries let other modules
add to it without Access knowing them, as modules add admin menu entries to Platform's:

- **`CustomerAccountPages`** — a module registers a page of its own for the account's side list:
  its route, and the one account type it is for, or none for every account. Every shop page shares,
  for the customer signed in, the account's own tabs and the pages registered for their account
  type (`accountMenu`); the side list shows those pages above the tabs, as links. Offering a page
  is not allowing it: the page's own handler checks the account.
- **`ShopperLines`** — a module registers a class implementing `ShopperLine`, which is asked, for
  the customer signed in, their account type and whether their email is confirmed, for one line
  under the shop's header or none (`shopperLines`). Asked on every shop page a customer opens, and
  never for a visitor. The line's words are the module's.

The shopper, the side list and the lines read the customer once between them.

### 2.5 What Access implements for others, and what it needs

- **Implements `Shared\Application\ActorContext`** — the signed-in customer or staff member, the
  guest, or the system — and **`Shared\Application\Authorizer`** with `PermissionScope` and
  `storesWith()`. Both bound with `scoped()`, replacing Platform's interim bindings; Platform's
  wrapper keeps making queued jobs act as the system for their requester.
- **Needs from Platform:** `PlatformApi` (stores, settings, `recordAudit`, media), `StoreContext`,
  `SettingsRegistry` (its settings, §1.8), `MediaUsages` (staff avatars), `ReservedPaths` (Platform
  already reserves `admin` and `api`); since amendment 99, **`ShopPolicies`** (platform.md §2.8,
  Content answers it) for the store's Terms and Conditions and Privacy Policy at sign-up, and
  `ShopPolicyLinkData` for the form's links. Access never reads Content (owner, 2026-11-20).
- **Platform additions in this stage:** Platform publishes its permission list in its public
  contract (`PlatformPermissions`: names, reserved flags and kinds, with the names in Arabic and
  English in `platform::permissions` — amendments 1 and 4), and its interim `SystemActorContext`
  and `SystemOnlyAuthorizer` are removed. Platform's `VersionedCache` moves to the Shared kernel,
  so Access caches permissions by the same never-stale rule (amendment 6).

---

## 3 · Use cases

Permissions follow `{module}.{resource}.{action}`. **Audience** (§1.5): `role` through a staff
role; `every staff`, `every customer` and `every guest` automatically, for their own data only;
`system` for console commands and jobs. **Reserved** means Super Admin only.

### 3.1 Customers and guests

| Use case | Audience | Permission | Scope |
|---|---|---|---|
| `RegisterCustomer` — email, password, names, account type, locale | every guest | `access.account.register` | Global |
| `SendEmailVerification` (`access.account.verify`, every customer) / `VerifyEmail` (`access.account.verify_email`, **every guest**: the link sent to the address is the proof, amendment 38) | | | Global |
| `RequestPhoneCode` — first phone or a change | every customer | `access.account.verify` | Global |
| `VerifyPhone` — completes adding or changing | every customer | `access.account.verify` | Global |
| `SignIn` — cancels a pending deletion | every guest | `access.session.sign_in` | Global |
| `SignOut` | every customer | `access.session.sign_out` (amendment 2, §9.4) | Global |
| `RequestPasswordReset` / `ResetPassword` | every guest | `access.session.reset_password` | Global |
| `ChangePassword` | every customer | `access.account.update` | Global |
| `UpdateProfile` — names, language | every customer | `access.account.update` | Global |
| `SaveAddress` / `DeleteAddress` / `SetDefaultAddress` | every customer | `access.address.manage` | That store |
| `RequestAccountDeletion` — confirmed with the password; signs them out everywhere (amendment 45) | every customer | `access.account.delete` | Global |

### 3.2 Staff

| Use case | Audience | Permission | Scope |
|---|---|---|---|
| `SignInStaff` → `VerifyStaffSignInCode` (+ trust this browser); `ResendStaffSignInCode`; `SendStaffSignInCodeToNewPhone` — a Super Admin whose phone was reset (amendment 14) | every guest | `access.session.sign_in` | Global |
| `RequestStaffPasswordReset` / `ResetStaffPassword` | every guest | `access.session.reset_password` | Global |
| `AcceptStaffInvitation` — set password, verify phone | every guest (with the link) | `access.staff.accept_invitation` | Global |
| `InviteStaff` — profile, role, store scope; if only the email fails the member stays saved, and the admin is told (amendment 93) | role | `access.staff.invite` | The stores in the scope; no escalation; an admin invites staff only (amendment 9) |
| `ResendStaffInvitation` / `CancelStaffInvitation` — the link dies, still invited | role | `access.staff.invite` | Every store of the staff member; resending also needs every action of their role (amendment 26) |
| `CancelStaffAccount` — someone invited: `CANCELLED`, email and phone freed (amendment 29) | role | `access.staff.invite` | Every store of the staff member, and only the admin who invited them or a Super Admin |
| `UpdateStaffProfile` — including their phone | role | `access.staff.update` | Every store of the staff member; a new phone also needs every action of their role (amendment 26) |
| `ChangeStaffRole` — pick a saved role, or edit it into a personal role; set the scope | role | `access.staff.assign_role` | Every old and new store; no escalation; admins change staff only, never themselves (amendment 9) |
| `DisableStaff` / `EnableStaff` — someone with no role is enabled only together with one (amendment 27) | role | `access.staff.disable` (+ `access.staff.assign_role` for the role) | Every store of the staff member; anywhere, when they have no role |
| `ListStaff` / `ViewStaff` | role | `access.staff.view` | Staff whose stores all lie within the viewer's |
| `CreateRole` / `CloneRole` (saved roles) | role | `access.role.manage` (store-free) | Only permissions the author holds; admin roles by a Super Admin only |
| `UpdateRole` / `DeleteRole` (saved roles; deleting needs a replacement for its holders) | role | `access.role.manage` (store-free) | Every store of every holder; admin roles by a Super Admin only |
| `ListRoles` / `ViewRole` — saved roles; one role with its permissions and holders (amendment 8) | role | `access.role.manage` or `access.staff.assign_role` | An admin sees admin roles read-only; of the holders, only those they manage, plus the total count |
| `RoleEditorPermissions` — what the author may put in a role, with names, kinds and their own stores (amendment 8) | role | `access.role.manage` or `access.staff.assign_role` | The author's own permissions |
| `MyPermissions` — what I may do, and where; the admin menu is built from it (amendment 8) | every staff | none: it shows only the reader's own permissions | Own data |
| `UpdateOwnStaffProfile` / `ChangeOwnStaffPassword` / the own phone change (`RequestOwnPhoneChange` + `VerifyOwnPhoneChange`, the current password first) / `UpdateOwnNotificationPreferences` | every staff | `access.own_account.update` | Global |
| `SignOutStaff` — also ends the staff views opened from that session (§1.11) | every staff | `access.own_account.update` | Global |
| `OpenStaffView` — the pass to the shop (§1.11) | every staff | `access.staff_view.open` | Global; the store chosen in View Store's menu (amendment 64) — one of theirs, and on unless they are a Super Admin |
| `LeaveStaffView` — ends this browser's pass (§1.11), at `/staff-view/leave` | every guest (the shop's request during a staff view, or any request there: it identifies nobody) | `access.staff_view.leave` | Global; only the pass this browser holds |
| `CreateSuperAdmin` / `RevokeSuperAdmin` — never the last active one; create promotes an existing staff member / `ResetSuperAdminPhone` (amendments 14, 18) / `ResendSuperAdminInvitation` / `CancelSuperAdminInvitation` (amendment 30) | system (console) | `access.super_admin.manage` (reserved) | Global |
| `CancelExpiredSuperAdminInvitations` — a scheduled job (amendment 30) | system | `access.super_admin.manage` (reserved) | Global |
| `ChangeStaffEmail` → `ConfirmStaffEmailChange` (the link sent to the new address, 72 hours; amendment 17). Someone invited gets a new invitation instead (amendment 25) | role (`access.staff.update`) / every guest with the link (`access.staff.accept_invitation`) | as named | Every store of the staff member and every action of their role (amendment 26) / Global — the requester must still be allowed when the link is used |

### 3.3 Customers, seen by staff

| Use case | Audience | Permission | Scope |
|---|---|---|---|
| `ListCustomers` / `ViewCustomer` — the account, contacts and addresses (amendment 43) | role | `access.customer.view` | The customer's home store |
| `ListStaff` / `ViewStaff` — an admin as a name and a role only, with no contact details, stores, joining date or status (amendments 43, 44(e), 46(d)); a Super Admin not at all (amendment 43); to a Super Admin, the Super Admins as a section of their own, never among the admins (amendment 54) | role | `access.staff.view` | Every store of the staff member |
| `BlockCustomer` / `UnblockCustomer` — with a reason | role, **admin-only** (amendment 43) | `access.customer.block` | The customer's home store |
| `DeleteCustomerOnRequest` / `CancelCustomerDeletion` — the same 14-day deletion, with a reason | role, **admin-only** (amendment 43) | `access.customer.delete` | The customer's home store |
| `UpdateStoreAddressFormat` | role | `access.address_format.update` | That store |
| A **store's** settings — addresses per store, its verification and OTP numbers (Platform's `UpdateSetting`, under Access's permission) | role | `access.settings.update` | That store |
| The **staff security** settings — password length, lockouts, session limits, code length | role, **admin-only** (amendment 46(a)) | `access.staff_settings.update` | All stores (they are global) |
| `AnonymizeDueAccounts` — daily | system (scheduled job) | `access.account.anonymize` (reserved) | Global |

**Who sees whom [DECIDED 2026-09-19].** A KSA-only admin sees only KSA customers — those whose home
store is KSA — and only KSA staff; an Egypt-only admin only Egypt's; a multi-store admin the
customers and staff of their stores; a Super Admin everyone. A customer who also orders in another
store appears there through the order, with the order's customer details, not in that store's
customer list. A staff member is visible to a viewer who holds `access.staff.view` in all of the
staff member's stores (their reach, amendment 59), and managed by an admin
who holds the management action in all of them (amendment 11).

Every change is audited. Personal fields — names, email, phone, addresses, date of birth, the
staff profile's job title, country and address — are recorded only as "changed".

---

## 4 · State machines

### 4.1 Customer

```
                register
                    │
                    ▼
    ┌──────────────────────────┐   block (staff)    ┌─────────┐
    │ ACTIVE                   │ ─────────────────▶ │ BLOCKED │
    │  email: unverified→verified ◀──────────────── │         │
    │  phone: none→verified     │   unblock (staff)  └─────────┘
    └──────────────────────────┘
          │ request deletion (password)        ▲ sign in within 14 days
          ▼                                     │ (cancels)
    ┌──────────────────────┐ ───────────────────┘
    │ DELETION PENDING     │
    │ (cannot order)       │
    └──────────────────────┘
          │ 14 days pass (daily job)
          ▼
    ┌──────────────────────┐
    │ ANONYMIZED (final)   │  cannot sign in; its email is free again
    └──────────────────────┘
```

`status` (`ACTIVE`/`BLOCKED`) and the deletion are separate columns: a blocked customer's deletion
still runs. Verifications only move forward (a verified email never becomes unverified); changing
the phone keeps the old verified number until the new one verifies.

### 4.2 Phone code

`requested → (right code) verified` · `(5 wrong tries or 5 minutes) → dead` · a new request
replaces the previous code.

### 4.3 Staff member

```
invite ──▶ INVITED (not registered yet)
             │ ├─ resend → a new link
             │ ├─ cancel invitation → the link dies, still INVITED
             │ └─ accepts (password + phone code) ──▶ ACTIVE
             │                                          │  ▲
             │                                  disable │  │ enable
             │                                          ▼  │
             │                                        DISABLED
             ▼
      cancel the account (the inviter or a Super Admin; a Super Admin invitation
             │           24 hours unaccepted, by the system)
             ▼
         CANCELLED — final; email and phone free again
```

An invitation can be resent while `INVITED`; each resend replaces the link. `DISABLED` ends every
session and trusted browser at once. Only someone who accepted can be disabled and enabled
(amendment 29).

### 4.4 Staff sign-in

`password ok → (trusted browser? → signed in) : SMS code → (right code → signed in, optionally trust
this browser for 12 hours — amendment 61)`. Wrong codes follow the same limits as customer codes. A Super Admin whose
phone was reset gives a new number after the password, and the code sent there verifies it
(amendment 14). The code step must be finished within 15 minutes of the password (amendment 34);
after that, the password is asked again. **Amendment 91:** for whom the authenticator app is the method
and is set up, the second step is a code from it (or a recovery code) instead of the SMS code; for whom
it is the method and none is set up, the SMS sign-in is followed by the app's setup before the panel.

---

## 5 · Tables

All in the `access` PostgreSQL schema (added to `search_path`). ULIDs are `char(26)`; timestamps
`timestamptz`; enums strings. Every CHECK has a code rule that refuses the value first (Platform
§5.8).

### 5.1 `access.customers`

| Column | Type | Rules |
|---|---|---|
| `id` | `char(26)` PK | |
| `email` | `varchar(254)` NOT NULL | Unique on `lower(email)` |
| `password` | `varchar(255)` NOT NULL | A hash |
| `first_name`, `last_name` | `varchar(100)` NOT NULL | |
| `account_type` | `varchar(16)` NOT NULL | `INDIVIDUAL`, `COMPANY`; immutable (trigger) |
| `status` | `varchar(16)` NOT NULL | `ACTIVE`, `BLOCKED` |
| `email_verified_at`, `phone_verified_at` | `timestamptz` NULL | |
| `phone` | `varchar(16)` NULL | E.164; unique where not null; `phone_verified_at` set exactly when `phone` is |
| `locale` | `char(2)` NOT NULL | `ar`, `en` |
| `home_store_id` | `char(26)` NOT NULL | FK → `platform.stores(id)`; immutable |
| `last_store_id` | `char(26)` NOT NULL | FK → `platform.stores(id)` |
| `terms_version` | `varchar(32)` NULL | The retired typed setting's value, accounts made before 2026-11-20 only (F18) |
| `terms_policy_id`, `terms_policy_version` | `char(26)`, `integer` NULL | The store's Terms and Conditions and the version accepted (S3.4, F18; amendment 99); both or neither, a version of 1 or more (`Customer::register`; no CHECK repeats it). Empty for accounts made before 2026-11-20 and for one made while its store had none published |
| `privacy_policy_id`, `privacy_policy_version` | `char(26)`, `integer` NULL | The store's Privacy Policy and the version accepted by the same tick (owner, 2026-11-20; amendment 99); the same rules |
| `terms_accepted_at` | `timestamptz` NOT NULL | |
| `deletion_scheduled_for`, `anonymized_at` | `timestamptz` NULL | |
| `session_version` | `integer` NOT NULL | Starts 0; every password change or reset raises it, which ends every session holding the old number (step 4b) |
| `created_at`, `updated_at` | `timestamptz` | |

### 5.2 Phone and email flows

| Table | Columns |
|---|---|
| `access.phone_codes` | `customer_id` PK/FK, `purpose` (`ADD`, `CHANGE`), `phone`, `code_hash`, `attempts`, `expires_at`, `sent_at` — one live code per customer |
| `access.customer_password_resets` | `customer_id` PK/FK, `token_hash`, `expires_at` |

The verification link is a signed URL, so it needs no table. `pending_phone_changes` from handoff
§7.3 is `phone_codes` with purpose `CHANGE`: the new number and its code are one row.

### 5.3 Staff

| Table | Columns |
|---|---|
| `access.staff_users` | `id`, `email` (unique on lower among accounts not `CANCELLED`), `password` NULL until accepted, `first_name`, `last_name`, `job_title`, `date_of_birth`, `phone` (unique among accounts not `CANCELLED`), `phone_verified_at`, `country`, `address`, `avatar_media_id` FK → `platform.media` RESTRICT, `locale`, `status` (`INVITED`, `ACTIVE`, `DISABLED`, `CANCELLED`), `is_super_admin`, `was_super_admin` (never cleared; CHECK `staff_users_super_admin_marked`, amendment 57), `invited_by` FK → `staff_users` (null: the console), `session_version` (raised when the password changes, ending other sessions), timestamps |
| `access.staff_invitations` | `staff_user_id` PK/FK, `token_hash` unique, `pending_password` (the chosen password, hashed, waiting for the phone code), `expires_at`, `invited_by`, `created_at` |
| `access.staff_email_changes` | `staff_user_id` PK/FK, `new_email`, `token_hash` unique, `expires_at`, `requested_by`, `created_at` (amendment 17) |
| `access.staff_password_resets` | `staff_user_id` PK/FK, `token_hash` unique, `expires_at`, `created_at` — one live link per staff member |
| `access.staff_phone_codes` | `staff_user_id` PK/FK, `purpose` (`ACCEPT`/`CHANGE`), `phone`, `code_hash`, `attempts`, `expires_at`, `sent_at` — verifying a phone when accepting or changing it |
| `access.staff_sign_in_codes` | `staff_user_id` PK/FK, `phone` (where it went), `code_hash`, `attempts`, `expires_at`, `sent_at` |
| `access.staff_trusted_browsers` | `id`, `staff_user_id` FK, `token_hash` unique, `expires_at`, `created_at`, `last_used_at` |
| `access.staff_notification_preferences` | (`staff_user_id`, `topic`) PK, `email` bool, `panel` bool |
| `access.staff_authenticators` | `staff_user_id` PK/FK, `secret` (encrypted) and `confirmed_at` (both or neither), `last_used_step`, `in_use`, `attempts`, `pending_secret` (encrypted) and `pending_at` (both or neither), `pending_attempts`, timestamps — one authenticator app per staff member (amendment 91) |
| `access.staff_recovery_codes` | (`staff_user_id`, `code_hash`) PK, `used_at`, `created_at` — keyed hashes only (amendment 91) |
| `access.staff_views` | `id`, `staff_user_id` FK CASCADE, `token_hash` unique, `admin_session_hash` (the admin session it came from; one pass each, unique with the staff member), `store_id` FK → `platform.stores` (where it opened), `session_version`, `signed_in_at` (that admin sign-in), `seen_at`, `created_at` — the staff view's passes (§1.11, amendment 60); CHECKs on the hashes' shape and on `seen_at` ≥ `signed_in_at` |

### 5.4 Roles

| Table | Columns |
|---|---|
| `access.roles` | `id`, `name` jsonb (ar, en), `kind` (`SAVED`, `PERSONAL`), `level` (`ADMIN`, `STAFF`, amendment 9), `personal_to` FK → staff NULL (set exactly when `PERSONAL`; at most one personal role per staff member), timestamps — saved role names unique in each language, ignoring case (amendment 7) |
| `access.role_permissions` | (`role_id`, `permission`) PK — `permission` must be a declared, non-reserved permission of audience `ROLE` (code rule) |
| `access.role_assignments` | `staff_user_id` PK/FK (one role each), `role_id` FK RESTRICT, `access_level` (`ALL_STORES`, `SELECTED_STORES`) — the stores for every action — `assigned_by`, `assigned_at` |
| `access.role_assignment_stores` | (`staff_user_id`, `store_id`) PK, FK → `platform.stores` — rows exist exactly when `SELECTED_STORES` (code rule: `RoleAssignment` refuses any other shape; the database holds the keys only) |
| `access.role_assignment_exceptions` | (`staff_user_id`, `permission`) PK, `access_level` — one action with its own stores for that person; the permission must be in their role, and its stores inside the assignment's (code rule, amendment 59) |
| `access.role_assignment_exception_stores` | (`staff_user_id`, `permission`, `store_id`) PK, FK → `platform.stores` — rows exist exactly when the exception is `SELECTED_STORES` (code rule, as above) |
| `access.permission_copies` | (`from_permission`, `to_permission`) PK, `copied_at` — the one-time copies already run (amendment 92) |

An action's stores for a staff member: its exception if there is one — always inside the
assignment's stores (amendment 59) — otherwise the assignment's stores. Removing an action from a
role removes its exceptions. The handoff's `store_ids[]` is a link table instead of an array, so
each store id has a real foreign key. A staff member's permissions are cached (versioned, written
inside the change's transaction — Platform's rule); a warm authorization check reads the cache
table only. A cached copy lives at most 1 hour; after a hand edit of the database,
`php artisan cache:clear` empties it, and the rest of the cache with it, rate limits included
(amendment 59, replacing amendment 10's buttons).

### 5.5 Addresses

| Table | Columns |
|---|---|
| `access.addresses` | `id`, `customer_id` FK, `store_id` FK (its country), `label`, `recipient_name`, `fields` jsonb (the scheme's values), `latitude`, `longitude` `numeric(9,6)` NULL (both or neither), `is_default`, timestamps — one default per (`customer_id`, `store_id`) (partial unique index) |
| `access.store_address_formats` | `store_id` PK/FK, `fields` jsonb (definitions), `display_template`, `updated_at` |

### 5.6 Shared tables

Storefront sessions stay in `public.sessions` (its `user_id` is a ULID, Platform §5.6); the admin
panel keeps its own rows in `access.admin_sessions`, of the same shape (amendment 40). The two areas
also use different session cookies (§1.8). Rate limits and lockouts use Laravel's rate limiter on
the database cache.

---

## 6 · Events

### 6.1 Published (`Public/Events`, ids only, after commit)

| Event | Fields | Expected consumers |
|---|---|---|
| `CustomerRegistered` | `eventId`, `customerId`, `accountType`, `storeId`, `occurredAt` | B2B (a company starts its application), Ops |
| `GuestBecameCustomer` | `eventId`, `guestId`, `customerId`, `how` (`REGISTERED`, `SIGNED_IN`), `occurredAt` | Sales (move or merge the cart) |
| `CustomerEmailVerified`, `CustomerPhoneVerified` | `eventId`, `customerId`, `occurredAt` | Ops |
| `CustomerBlocked`, `CustomerUnblocked` | `eventId`, `customerId`, `occurredAt` | Ops |
| `CustomerDeletionScheduled`, `CustomerDeletionCancelled` | `eventId`, `customerId`, `occurredAt` | Ops |
| `CustomerAnonymized` | `eventId`, `customerId`, `occurredAt` | Sales, Feedback, B2B, Loyalty, Promotions |
| `StaffActivated`, `StaffDisabled` | `eventId`, `staffId`, `occurredAt` | Ops |

### 6.2 Consumed

None.

### 6.3 Messages

The security messages of §2.3, sent by Access until Ops exists. No other notifications.

---

## 7 · Errors

`AccessError extends DomainError`, following Platform §7. Each has a stable `type`
(`access.{name}`) and translations in both languages.

```
AccessError
├── EmailAlreadyRegistered        CONFLICT     "You already have an account — please sign in"
├── TermsChanged                  CONFLICT     the Terms or Privacy Policy the sign-up form showed are no longer the store's; no account made (amendment 99)
├── StaffEmailInUse               CONFLICT     another account already has this email — staff or customer, and it never says which (amendment 46(f)) (amendment 21)
├── PhoneAlreadyInUse             CONFLICT
├── InvalidStaffStatus            CONFLICT     a change the account's status does not allow (amendment 21)
├── InvalidCustomerStatus         CONFLICT     blocking one that is blocked, or anything on a deleted account (amendment 43)
├── InvalidCredentials            FORBIDDEN    never says which part was wrong
├── AccountLocked                 FORBIDDEN    too many wrong passwords; says when to retry
├── SignInRefused                 FORBIDDEN    a staff account disabled or cancelled (an anonymized customer is answered InvalidCredentials)
├── CustomerBlocked               FORBIDDEN    a blocked customer, told only after the right password
├── TooManyRequests               FORBIDDEN    too many registrations or reset requests from one address (amendment 40)
├── InvalidOrExpiredLink          INVALID
├── InvalidCode                   INVALID      wrong or expired SMS code
├── CodeRequestTooSoon            CONFLICT     resend limits; per number, per account, per store (amendment 85)
├── PasswordTooWeak               INVALID      too short, or found in a leak
├── InvitationNotSent             UNAVAILABLE  the account is saved; only the invitation email failed (amendment 93)
├── EmailChangeLinkNotSent        UNAVAILABLE  the change is saved; only the link's email failed (amendment 93)
├── VerificationEmailNotSent      UNAVAILABLE  a customer's resend failed, and is not counted (amendment 93)
├── CustomerNotFound / StaffNotFound / RoleNotFound / AddressNotFound   NOT_FOUND
├── PermissionEscalation          FORBIDDEN    granting more than you hold
├── UnknownPermission             INVALID
├── ReservedPermission            INVALID
├── AdminOnlyPermission           INVALID      a management action in a staff role (amendment 9)
├── ActionStoresBeyondReach       INVALID      an action's own stores outside Where It Reaches (amendment 59)
├── RoleNameTaken                 CONFLICT     another saved role has that name (amendment 7)
├── RoleInUse                     CONFLICT     deleting a saved role someone holds, with no replacement
├── LastSuperAdmin                CONFLICT     revoking the only Super Admin
├── StaffNotEditable              CONFLICT     a Super Admin from the panel; an admin, except by a Super Admin; yourself
├── SuperAdminOnly                FORBIDDEN    an admin role created, changed or given by anyone but a Super Admin (amendment 9)
├── AddressFormatMissing          CONFLICT     the store has no address format yet
├── AddressFormatNeedsPlaces     INVALID      a store's format without the region, city or district field (amendment 87)
├── InvalidAddress                INVALID      a field fails the store's format, or is not in it (amendment 41)
├── TooManyAddresses              CONFLICT     more than the store allows for one customer (amendment 41)
├── WrongAppCode                  INVALID      a wrong or used app or recovery code (amendment 91)
├── AppCodeTriesUsedUp            FORBIDDEN    too many wrong app codes: the sign-in ends (amendment 91)
├── AppSignInsTooSoon             CONFLICT     the app step opened too often in an hour (amendment 91)
├── AuthenticatorSetupExpired     INVALID      a setup past its 15 minutes or its tries (amendment 91)
├── SignInMethodRequired          INVALID      unticking the last staff sign-in method (amendment 91)
├── NoAuthenticator               CONFLICT     no app set up to remove, reset or renew codes for (amendment 91)
├── AppSignInLocked               FORBIDDEN    three sign-ins out of app codes in 24 hours: locked until a password reset (amendment 91)
└── InvalidAccessAttribute        INVALID      malformed email, name, phone, locale…
```

---

## 8 · Test scenarios

### Unit
- Customer: email and account type never change; phone is never removed; verifications move
  forward only; the person's part of the ordering rule for every combination.
- Password rules: 8 / 12 characters; a leaked password refused (the leak check faked in unit
  tests).
- Phone numbers: E.164 normalisation; any country accepted.
- Roles: no escalation (permissions and stores, exceptions included); reserved permissions
  refused; a personal role belongs to one staff member; editing a saved role vs editing a staff
  member's role; an action's stores are its exception's, otherwise the assignment's; an action
  added to a saved role reaches each holder in their stores; an action's own stores beyond the
  reach refused, one equal to it not kept, none with a one-store reach (amendment 59).
- Levels: management actions refused in a staff role; admin roles and admins only by a Super Admin;
  nobody changes their own role (amendment 9). Store-free actions take no store choice or
  exception (amendment 4).
- The catalog: kinds, renames and removals validated at boot (amendments 3, 4).
- Address validation against a scheme: required fields, the map pin both-or-neither and in range;
  the country's store decides the scheme.
- Every Access error has a unique `type` and a category.

### Integration (PostgreSQL)
- Migrations create the `access` schema, tables, CHECKs, indexes; every enum column matches its
  PHP enum; every CHECK has a code rule that refuses first.
- Email unique regardless of case; phone unique; several addresses per store, one default per
  customer per store; a KSA customer's UAE address is kept for their next UAE order.
- Authorizer: Super Admin everywhere; staff only through their role and each action's stores
  (exceptions included); `storesWith()`;
  customers and guests only their audience's permissions; a disabled staff member nothing; the
  warm check reads only the cache table; a store-free permission checked against a store, or a
  per-store one checked with no store, fails; "every store" needs All stores (amendments 4, 5).
- Renamed and removed permissions reach every role and exception at the end of `migrate`, also
  with nothing to migrate; unknown names are left and reported (amendment 3).
- An admin manages only staff whose stores all lie within theirs; a KSA-only admin cannot touch a
  KSA+UAE staff member (amendment 9).
- Platform's handlers authorize through Access (no interim binding left).
- SMS codes: expiry, 5 wrong tries, resend limits; codes and links never stored in plain text and
  never in events or job payloads.
- Deletion: scheduled, cancelled by signing in, anonymized after 14 days by the scheduled job,
  events published; anonymized fields.
- Visibility: a single-store admin sees and manages only that store's customers and staff; a
  multi-store admin theirs; a Super Admin everyone; editing a saved role held in a store the admin
  does not cover is refused; deleting a held role needs a replacement.
- Super Admin commands: create sends an invitation; revoke refuses the last one.
- Audit: every change audited; personal fields only "changed".

### Feature (HTTP)
- Register (the store's Terms and Conditions and their version recorded, home store set) → verify email → add phone → verify → the person
  may order; each step's errors, including the plain "already registered" and "blocked" messages.
- After signing in, the customer lands in their last store, on any device.
- Sign in, lockout after 5 wrong passwords, per-IP limit, remember me, session idle limits,
  session id regenerated, other sessions ended on password change.
- Staff: invitation → accept → phone → sign in with an SMS code → trusted browser for 12 hours (amendment 61);
  password reset still asks the SMS code; a new phone verified before use; disabled staff signed
  out at once; admin session cookie separate from the storefront's.
- Guest id created lazily, in an encrypted cookie; `GuestBecameCustomer` on registration and
  sign-in.
- The `log` SMS driver writes the code; `SecurityMessages` swappable by binding.

### Architecture
- Every Access command handler asserts a permission; the role reads check theirs (`MyPermissions`
  needs none: it shows only the reader's own); no controller checks permissions itself.
- Access imports only `Platform\Public` and `Shared`.
- No `spatie/laravel-permission`.

---

## 9 · Questions

### 9.1 Answered by the owner — 2026-09-18 and 2026-09-19

| # | Question | Decision |
|---|---|---|
| 1 | What the Access stage delivers | **Backend first**; a frontend foundation stage follows (header). |
| 2 | Who sends security messages | **Access, temporarily; Ops later by one binding** (§2.3). |
| 3 | SMS provider | **Not chosen yet**: an interface and a `log` driver; the owner names the provider during the build (§2.3). |
| 4 | Roles and permissions storage | **Our own tables**, not `spatie/laravel-permission` (§1.5). |
| 5 | How customers sign in | **Email and password only** (§1.8). |
| 6 | Registration data | **First and last name** too (§1.1). |
| 7 | Customer phones | **Any country, unique** (§1.1). |
| 8 | Changing email | **Not possible** (§1.1). |
| 9 | Password rules | **8 / 12 characters, leak check** (§1.8). |
| 10 | Lockout and sessions | **5 tries → 15 minutes; customers 30 days / 2 hours idle; staff 30 minutes idle, 12 hours max** (§1.8). |
| 11 | Code and link lifetimes | **SMS code 6 digits, 5 min, 60 s, 5/hour, 5 tries; verification 24 h; reset 60 min; invitation 72 h** (§1.2, §1.3). |
| 12 | Staff 2FA | **SMS code; trusted browser 30 days** (§1.8). **12 hours since 2026-10-05** (amendment 61). |
| 13 | Granting permissions | **Never more than you hold** (§1.5). |
| 14 | Roles per staff member | **One** (§1.5). |
| 15 | Staff who leave | **Disabled, never deleted** (§1.4). |
| 16 | Super Admins | **Console command only; more than one allowed** (§1.6). |
| 17 | Saved roles | **Shared; editing a saved role changes all holders** (§1.5). |
| 18 | Editing a staff member's role from their page | **A personal role for that member only** (§1.5). |
| 19 | Individual or company | **Chosen at registration; the flow differs; B2B owns the company step** (§1.1). |
| 20 | EG / AE address formats | **KSA now; Egypt and UAE later, as data** — superseded by #31 (§1.9). |
| 21 | Guest signs in with a cart | **Merge the carts** (§1.7). |
| 22 | Account deletion | **Self-service with password; 14-day grace; staff can do it on request** (§1.10). |

### 9.2 Answered on the draft — 2026-09-19

| # | Question | Decision |
|---|---|---|
| 23 | The store an account belongs to | **Its registration store, fixed** (home store); the customer shops anywhere and lands in their last store after signing in (§1.1). |
| 24 | Terms at registration | **Accepted and recorded, with the version** (§1.2). |
| 25 | What errors tell a person | **Plainly**: "You already have an account — please sign in"; "Your account is blocked — please contact us" (§1.2, §1.8). |
| 26 | Staff avatars | **Public media** (§1.4). |
| 27 | Editing a saved role held in other stores | **Only a Super Admin, or an admin covering every holder's stores** (§1.5). |
| 28 | Deleting a saved role someone holds | **Refused unless a replacement is picked; holders move to it** (§1.5). |
| 29 | Actions no role grants | **Automatic permissions, own data only** (§1.5). |
| 30 | Super Admin flow | **Created and revoked only by console; invitation, password, phone, SMS code; never the last one** (§1.6). |
| 31 | Addresses | **Country first (our stores' countries); one scheme of 16 fields for all three now, per store; six required; not at registration but before an order** (§1.9). |
| 32 | Who sees which customers and staff | **By home store and store scope; Super Admin everyone** (§3.3). |
| 33 | Stores in a role | **Per staff member: one store choice for every action, and any action may have its own stores** (§1.5). |
| 34 | Ordering from a store the customer does not belong to | **Allowed; an address in that store is required first; several addresses per store** (§1.9). |

### 9.3 Still open

None.

Answered: #35, who manages a staff member with no role — any admin holding the action somewhere, or
a Super Admin; and since amendment 45(b) the case no longer arises for a revoked Super Admin, whose
account is closed outright (owner, 2026-09-19 and 2026-09-20; amendments 27 and 45). #36, whether staff holding `access.staff.view` see admins — they see an
admin's name and role only, and a Super Admin not at all (owner, 2026-09-20; amendment 43).

### 9.4 Amendments during the build — each needs the owner's agreement

| # | Where | Change | Why | Status |
|---|---|---|---|---|
| 1 | §2.4 `PermissionDefinitionDto` | The DTO carries no `labelAr`/`labelEn`; a permission's names are the declaring module's translations at `{module}::permissions.{resource}.{action}`, read only when a screen shows them. A test fails if any permission lacks either language. | Passing both labels at declaration would load every module's permission names on every request. | Agreed (PR #25 merged) |
| 2 | §3.1 `SignOut` | A customer signs out under its own permission, `access.session.sign_out` (every customer), not `access.session.sign_in`. | Each permission has exactly one audience; signing in belongs to guests, signing out to customers. | Agreed (PR #25 merged) |
| 3 | §1.5, §2.2 | Renamed permissions carry over and removed ones are dropped, both declared by their module and applied at the end of every `migrate` (also with nothing to migrate); names neither declared nor removed are left and reported. | The spec did not say what happens to roles when a later version renames or removes a permission. | Owner, 2026-09-19 |
| 4 | §1.5, §2.4 | Each permission is per store or store-free. Store-free: any store is enough; the editor shows its boxes ticked and disabled; no exceptions. Store-free today: `platform.media.upload/update/delete`, `access.role.manage`, and the reserved `platform.store.create`, `platform.currency.create/update/delete` (delete: platform.md §9.7), `platform.media.variants.generate`. Everything else a role can hold is per store. The automatic permissions and Access's reserved ones follow their §3 scope: "Global" ones are store-free (signing in, one's own account, `access.super_admin.manage`, `access.account.anonymize`), and `access.address.manage` ("That store") is per store. A check must match the kind. | Media and roles belong to no store. | Owner, 2026-09-19 |
| 5 | §1.5 | "Every store" (`allStores()`) needs the permission with All stores; every current store ticked is not enough. | A change reaching every store also reaches stores opened later. | Owner, 2026-09-19 |
| 6 | §2.5 (Platform, Shared) | `VersionedCache` moves from Platform's interior to the Shared kernel (17 → 18 classes). | Access, and later Catalog and Pricing, cache by the same never-stale rule; modules cannot reach Platform's interior. | Owner, 2026-09-19 |
| 7 | §1.5, §5.4, §7 | Saved role names unique in each language, ignoring case (`RoleNameTaken`); a personal role starts from the saved role's names or from scratch and is deleted when its holder moves to a saved role; a role has at least one action; a clone is made only from a saved role and is refused if it holds an action the author does not; a deleted role's replacement is a saved role of the same level. | Two roles with one name confuse admins; nobody else uses a personal role; staff never become admins through a delete. | Owner, 2026-09-19 |
| 8 | §3.2 | Read use cases added: `ListRoles`, `ViewRole`, `RoleEditorPermissions`, `MyPermissions`. Admins see admin roles read-only; of a role's holders, only those they manage, plus the count. | The role screens and the admin menu need them; the spec listed none. | Owner, 2026-09-19 |
| 9 | §1.5, §3.2, §5.4, §7 | Three levels: Super Admin → admins → staff. Roles have a level; management actions only in admin roles (`AdminOnlyPermission`); only a Super Admin manages admins and admin roles; nobody changes their own role; an admin manages a staff member only when covering all of their stores, for their role and their whole account; a staff member's stores are the store row plus exception stores; one store = listed under it, two or more = centralized; `access.staff.view` is an ordinary action. New errors `AdminOnlyPermission` and `SuperAdminOnly`. | The owner's model of who manages whom. | Owner, 2026-09-19 |
| 10 | §3.2, §5.4 | Cached permissions live at most **1 hour** (a safety net: every change replaces them at once), and an admin editing a staff member or a role can rebuild their cached permissions by hand (`RefreshStaffPermissions`, `RefreshRolePermissions`). | A second guard behind the automatic one. | Owner, 2026-09-19 |
| 11 | §1.5, §3.2 | An admin's reach over a staff member is the stores of the management action: anything that changes a staff member's access — changing their role, editing, deleting or refreshing a saved role they hold, moving them when a role is deleted — needs `access.staff.assign_role` in **all** of their stores (and `access.role.manage` to edit roles). A role page lists only the holders the admin could reassign. | Two parts of the code read "covers their stores" differently when an admin's own actions have exceptions. | Owner, 2026-09-19 |
| 12 | Header, §3 | HTTP endpoints in this stage cover the flows that need cookies and sessions — accepting an invitation, confirming an email change, signing in with the SMS code and a trusted browser, password reset, signing out — answering with redirects. Staff and role management endpoints come with their screens in the frontend foundation stage. Step 3 is split into 3a (staff accounts) and 3b (signing in): eight build steps. | The screens are built in stage 2b; endpoints with no screen to call them would be built twice. | Owner, 2026-09-19 |
| 13 | §1.4 | A staff phone is unique among staff. An email belongs to a staff account or a customer account, never both; the same person may use one phone for both, verifying it once for each (the cross-check with customers arrives with customer accounts). | A code must reach exactly one staff member; one email, one account. | Owner, 2026-09-19 |
| 14 | §1.6, §3.2 | `access:super-admin:reset-phone {email}` removes a Super Admin's phone and ends every trusted browser; a new number is verified at the next sign-in, after the password. | Nobody can change a Super Admin in the panel, so a lost phone needs a server-side way back. | Owner, 2026-09-19 |
| 15 | §1.4 | The full profile is required at invitation (email, names, job title, date of birth, country, phone, communication language; the address and avatar optional); limits as in §1.4. The invitee verifies the phone by SMS when accepting, and may first correct a mistyped number. | The owner wants every staff account complete from the start. | Owner, 2026-09-19 |
| 16 | §1.4 | `locale` is the communication language (emails, codes), set at invitation and changed in the person's settings; the panel's EN/AR switch changes only the display, at once. | A person reads the panel in either language but gets messages in one. | Owner, 2026-09-19 |
| 17 | §1.4, §2.3, §3.2 | A staff email can change: an admin who manages the person (or a Super Admin for themselves) enters the new address, which takes effect when its link (72 hours) is used; `SecurityMessages::staffEmailChange()`. | Company email addresses change; the history stays on one account. | Owner, 2026-09-19 |
| 18 | §1.6, §3.2 | `access:super-admin:create` takes the full profile as options, promotes an existing staff member (role removed; a never-accepted one gets a fresh invitation); revoking must leave at least one active Super Admin. | Consistent with amendment 15; an invited Super Admin may never accept. | Owner, 2026-09-19 |
| 19 | §1.4 | New staff start with in-panel notifications on and email notifications off for every topic. | Nobody's inbox fills with every order by default. | Owner, 2026-09-19 |
| 20 | §1.8 | When the leaked-password service cannot be reached, the new password is accepted and the outage logged (Laravel's `uncompromised()` default). | Nobody is stuck because an outside service is down; the length rule still applies. | Owner, 2026-09-19 |
| 21 | §7 | New errors: `StaffEmailInUse` (CONFLICT) when another staff account has the email an admin enters, and `InvalidStaffStatus` (CONFLICT) for a change the account's status does not allow — disabling twice, resending to someone active. | The spec named none; `EmailAlreadyRegistered` speaks to a customer signing up. | Owner, 2026-09-19 |
| 22 | §1.8 | The staff security settings take only these ranges: password 8–128 characters; invitation and email-change links 1–720 hours; codes 4–8 digits, valid 1–60 minutes, resent after 0–3,600 seconds, 1–100 an hour, 1–20 wrong tries. | A mistyped setting (a code valid 0 minutes, a 2-character password) would lock everyone out or weaken sign-in. | Owner, 2026-09-19 |
| 23 | §3.2 | `InviteStaff` needs `access.staff.invite` **and** `access.staff.assign_role` in every store the new member gets. | Inviting gives a role, which amendment 11 puts under `assign_role`. | Owner, 2026-09-19 |
| 24 | §1.6 | Promoting a `DISABLED` staff member to Super Admin enables them, with their old password and phone. | A disabled Super Admin could never act, and nothing in the panel can enable one. | Owner, 2026-09-19 |
| 25 | §1.4, §3.2 | Changing the email of someone invited who has not accepted changes it at once and sends a new invitation there; the link sent to the old address dies. A disabled account's email is not changed. | A mistyped address must not keep a live link; accepting the invitation proves the new address. | Owner, 2026-09-19 |
| 26 | §1.5, §3.2 | Redirecting an account — a staff member's new email or new phone, or a resent invitation — needs every action of their role in the stores it reaches for them (`PermissionEscalation` otherwise), the same as giving them that role. An email change takes effect only if whoever asked may still make it when the link is used. | An admin managing someone by stores could otherwise take over an account holding more than they do. | Owner, 2026-09-19 |
| 27 | §1.5, §1.6, §3.2 | Nobody works without a role. A revoked Super Admin is disabled, with every link and code. Someone with no role is enabled only together with one (`EnableStaff` takes the role); any admin holding the action somewhere, or a Super Admin, may do it. Deleting a role its holders still hold needs a replacement, as before. | A staff account must always have a role; keep the no-role case as small as possible. | Owner, 2026-09-19 |
| 28 | §1.3, §1.8 | SMS codes: at most **3 an hour** per number (was 5). | Fewer paid messages per number. | Owner, 2026-09-19 |
| 29 | §1.4, §3.2, §4.3, §5.3 | **Staff lifecycle:** `INVITED` (not registered yet) becomes `ACTIVE` only by accepting. Two actions: *cancel the invitation* (the link dies; still `INVITED`; a new link can be resent) and *cancel the account* (`CANCELLED`: final; the email and phone are free again; the row stays for the audit log; inviting the person again makes a new account). Cancelling the account needs `access.staff.invite` in the person's stores **and** being the admin who invited them, or a Super Admin. An invited person cannot be disabled; `DISABLED` is only for people who accepted, and enabling brings them back to `ACTIVE`. `staff_users.invited_by` keeps who invited them. | An invited person gave nothing yet; freeing them avoids stuck emails and phones. | Owner, 2026-09-19 |
| 30 | §1.6, §1.8, §3.2 | **Super Admin invitations** work **24 hours** (setting `access.staff.super_admin_invitation_hours`); when one passes unaccepted, a scheduled job cancels the account and frees it. Console: `access:super-admin:resend-invitation {email}` (a new 24-hour link) and `access:super-admin:cancel {email}`; `revoke` on an invited Super Admin cancels it. Staff invitations keep 72 hours and are never freed automatically. | A Super Admin invitation left open is the most dangerous link there is. | Owner, 2026-09-19 |
| 31 | §1.8 | **Staff sign-in numbers:** 10 wrong passwords from one IP address in 15 minutes make that address wait 15 minutes; a staff password reset link works **30 minutes**; signing out keeps the browser trusted; opening an email link (invitation, email change) in a browser signed in to the admin panel signs that session out first, then continues. | The spec named no number for the IP limit or the staff reset link. | Owner, 2026-09-19 |
| 32 | §3.2 | Audited: each staff sign-in, sign-out, lockout, and browser marked trusted. Wrong passwords are counted for the lockout, not logged one by one. | A record of who got in, and of attacks, without flooding the log. | Owner, 2026-09-19 |
| 33 | (handoff §5.3) | A failed database query is logged without its values (`mask_bindings_in_exception_messages`), so no password hash or personal data reaches the log file. | Personal data stays out of the logs, as it stays out of the audit log. | Owner, 2026-09-19 |
| 34 | §1.8, §2.3, §4.4 | **Choices made while building step 3b:** (a) the new sign-in settings take only these ranges: account lockout 3–20 wrong passwords over 1–1,440 minutes; address limit 3–100 over 1–1,440 minutes; idle 5–720 minutes; longest session 1–72 hours; trusted browser 1–90 days; staff reset link 5–1,440 minutes; (b) a reset email goes to one account at most **3 times an hour** (a setting, 1–20), and the page answers the same every time; (c) after the right password, the code step must be finished within **15 minutes** (fixed); (d) a sign-in code has its own message, `SecurityMessages::staffSignInCode(phone, locale, code)`, warning that the password was just used; it takes the number, because a Super Admin's code after a phone reset goes to a number not yet on the account; (e) until customer accounts (step 4), a guest gets a new id on every request — **superseded by amendment 39(b)**, where the guest id lives in a cookie for a year. | The spec named no numbers for these; (d) lets a staff member learn that someone else has their password; (e) follows from how the code works. | Owner, 2026-09-19 |
| 35 | §1.4, §1.8 | **From the independent review of step 3b:** (a) a wrong current password, when changing one's own password, counts towards the account lockout like a wrong password at sign-in; (b) a password reset link dies when the account is disabled or revoked, or its email changes; (c) a staff member with no phone who is not a Super Admin cannot sign in until an admin gives them one — only a Super Admin whose phone was reset chooses a number at sign-in (amendment 14); (d) a sign-in code counts only for the number the account has now, and changing the number drops a code already sent; a half-finished sign-in ends if the password changes. Also fixed, with no visible change: attempts sent at the same moment are counted before the password is checked; disabling ends every session for good, even once enabled again; staff links are built on `APP_URL`, never on the request's host; the reset email goes out after the answer, so its timing tells nothing; failed queries lose the values PostgreSQL puts in its error line and CONTEXT line too. | Security findings: a stolen session could guess the current password without limit; an old mailbox could keep a live reset link; the password alone could pick a phone; a code on its way could bring back a replaced number. | Owner, 2026-09-19 |
| 36 | §1.6, §1.8, §3.2, handoff §5.3 | (a) Accepting an invitation signs in **only a Super Admin** at once; a staff member is sent to the sign-in page and signs in as always, password and SMS code. (b) An address made to wait after 10 wrong passwords is audited (`access.staff_sign_in.address_locked`), once per lock; Platform keeps IP addresses only for staff actions (Platform spec §1.5), so the entry names the address by a keyed fingerprint — repeats show, the address cannot be read back. (c) "Change my own password" keeps its endpoint in this stage. (d) In production the application refuses to start while `MAIL_MAILER` is `log`, `array` or unset, which would write invitation and reset links to the log. (e) Trusted proxies and HTTPS-only cookies wait for the hosting choice (handoff §15). | The console names a Super Admin, so their acceptance is enough; staff prove themselves at the sign-in page. An attack on many accounts should leave a trace. Links must never sit in a log file. | Owner, 2026-09-19 |
| 37 | §1.2, §1.8, §3.1, §3.3, handoff §17 | **Step 4, planned 2026-09-20:** it splits into **4a** (customer accounts: registration, email verification, phone, profile) and **4b** (customer sign-in, sessions, password reset, guests) — nine build steps in all. (a) A customer's sign-in limit per IP address is **10 wrong passwords in 15 minutes**, as for staff; it is a per-store setting, so a store whose customers share one mobile address can raise it without a deploy. (b) The **terms and privacy version is per store** (each store is its own market and law); the accepted version recorded at registration is that store's. (c) A customer's own **account events are audited** — registration, email and phone verification, phone and password changes, blocking, deletion — with personal fields only as "changed" and no IP address (Platform keeps those for staff only); sign-ins and browsing are not audited. | Step 3b grew too large to review in one piece. The spec named no customer IP number. Three countries cannot share one legal text. Support must be able to answer "when did this change?" without the log growing with shopping traffic. | Owner, 2026-09-20 |
| 38 | §1.2, §3.1 | **The email verification link proves itself** (owner, 2026-09-20): whoever opens it verifies that address, signed in or not, under a new guest permission `access.account.verify_email` — §3.1's row named "every customer", which would stop a customer opening the link on a phone where they are not signed in. Verifying a **phone** stays with the customer (`access.account.verify`). Step 4a therefore also builds the one storefront route the link points at (`{store}/{locale}/account/verify-email/{customer}`, signed, 24 hours), so registering and verifying work end to end; every other customer endpoint waits for 4b. | A link sent to that address is proof of it, as the staff invitation link already is; otherwise a customer who clicks it on a device where they are not signed in is stopped, and often never comes back. | Owner, 2026-09-20 |
| 39 | §1.2, §1.7, §1.8, §3.1 | **Choices made while building step 4b** (owner, 2026-09-20): (a) **registering signs the customer in at once** — no second form — and the session then follows the ordinary rules; (b) the **guest cookie lasts a year** (`ACCESS_GUEST_COOKIE_DAYS`, 365), so a cart left for a while is still theirs when they come back; Access only reads that cookie, Sales writes it with the first cart line (since amendment 74, through Access's `GuestIdentity::ensure`); (c) an email that belongs to a **staff** account is refused at registration with exactly the same words as a customer's ("You already have an account — please sign in"), so nobody can find staff addresses by trying them; (d) the storefront session lives in the site's own cookie, and its cookie and row last as long as the longest "remember me" any store may set (`ACCESS_STOREFRONT_SESSION_DAYS`, **365 days**, applied by `UseStorefrontSession` before the `web` group) — `SESSION_LIFETIME` stays only as the framework's fallback, and Access ends the session sooner by its own limits: the store's idle minutes (2 hours) or its remembered days (30); (e) a customer's lockout counts on its **own keys**, apart from staff's, so a shop's busy address never makes the admin panel wait, or the other way round. | The spec left these open. A customer who has just proved an email and chosen a password should not type them again. A session framework cannot decide when Access ends a session; it must only be wide enough not to end it first. | Owner, 2026-09-20 |
| 40 | §1.2, §1.8, §5.6, §7 | **From the independent reviews of step 4b** (owner, 2026-09-20): (a) the admin panel keeps its sessions in **its own table**, `access.admin_sessions` — Laravel deletes old session rows using the lifetime of whichever request happens to sweep, so one table let an admin request (twelve hours) end a customer's remembered session (thirty days); (b) a customer who is signed in and opens their **reset link, or the forgot-password form, is signed out of that browser first**, then the reset goes on — the rule staff links already follow (amendment 31); someone who remembers their password changes it in their account settings instead, which keeps the session it was changed from, and registering or signing in while already signed in simply lands them in the store; (c) registrations and reset requests are limited to **10 an hour from one address** (`access.customer.address_requests_per_hour`, 1–100, per store), a new error `TooManyRequests` — the sign-in limits count wrong passwords, which these forms never have; (d) asking for a **verification link again keeps sharing** the reset link's hourly setting (`access.customer.password_reset_hourly_limit`): one "emails to one account an hour" number covers both. Also fixed, with no visible change: signing in read the account before checking the password and wrote the whole row back afterwards, which could undo a reset, a block or a verification that landed in between; the session is started only once the change is committed; the verification link's own page now keeps the storefront session, so opening it no longer ended a remembered one. | An attacker who knows a password could have reverted a password reset; "remember me" would have lasted hours, not thirty days; the public forms could be sent thousands of times from one machine. | Owner, 2026-09-20 |
| 41 | §1.9, §2.1, §2.4, §5.5, §7 | **Step 5, planned 2026-09-20** (owner's answers before any code): (a) every store gets a **starting address format** — the thirteen fields §1.9 lists that are kept as values (the country is the store itself, and the map pin has its own columns), named in both languages, each with its maximum length, plus a display template — written when the `access` schema is migrated and, for a store opened later, when Platform publishes `StoreCreated`; staff change any store's copy afterwards, as data, with no deploy; (b) a customer keeps at most **10 addresses in one store** (a per-store setting, new error `TooManyAddresses`); (c) the **first address saved in a store becomes its default**, and deleting the default moves the flag to the newest remaining address, so a store that has any address always has a default; (d) **field lengths**: label 50, recipient name 100, phone 16 (E.164), administrative area, city and district 100, street 200, building, unit, floor, postal code, additional number, PO box and short address 50, landmark 200, additional information 500; (e) a value whose **key the store's format does not define is refused** (`InvalidAddress`) — a mistyped key would otherwise store what nothing can display; (f) the **display template** is plain text with `{field}` placeholders, where a placeholder with nothing in it disappears and a line left empty is dropped; nothing in it is executed; (g) when a store's format changes, addresses already saved **keep their values but cannot be used for an order until they satisfy it again** — `AddressDto` carries `isComplete`, and the customer completes the address by editing it; (h) step 5 builds the handlers, the reads other modules need and the audit, and **no HTTP endpoints**: the address book and checkout call them from the frontend stage and Sales (as amendment 12 decided for the staff screens). | The spec left every number and the starting data open, and a store with no format refuses addresses — nobody could add one before the staff screen exists. An address that no longer fits its country's rules would otherwise reach a shipping label. | Owner, 2026-09-20 |
| 42 | §1.9, §2.4 | **From the independent reviews of step 5** (2026-09-20, no rule of §1.9 changed): (a) an address value is **text on one line** — bytes that are not UTF-8, and control characters inside a value, are refused (a newline would otherwise add a line to a shipping label nobody wrote), while a line pasted with a newline at its end is simply trimmed; (b) a form holds at most **60 fields** and one address at most **4,000 characters in all**, so a form nobody could fill in cannot be made; (c) **`isComplete` means the whole format**, not only its required fields: an address also stops being complete when a field it uses is shortened or dropped; (d) the starting layout prints the **region** as well, since it is required and a parcel is delivered by it. Also fixed, with no visible change: the store id is read into one shape before it reaches the permission check, the cache key and the row; the customer's own row is held while their addresses change, so two tabs cannot both take a store's default or both count the last address allowed; a store opened later writes its format inside one transaction; a format row nothing here could have written reads as "no format" instead of throwing on a read; and the audit entry for a deleted address names the same fields as the one for an added address. | A value a customer types reaches a shipping label and an order document; a form is staff data, and staff data must not be able to make the shop slow or the column refuse a row. | Reviews of step 5, 2026-09-20 |
| 43 | §1.10, §2.3, §3.1, §3.3, §9.3 | **Step 6, planned 2026-09-20** (the owner's answers before any code): (a) **§9.3 #36 answered** — a staff member holding `access.staff.view` sees an **admin** as a name and a role only, with no contact details or profile, and a **Super Admin is invisible to everyone but another Super Admin**: not in a list, not in a count, and asked for by id the answer is the same as for an id that never existed; (b) **deleting and blocking a customer are admin-only actions** (`AdminOnlyPermission`, as the staff-management actions already are, amendment 9), so an ordinary staff role can never hold either; (c) staff deleting a customer **on their request record a reason**, kept only in the audit log, and staff may also **cancel** a pending deletion under the same permission, with a reason — a customer who cannot sign in is not left waiting to be deleted; (d) anonymizing replaces the email with `deleted-{id}@deleted.invalid`, which keeps nothing of the old address and frees it for a new account; (e) the customer gets **one email when the deletion is scheduled**, saying the date and that signing in cancels it, and none afterwards (`SecurityMessages::customerDeletionScheduled`); (f) anonymizing keeps the id, the account type, the home store and the dates — nothing that names a person — so counts by store and by account type stay honest and the foreign keys orders and reviews point at still resolve; (g) the job runs **daily at 03:00 in Riyadh** (00:00 UTC: the application runs in UTC); (h) a staff member who may see a customer sees the account, their contacts and their addresses; (i) step 6 builds the handlers, the reads and the job, and **no HTTP endpoints** — the account page and the staff screens call them from the frontend stage. | The spec left every one of these open. Blocking and deleting reach a person's account, so they belong with the other actions an ordinary role cannot hold. An address a hijacker deleted must still be recoverable by its owner for fourteen days, and they must be told. | Owner, 2026-09-20 |
| 44 | §1.10, §3.1, §3.3 | **From the independent reviews of step 6** (2026-09-20; no rule of §1.10 or amendment 43 changed): (a) an account that was deleted may no longer be **sent a reset link, or have a password set on it** — the placeholder address is guessable from the id, and the reset flow only looked at the status; (b) **who a staff member may see is part of the query**, not a filter afterwards: a total that counted people outside their stores was a headcount of stores they do not cover, and the pages came back short; (c) a customer who is not theirs is answered as **no customer at all**, as the read side already did, so the panel never confirms which ids are real; (d) the **reason** staff record must be one line of real text, like every value that reaches the audit log (amendment 42a); (e) an **admin's stores and joining date** are part of "a name and a role only" (and their status too, amendment 46(d)), so an ordinary staff member does not learn which stores each admin covers; (f) the sweep goes round again while any account is still due, and one account that fails is logged and left for tomorrow instead of stopping the rest. | The deleted account's "can never sign in again" rested on one check; a count is as revealing as a list; and a sweep that stops at the first failure quietly misses the fourteen-day promise for everyone behind it. | Reviews of step 6, 2026-09-20 |
| 45 | §1.6, §1.10, §3.1, §5.1, §9.4 (amendment 27) | **The owner's answers to the step 6 review questions** (2026-09-20): (a) **confirming a deletion signs the customer out of every device at once** — the session version moves on — so nothing of the account can be used while it waits; signing in again is both the way back and what calls the deletion off, and the "cancel from the account page while still signed in" that step 6 had added is therefore **removed**; (b) **there is no such thing as a staff member with no role**: revoking a Super Admin is a console action, so the account is **closed and its email and phone are free at once** (`CANCELLED`, with no password and every session ended), and a former Super Admin who is to stay is **invited again** like anyone else — this replaces amendment 27's "disabled until enabled together with a role" for that case, while deleting a role someone holds still needs a replacement or leaves them disabled; (c) `customers.remember_token`, which nothing ever wrote, is **dropped**. | A deletion that leaves the browser signed in invites the very mistake the fourteen days exist to undo. An account without a role is a state nobody can act on; closing it frees the person's email immediately, which is what the console revoke is for. | Owner, 2026-09-20 |
| 46 | §1.4, §1.5, §1.10, §3.3, §5.6 | **From the three independent reviews of the whole module, and the owner's answers** (2026-09-21): (a) the settings permission is **split in two**: the staff security numbers — password length, lockouts, session limits, code length — move to `access.staff_settings.update`, which is **admin-only** like the other actions that reach every account, while a store's own settings (terms version, addresses per store, verification numbers) stay `access.settings.update`, an ordinary action a staff role may hold; (b) a staff member changing **their own phone gives their current password first**, counted like a wrong one at sign-in: the number is where the sign-in code goes, so a stolen session alone must not move the second factor; (c) **anonymizing takes the account's session rows with it** — each row holds the person's id, address and browser for up to a year — so the storefront's session rows now carry the customer they belong to; (d) an **admin's status** is not part of "a name and a role" either (amendments 43(a), 44(e)): an ordinary staff member does not learn whether a colleague's account is active, nor their joining date — so for a reader who is not a Super Admin the staff list is ordered **by name**, because a list ordered by joining date brackets an admin between the colleagues whose dates that reader does see; (e) the admin "forgot password" page keeps **no per-address limit**: the reset is already capped at 3 an hour per account and the case is rare; (f) the rule that one email belongs to one account is now enforced **both ways** — inviting a staff member, changing a staff email, or creating a Super Admin from the console, onto an address a customer holds, is refused in the same words as a colleague's; (g) the SMS limiter keys hold a **hash** of the number, never the number; the sweep runs only from the console or the queue and stops when a round moves nothing; `CustomerDto` says whether an account was anonymized; a staff sign-in leaves no session behind a rolled-back transaction; the map pin is audited as personal. | The module's last pass before it merges. (a)–(d) are the owner's answers to what the reviews raised; the rest are defects the reviews found in the code, not changes of rule. | Owner and the reviews of step 7, 2026-09-21 |
| 47 | §1.8, §3.2 | **A staff member's own sessions** (owner, 2026-09-26; built after stage 2b): (a) their account page lists **their own** panel sessions — the browser's own string, the IP address, when it was last seen, and which one they are reading on — and their **trusted browsers**, by expiry only, never the token; **their own only**, never another person's; (b) they may **end one session**, which signs that browser out at once and is not audited; (c) **sign out everywhere** ends every session including the one that pressed it, forgets every trusted browser and moves the session version on, so a browser this process never sees is refused on its next request — audited; (d) they may **forget one trusted browser or all of them**, so it asks for the SMS code again, which signs nobody out — audited; (e) the panel's session rows now carry the staff member in `user_id`, as the storefront's have since amendment 46(c); (f) **a session idle past the limit is not listed** (owner, 2026-09-27): its row stays until Laravel's sweep reaches it, and listing it would show a browser as signed in when it is not. | The case asked for: an account lent to somebody for a job, and wanted back — every session ended and that machine asking for a code again. | Owner, 2026-09-26 and 2026-09-27 |
| 48 | §2.3, §2.4 | **What B2B needs from Access** (B2B's first build step; b2b.md §2.3): (a) `CustomerDto` carries **`homeStoreId`** — the store the account registered in, which never changes and survives anonymizing — because a company is reviewed by its account's home store's staff; (b) `SecurityMessages` gains **B2B's three decision emails**, sent from here until Ops like every other email to a customer: `companyApproved` with the staff member's **optional note**, which the approval screen tells them is sent to the customer, and `companyRejected` and `companySuspended`, each with its **required reason**; a reinstatement sends none (owner, 2026-09-26); (c) each carries **one plain link, the shop's front door** — `APP_URL` itself, no store, language or page, the same for every customer (owner, 2026-09-27) — built on `APP_URL` like every link Access emails. | B2B depends on Access and not the other way round, so what it needs from the account has to be in Access's contract; and until Ops exists, Access's sender is the only one a customer's email goes through. | Owner, 2026-09-26 and 2026-09-27 |
| 49 | §1.5 | **An admin-only action from Platform** (B2B step 3a; b2b.md amendments 5 and 6(b)): (a) Platform's **`platform.media.private.view`** — private files, such as a company's papers, listed in the media library by name, upload date and where used, never opened there — is **admin-only**, like the management actions: a Super Admin holds it, and an admin when a Super Admin gives it to their role; (b) Platform flags it `adminOnly` in `PlatformPermissions::all()`, and `AccessPermissions::adminOnly()` adds every action Platform so flags to its own list, so every guard that reads that list holds it too — a staff role is refused it (`AdminOnlyPermission`), the role editor does not offer it for a staff role, a staff role that holds it anyway is not granted it, and a rename never carries it into a staff role; (c) it is a store-free role action in the **Media** group, not reserved. | Company papers stay out of the media library except for a Super Admin and the admins a Super Admin chooses (b2b.md amendment 5). Platform sits below Access and cannot read Access's list, so it says which of its own actions are admin-only, as it already says which are reserved and which group each belongs to. | Owner, 2026-09-28 (b2b.md amendments 5 and 6) |
| 50 | §2.4 | **What other modules add to the shop's frame** (B2B step 6; b2b.md amendment 14(a), (c)): two registries in Access's public contract. (a) **`CustomerAccountPages`**: a module registers a page for the account's side list — its route, the account type it is for (or every account), its position; every shop page shares the account's own tabs and the pages for the signed-in customer's type as `accountMenu`, and the list shows the pages above the tabs, as links, the tabs becoming links on another module's page. (b) **`ShopperLines`**: a module registers a `ShopperLine`, asked for the signed-in customer — their id, account type and whether their email is confirmed — for one line under the header or none, shared as `shopperLines` with its text, the route it links to and its tone (`info`, `warn`, `bad`); a visitor is asked nothing. (c) The account's tabs move from the page's controller to `CustomerAccountTabs`, one list for the page and the frame. The three shared values read the customer once. | B2B's company page needs a place in the account and a line on every shop page for a company that cannot order; the frame is Access's, and a registry keeps it from knowing B2B, as Platform's admin menu does for the panel. | Owner, 2026-09-30 |
| 51 | §2.4, frontend.md F9 | **Back to the page that sent the customer to their addresses** (B2B step 6; b2b.md amendment 16(f)): the account's Addresses tab accepts `return`, naming one of the pages other modules registered for the customer's account type (`CustomerAccountPages`, amendment 50) — `b2b.company`, say. After an address is saved there, the customer lands on that page instead of back on the tab. Any other value is ignored, so the parameter can never send anybody off the shop. | A company picks its registered address from its saved addresses; with none saved, it adds one and must come straight back to the application it was filling. | Owner, 2026-09-30 |
| 52 | §2.4, frontend.md F9 | **The way back survives the other changes on the tab** (B2B step 6; b2b.md amendment 17): making an address the default or deleting one keeps `return` on the Addresses tab, so a customer who came from another page, tidies their addresses and then saves one still lands back on that page. Only a page registered for the account's type is carried, as in amendment 51. | The review of b2b.md amendment 16 found the way back lost after a delete or a new default; the owner took the recommended fix. | Owner, 2026-10-01 |
| 53 | §1.1, §1.9, §3.3 | **An off store** (platform.md §1.6; owner, 2026-10-01, the new direction): its country is not offered for a new address, and the addresses saved in it are **hidden, not deleted** — from the address book, checkout and every other module's read — until it is on again. **Customers whose home store is off** keep their account: they sign in and shop in the stores that are on, landing on the store chooser when their last store is off. **Staff whose only stores are off** still sign in, and see no store data until one is on again. | A store may be closed without losing its customers, their addresses or its history. | Owner, 2026-10-01 |
| 54 | §1.6, §3.3 | **Super Admins are invisible** (owner, 2026-10-02), extending amendment 43(a): only Super Admins see each other, in a **Super Admins section of their own**, never among the admins. Wherever a staff member is named to someone else — the audit log's actor, "invited by", a decision's "decided by" in another module — a Super Admin reads, to anyone but a Super Admin, as **"System administrator"**, with no name, no id and no link; the entry itself stays. Access supplies the names other modules show, so the rule is kept in one place. | "No one can see the super admin account or his existence, not admins, not staff." | Owner, 2026-10-02 |
| 55 | §1.1, §1.5, §1.9, §3.3 | **Building amendment 53** (the store switch, 2026-10-02): (a) an address in an off store answers as **no address** to `AccessApi::address()`, to deleting it and to making it the default, and `addresses()` returns none for an off store; the row stays and comes back as it was; (b) saving an address in an off store is refused as an **unknown store**; (c) choosing an off store as the panel's store is refused like a store that is not theirs, for a Super Admin too, and the panel falls back to their first store that is on; (d) a role cannot be given an off store — the editors offer on stores only, and `requireKnownStores` reads them — so **saving a staff member's stores from the editor drops an off store they held**; (e) the customer and staff lists still filter by the reader's permission stores only, so the customers of an off store stay listed to staff who cover it. **Questions for the owner:** should (d) keep an off store the person already holds, and should (e) hide an off store's customers from its staff? | The spec said "hidden" and "not offered"; these are the places the code had to decide how. | Builder, 2026-10-02; **settled by the owner in amendment 58** (2026-10-03) |
| 56 | §1.6, §2.1, §2.4, §3.3 | **Building amendment 54** (Super Admins are invisible, 2026-10-02): (a) **one place names staff to a reader**, Access's `StaffDisplayNames`: other modules ask `AccessApi::staffDisplayNames(ids)` (a `StaffDisplayNameDto`: `id`, `name`, `systemAdministrator`), and Platform's audit log asks a new Platform contract, `StaffNames`, which Access binds to the same class (Platform sits below Access); `AccessApi::staff()` stays unmasked and is documented as not for display; (b) **who sees Super Admins**: a Super Admin, and the console acting for nobody; a job sees what the person who queued it would; a customer or a guest never; (c) "System administrator" is `access::staff.system_administrator` — "System administrator" / "مدير النظام" — in the reader's language; (d) **the audit log**, to anyone but a Super Admin: a Super Admin actor shows that name with **no id and no IP address**; a Super Admin who queued a job, the same as the requester; an entry **about** a Super Admin keeps its action and time but gives no subject id and no changes, and names the subject "System administrator"; filtering the log by a Super Admin's id answers no entries, as an id that never existed; (e) **the staff list**: Super Admins are never in the list or its total, for anyone; to a Super Admin they come as a section of their own, **first**, above the admins (`super_admins`), with the same search and status filter, newest first; (f) B2B's "decided by" and "status changed by" ask (a). | The spec said what must hold; these are where the code had to decide how. | Builder, 2026-10-02; **confirmed by the owner in amendment 58** (2026-10-03) |
| 57 | §1.6, §1.9, §3.2, §3.3, §5.3 | **From the independent security review of amendments 53–56** (2026-10-02): (a) **a former Super Admin stays hidden.** Revoking the title cleared `is_super_admin`, and everything that hid a Super Admin read that flag, so a revoke unmasked everything the person had done. A permanent mark, `staff_users.was_super_admin`, is set when a Super Admin is made or promoted and **never cleared**; the migration fills it from the flag and from the audit log (any entry about the staff member that recorded `is_super_admin` as true), and a CHECK, `staff_users_super_admin_marked`, holds that a Super Admin is marked. Display names, the audit log, the staff list and its total, one staff member's page and the management actions all read the mark, not the flag; (b) to a Super Admin, a former one is listed **in the Super Admins section**, marked **"Former Super Admin" / "مدير عام سابق"** (`access::staff.former_super_admin`; `StaffRow.formerSuperAdmin`), with their account's status, Cancelled — never among the admins or the staff; (c) an author who is not unlimited, acting on a Super Admin or a former one, is answered **"no such staff member"** (`StaffNotFound`), as for an id that never existed — disabling, enabling, editing the profile, changing the role or the email, resending or cancelling an invitation, cancelling an account, refreshing permissions, deleting their picture. Enabling asks this before it says the account has no role (`GrantRules::requireVisible`). A Super Admin acting on another still gets "not editable"; (d) filtering the audit log by a hidden staff member's id runs **the same query for a fresh id that never existed**, instead of returning early, so not even the time it takes tells the two apart; (e) the staff customer screen (G2) **hides an off store's addresses**, as every other read does (amendment 55(a)), and a customer whose home store is off shows **no store name** — never the store's id; (f) one staff member's page (C2) fills the date of birth, country, address, communication language and picture **only when Access shows the person in full**: for an admin seen by an ordinary staff member (amendments 43(a), 44(e), 46(d)) they are left out of the page's data, not only off the screen, and `communicationLocale` is null. **Open question for the owner, not changed here:** inviting staff refuses a phone another staff member already uses (`InviteStaffHandler`, before the account is made), and so does editing a staff member's phone (`UpdateStaffProfileHandler`) — so an admin can learn that a number belongs to someone they cannot see, a Super Admin. | A revoke must not undo amendment 54; and a refusal, a filter or a page's data that differs between "hidden" and "not there" says who is there. | Builder, 2026-10-02; **settled by the owner in amendment 58** (2026-10-03) |
| 58 | §1.1, §1.5, §1.9, §3.3 | **The overnight picks of amendments 55–57, settled** (owner, 2026-10-03, one by one with pictures). (a) **The panel's store switcher**: a Super Admin may choose an off store, marked Off, to prepare it before it opens (platform.md §1.6, §9.6 #5); this replaces 55(c)'s "for a Super Admin too". A staff member who covers an off store sees it **marked Off and disabled**, with the reason ("Egypt is switched off.") as its tooltip (built written under the row, as every locked menu item's reason is - frontend.md §1.11, 2026-10-04), and cannot choose it; staff who do not cover it never see it. (b) **The staff editor** shows an off store the person holds, **marked Off**, and **saving keeps it**; an admin who covers that store may still untick it, or give it to someone, while it is off. This replaces 55(d): saving no longer drops it, and `requireKnownStores` accepts any existing store the author covers, on or off. Amendment 11's reach rules are unchanged. (c) **Customers whose home store is off stay listed** to that store's staff, as 55(e) built it, **with an Off flag** beside the store: they are customers still, shopping in every store that is on (amendment 53). (d) **The customer's page (G2)** names an off home store with an Off flag and **shows the addresses saved in an off store, marked Off**. This replaces 57(e)'s "hides an off store's addresses" and "no store name". The customer still cannot use them while the store is off (55(a) stands). (e) **Confirmed as built**: 55(a)(b); all of 56; 57(a)–(d) and (f). The "Super Admin granted" and "Super Admin removed" entries stay visible to admins, named "System administrator". A phone another account uses is refused without saying whose. (f) **The server refuses it too** (owner, after the review of the foundation, 2026-10-03): a change to an off store's own data - its address form, its company and document type lists - is refused unless it comes from a Super Admin, with the same answer as for a store or a type that does not exist, a request sent straight to the server included; the screens hiding it is not the only guard. This replaces platform.md §9.6 #6. | The overnight build took each point as the builder recommended; the owner settled them. A closed store loses no one: its staff and its customers stay, marked, so it can reopen as it was. | Owner, 2026-10-03 |
| 59 | §1.5, §3.2, §3.3, §5.4, §7, frontend.md C6, C9, D5 | **Where It Reaches bounds every action, and the Refresh buttons go** (owner's fix list of 2026-10-04, point 9 and point 10; the rule written out and confirmed exactly, with D9 (a) and D10 (a)). (a) **The reach bounds everything**: no action of a staff member reaches a store outside "Where It Reaches" — an Egypt-only staff member can do nothing in KSA. An action's own stores are chosen **only among the reach's stores, at least one**; a choice equal to the reach means nothing more and is not kept. This replaces the old rule, under which an action's own stores could reach beyond the row (§1.5, amendment 9). (b) **One store in the reach: no per-action choice** — every action works in that store. (c) **Two or more stores, or every store**: each per-store action is **All Selected Stores** (the default) or **Custom**, which ticks among the reach's stores — for "every store", the stores open today that the author may give; a custom list never reaches a store opened later. Store-free actions take no choice (amendment 4). (d) **A smaller reach cuts every custom choice to it**, shown on the page before saving; a custom choice left with no store stops the save, naming the action. The server refuses an action's stores beyond the reach (`ActionStoresBeyondReach`), from the request alone, before anything is looked up; and what a hand edit of the database might put beyond the reach reaches no further than it when permissions are loaded — an action left with no store there is not held at all. (e) **A staff member's stores** — who sees and manages them (§3.3, amendment 11), and the stores they may work in — **are their reach alone**, replacing §1.5's "plus every store an exception adds" (amendment 9). (f) **`RefreshStaffPermissions` and `RefreshRolePermissions` are removed, with their buttons** (staff page, role page), replacing amendment 10's second guard: every change already rebuilds the cached permissions inside its own transaction, and the 1-hour expiry stays; after a hand edit of the database, `php artisan cache:clear` empties the cached permissions — and with them the whole cache, rate limits such as sign-in lockouts and code requests included. (g) A migration stops, naming the staff members and actions, if a stored action's stores reach outside its reach: nobody's access is changed silently (none existed when it was written); it removes only an action's "every store" under an every-store reach, which equals the reach and changes nobody's access. (h) The role page (C6) and the invitation (C3) use the same parts in the same order — the role, its actions by business area, Where It Reaches, then the per-action stores, shown only for a reach of two or more stores or every store; the invitation keeps its three steps, the role and actions on the second, the stores on the third. | The owner's model: the stores ticked above govern every action below them. A rebuild button that only matters after a hand edit of the database belongs to the console. | Owner, 2026-10-04 (P4.2, D9, D10); "Continue", 2026-10-05 |
| 60 | §1.5, §1.8, §1.11, §3.2, §5.3 | **The staff view** (the owner's fix list of 2026-10-04, point 13; D13 (b), D14 answered 2026-10-05). A staff member opens the shop from the panel's **View Store** as themselves: the shop as a visitor sees it plus, for a Super Admin only (owner, 2026-10-06), the off stores, no customer, no ordering; **Back to Admin Panel** and **Leave Staff View** in the shop. Built as **a pass in its own cookie** (`tw_staff_view`, path `/`, its token kept only as a hash in `access.staff_views`), so the admin cookie stays on `/admin` and a customer signed in to the shop in the same browser is never touched. The pass ends with the admin session it came from (its row is checked on every shop page), on sign out everywhere, with the staff member disabled or their session version raised, 12 hours after that admin sign-in, after 30 minutes without a shop page, on leaving, and on signing in as a customer. An off store's pages open to it **to look only** (GET). Two automatic permissions: `access.staff_view.open` (every staff) and `access.staff_view.leave` (every guest — the shop's request during a staff view is a guest's). Audited on opening. **[ACCEPTED 2026-12-05]** points, taken as the builder recommends because the owner asked P6 to go ahead without stopping: the pass instead of the plan's one-time link; the same tab; the lifetimes. **Settled by the owner, 2026-10-06:** only a Super Admin views an off store. | The owner asked to move between the panel and the shop with the same staff account, viewing but not ordering. A link opening a session in the shop would have had to replace a customer signed in there, which §1.8 forbids. | Owner, 2026-10-05 (D13, D14); **[ACCEPTED 2026-12-05]** picks by the builder, confirmed by the owner |
| 61 | §1.8 | **A trusted browser skips the staff sign-in code for 12 hours, not 30 days** (owner, 2026-10-05: "the trusted browser is not 30 days its only 12 hours, any other things stay the same"). The setting is now counted in hours, `access.staff.trusted_browser_hours`, default 12 (1–720); the old days setting is no longer declared. A browser trusted before keeps at most 12 hours from when it was trusted (a migration shortens the rows). Everything else about trust stays as it was: the choice at the code step, signing out keeps it, and a password change or reset, a phone change, disabling and sign out everywhere end it. | The owner shortened it. | Owner, 2026-10-05 |
| 62 | §1.5, §2.2 | **An admin-only action declared by a module above Access** (Catalog amendment 6(h), owner 2026-10-05; numbered 62 when the Catalog branch met `main`, which had taken 58–61 — asked first, as Catalog's use of Access is): a module may declare a permission a role can hold with **`adminOnly: true`** on `PermissionDefinitionDto` (an optional field, every caller unchanged); it is then held to the management actions' rule — never in a staff role, never granted through one, offered only for admin roles. One question, `InMemoryPermissionCatalog::isAdminOnly()`, answers for Access's own, Platform's and the declared ones, in the role editor, a role's rules, the authorizer and the permission sync. A reserved or automatic permission cannot be admin-only (refused at boot). The first: `catalog.listing.fill`, the admins' store file. | Owner, 2026-10-05 |
| 63 | §1.1, §1.2, §1.9, §5.3 | **Typed digits are saved in Latin (0–9)** (frontend.md §1.8). An address's fields (`StoreAddressFormat::accept`), the staff address (`StaffProfile`) and phone numbers (`PhoneNumber::of`) accept Arabic-Indic and Extended Arabic-Indic digits and keep them as 0–9, through `Shared\Domain\Text\LatinDigits` — whatever the path, form or import; the customer and staff lists search a phone in Latin however it is typed. Rows saved before are turned once by a migration (`access.addresses.fields`, `access.staff_users.address`); the audit log records only that these fields changed, so it holds nothing to turn. A name and an address's label are kept as typed. (62 is Catalog's, on its branch.) | The owner: "no any arabic numbers across the whole system, so we dont struggle at matching anything in future"; digits typed into identifiers and addresses are saved in Latin too, and old rows converted. | Owner, 2026-10-06 |
| 64 | §1.11, §3.2, §5.3, frontend.md §2.2 | **The panel no longer has a store "worked in"** (owner, 2026-10-06). The sidebar's store menu goes: its header is one link to Home. **Removed:** `ChooseCurrentStore` (its route `access.staff.current-store`), the remembered `access.staff_users.current_store_id` (a migration drops it and its foreign key), the panel's current-store read and its fall-back toasts (frontend-step-0.md P3). **In their place:** `StoresForStaff` — the person's stores: a Super Admin every store, on and off; anyone else the stores their assignment covers, on — read by Home's switcher, View Store and the store filters. **View Store** opens a short menu of those stores (one store: it opens at once); `OpenStaffView` takes the store chosen and checks it as the menu did — one of theirs, on unless they are a Super Admin. Address Formats' off-store rule reads `Authorizer::isUnlimited()`. Times in the panel: the screen's store, else the base store's zone (frontend.md §1.10). | The owner: the logo goes Home only; each screen chooses its own store; "screen's store, else KSA"; View Store "pick from a menu". | Owner, 2026-10-06 |
| 65 | §1.5, §2.5, §5.4, frontend.md §2.2, §5 | **The admin panel's frame, read once per request** (owner, 2026-10-08: "recommended for all, 15 is the page's own"). Measured on 2026-10-07 and again on 2026-10-08, warm: the panel's frame cost 86 queries on every page of the Catalog screens' branch before the page read anything of its own (89 in all on `/admin/labels` for a staff member holding seven Catalog jobs; 72 on `main`, which has fewer menu entries), 52 of them the menu reading the same person's permissions from the cache table once per entry. (a) **A staff member's permissions are read once per web request**: `RequestGrantsReader`, bound scoped in place of the cached reader, keeps what the cache answered for the rest of the request; every reader shares it - the authorizer, `GrantRules`, the session check, `StoresForStaff`. (b) **Never for the system**: a console command or a queued job reads the cache every time, as before. (c) **A change forgets**: `refresh()` forgets that person and reads them from the cache for the rest of the request, so a change made in the request, committed or rolled back, is never answered from memory; a change another process commits while the request runs is seen by the next request. (d) **The person block** (`AdminShellForStaff`) is read once per request, in one statement and **without a row lock** (`StaffReader::shell`): the person's name, language, picture id and role's name in both languages - it was read twice, each time through the write side's repositories, `for update`, 14 queries; the picture's address is asked of Platform, one read more when there is a picture. It does not forget a change made in the request: every change to one's own account redirects, so the next request shows it. (e) **`StoresForStaff` takes the store row from the person's cached permissions**, which hold it, instead of their assignment - 4 more locked queries. (f) The frame is **counted exactly** (`AdminFrameQueryBudgetTest`, on a page that only shows the frame): **9** for a person with no picture, whatever jobs they hold - the session row (2), the permissions (2), the settings (2), the stores (2), the person block (1), each part asserted - one more for whoever is shown the failed jobs' count, one more with a picture; the permissions are read once and nothing is locked. (g) **A test request starts fresh**, as a production process does: `AdminBrowser` forgets what the request before remembered, and the controllers Laravel keeps on its routes (one kept from an earlier request answers as the system). Tests that send plain `get()` requests still share a request's memory unless they forget it themselves (`StoreResolutionTest` does). **The budget**: the 15 of frontend.md §5 is the page's own; the frame is counted apart, with its own recorded number. Platform's half, the settings and the stores: platform.md §9.11. **(h) From the review; kept by the owner, 2026-10-09: "keep 65(h)".** **Never inside a transaction opened after the request began**: there every read goes to the cache, as before, and nothing read there is kept. A handler checks its author again after taking its locks (`ChangeStaffRole`), and a revocation it waited on must still stop it; answered from the request's memory, it would not. The frame and a page's own reads run outside any transaction, so the numbers above are unchanged. | Every admin page paid for the menu again, entry by entry, and the cost grew with every module's entries; the five-second page is the reason for the rebuild (handoff §1). | Owner, 2026-10-08; (h) from the review, kept by the owner, 2026-10-09 |
| 66 | §1.5 | **A Points permission group, for Loyalty** (loyalty.md §2.3, §3; owner, 2026-10-07: "a new Points section"). `PermissionGroup::Points`, named "Points" / "النقاط": Loyalty's three jobs — viewing a store's points, and the two admin-only ones, changing points by hand and changing the programme — show together in the role editor, and the admin menu's Points section (platform.md §9.4) takes its name from it (platform.md §9.4). | The spec asks for the points permissions shown together (loyalty.md §2.3), and handoff §14's menu has a Points section: "Points settings · Redemptions". | Owner, 2026-10-07; built with Loyalty step 1, 2026-10-10 |
| 67 | §1.11, §2.5 | **Access fills Platform's `ShopperType`** — who is looking at the shop (catalog.md §1.13, §2.4, amendment 14(a)) — as it fills `StaffNames` (amendment 54): `CustomerShopperType`, bound scoped, answers from the customer the request acts as, **by their account type alone** — `INDIVIDUAL` or `COMPANY`, a company account whatever its company's state in a store (handoff §6) — and **a guest for anyone else**: nobody signed in, **a staff member viewing the shop** (§1.11: while the pass holds, no customer is identified), a staff actor, the system. An account's type never changes (§1.1), so a customer's is read once per instance (one query), a guest's never. Nothing else in Access changes: Catalog still uses Access only to declare its permissions (`tests/Architecture/CatalogAccessUseTest.php`). | Catalog's shop shows each kind of account its own side, and Platform, below Access, cannot ask Access who is signed in. | Owner, 2026-10-07 (catalog.md amendment 14(a)); built with Catalog's screens step 5, 2026-10-11 |
| 68 | §1.5 | **A Sync permission group** (sync.md §3, §9.2 #13). `PermissionGroup::Sync`, named "Sync" / "المزامنة": Sync's two jobs a role may hold — viewing a store's Sync report, and running its reads (Retry, Sync now, dismissing an entry). Wiring a store stays reserved to Super Admins. | The spec shows Sync's two jobs together (sync.md §3), and the owner asked for a group of their own (sync.md §9.2 #13). | Owner, 2026-10-13 (sync.md §9.2 #13); the Arabic name mine; built with Sync step 1, 2026-10-17 |
| 69 | §1.5 | **A Marketing permission group, for Promotions** (promotions.md §3, §9.2). `PermissionGroup::Marketing`, named "Marketing" / "التسويق": Promotions' four jobs — viewing a store's coupons, segments and gifts, and managing each of the three — show together in the role editor, none of them admin-only (owner, 2026-10-08), and the admin menu's Marketing section takes its name from it (platform.md §9.4). Promotions has no setting permission of its own: the discount ceiling is Pricing's (`pricing.ceiling.manage`; owner, 2026-10-17). | Handoff §14's menu has a Marketing section ("· Coupons · Segments"), and the spec asks for its permissions shown together, as Loyalty's Points (amendment 66). | Owner, 2026-10-17 (the Promotions build plan); built with Promotions step 1, 2026-10-17 |
| 70 | §2.1 | **Two bulk customer reads, for Promotions' segments** (promotions.md §1.5, §2.3): `AccessApi::customers(list $ids): array<string, CustomerDto>` — many customers in one query (at most 1000 ids), keyed by id, an unknown id left out; and `AccessApi::customerIdsInStore(StoreId, AccountType, ?after, limit)` — the customers registered in a store, of one account type, not anonymized, keyset-paged by id (1 to 1000 a page), answered by a new index `customers_by_store_type` (`home_store_id`, `account_type`, `id`). **And a widening of amendment 44(c)** (owner, 2026-10-09): a store's staff see **the name** of a customer who placed an order in that store, though registered elsewhere — Promotions decides who ordered there (its own order facts) and shows the name only, on its segment screens; nothing else of the account. | A refresh of thousands of customers read one at a time is the N+1 handoff §5.4 forbids; the owner's answer 17 for segment members. | Owner, 2026-10-09 and 2026-10-17 (the Promotions build plan: "You build them"); built with Promotions step 4a, 2026-10-18 (71 is the stage 5 session's) |
| 71 | §1.4 | **A fifth notification topic, Sync problems** (sync.md §9.3 #18). `StaffNotificationTopic::SyncProblems` (`SYNC_PROBLEMS`), named "Sync Problems" / "مشاكل المزامنة": a store's sale stopped, discount skipped or read failed. Every staff member sees the switches, as with the other four; Ops sends it only to the store's holders of View the Sync Report (`sync.report.view`), on Sync's `SyncNeedsAttention`. Nobody's choice is written for it: a topic with no row reads as its default, in the panel on and email off (amendment 19). | The owner chose a notification for these three (sync.md §9.3 #18); a topic of its own lets staff turn it off without losing the others. | Owner, 2026-10-17 (sync.md §9.3 #18); built with Sync step 5b, 2026-10-18 |
| 72 | §2.1, amendments 44 and 50; frontend.md §3.7 (G2) | **For Loyalty's screens** (loyalty.md §4.1, §9.4; owner, 2026-10-19). (a) **`CustomerPageSections`**, a registry as amendment 50's account pages: a module registers a section of the staff customer page (G2) — its module and key, its position, the word files it needs, and the class that reads its data for one customer and the reader, in a fixed few queries — drawn under Addresses in position order, and **not drawn when the class answers null** for that reader. G2's page gets them as one prop, `sections`: a list of `{module, key, data}`. The drawing is the module's own React component, under `resources/js/sections/customer/{module}-{key}.tsx`, which Show.tsx loads through one **eager** `import.meta.glob` of that folder — server-rendered, no lazy chunk (a lazy one breaks the server render) — so every section's code counts toward G2's 60 KB page budget; the section's word files join the page's (`CustomersController::WORDS` plus each registered section's). Loyalty's Points section is the first. (b) **`AccessApi::customerIdsMatching(string $text, int $limit)`**: the ids of customers, not anonymized, whose first or last name holds the text **in any store**, or whose email or phone holds it **among the customers the acting staff member may view** (amendment 44(b)'s rule, in the query) — matched as G1's search matches (case-insensitive, digits read as Latin); 3 to 100 characters, at most `$limit` (1 to 1000), by id. For a module's own list that then keeps only its customers; Access shows nothing itself. **A deliberate exception to 44(b) for names only**, so a points list can find a customer registered elsewhere by name (loyalty.md §9.5 P6). (c) **Amendment 70's widening, for Loyalty**: a store's staff see **the name** of a customer who has a points account in that store though registered elsewhere — Loyalty decides who has (its own accounts) and shows the name only, on its Points screens. (d) **A condition on an account page**: `CustomerAccountPageDto` takes an optional class that answers, for the signed-in customer and the shop's store, whether the page is offered now — read only when the page's other rules already offer it. It runs on **every shop page** of a signed-in customer (the account menu is a shared prop), so it must be free or one query: Loyalty's reads the programme's switch from the settings every page already holds, and only when it is off reads whether the customer has an account in the store (one query; those pages' recorded counts move by one, deliberately). (e) **`AccessApi::customerViewStores(): ?list<StoreId>`**: the home stores whose customers the acting staff member may view (G2's own rule, 44(b)) — null for every store — so a module can decide what of a customer to show (Loyalty: the email under a name, §9.5 P1; a customer with no points answered as not found, P7) without naming Access's permissions; (b) uses it for its emails and phones. | Points belong to the store they were earned in while the customer page opens by the home store (Q1); a staff search by name needs Access's names (Q2); the Points tab should not advertise a programme a store does not run (Q4). | Owner, 2026-10-19 (Loyalty screens' answers 1, 2, 4, 7, 15); built with Loyalty's screens |
| 73 | §1.5 | **A `Support` permission group** (feedback.md §3): `PermissionGroup::Support` (`support`), named "Support" / "الدعم" — the role editor's area for Feedback's staff jobs: moderating the store's reviews, answering its product questions, and the admin-only ratings switch; Feedback's view of wishlists sits under Customers. With Platform's `support` menu area (platform.md §9.4). | Handoff §14 has a Support section ("Product questions"); reviews sit beside them. | Owner, 2026-10-18 ("a new Support group and menu section"); built with Feedback step F1, 2026-10-19 (72 is the Stage 6 screens session's) |
| 74 | §1.7, §2.1 (amendment 39(b)) | **The guest's identity, public** (sales.md §1.1, §2.3): `Public/Contracts/GuestIdentity` — `current()`, the guest id the storefront's encrypted, HTTP-only cookie names (a forged or empty one is no guest), and `ensure()`, which creates it when the browser has none and sends its cookie with the answer, for the year amendment 39(b) set. One a request: an id created for it is the one the rest of the request reads (`CookieGuestVisitors`, scoped). Sales calls `ensure` with a guest's first cart line — never on a page view, so bots create nothing — and Access still owns the cookie: 39(b)'s "Sales writes it" now goes through Access. `GuestBecameCustomer` carries the same id. Two first asks at once from one browser each make an id; the browser keeps the last answer's cookie, and the other id's cart is left for Sales's 90-day emptying (sales.md §1.1) — the server cannot tell them apart | A guest cart needs an id that lasts from one request to the next; `RequestActor::guest()` makes a new one on every request, and only Access may touch its cookie | Owner, 2026-10-18 ("You build them"); built by the stage 6 session with Sales step S3, 2026-10-19 |
| 75 | §1.2 (customer sign-in) | **Back to where a page sent them to sign in** (feedback.md §4.1 F5, owner's Q18 (a)): a customer's sign-in **and registration** now end at the address kept in the session for after them (Laravel's "intended" address), else the store's home as before. It is set only by Feedback, and only to a path on this site: the Save heart, for a guest, keeps the product in the session (an hour, used once) and sends them on to the one address that saves it and goes back to the page; "Sign in to ask" keeps that page. Never another host. | A guest's heart should not be lost to a sign-in (Q18 (a)) | Owner, 2026-10-19 (feedback.md §9.4 Q18); built with Feedback's shop screens, 2026-10-25 |
| 76 | §1.9 (every bullet below), amendment 41(a), §2.1 (`AddressDto`) | **[ACCEPTED — stage 7, owner 2026-10-28]** **Addresses pick their places from Platform's list, and a store's addresses may be in other countries** (shipping.md §1.2, §9.2; owner, 2026-10-19 S1, 2026-10-27 C1–C6, R1–R4). (a) **An address belongs to the store it is saved in** — the store being shopped — not to its country's store: §1.9's "the address belongs to that country's store" and amendment 41(a)'s "the country is the store itself" are replaced; the store's address format applies to all its addresses whatever their country, and its limit of 10 counts them all. (b) **The country** is picked from Platform's list of address countries (Super Admins set it — R1), no longer only our stores' countries; §1.9's "an order is shipped within that store's country" becomes "an order is shipped to a country the store ships to, or handled by staff" (shipping.md §1.2). (c) **A country another store ships to** (an Egypt address in the KSA store) is pointed to that store — when the address is saved or at checkout, as the owner answers shipping.md §9.3 #1. (d) Where Platform has a place list for the country, the customer **picks the region (C4), then the city** — or **"Other"** with its own text (C2) — **then the district when the city has a district list** (or "Other", shipping.md §9.3 #10), otherwise types it (C1, S1); in a country with no list everything is typed (R4). (e) The address keeps the **ids** (`region_id`, `city_id`, `district_id`, NULL where typed) beside the text, and `AddressDto` carries both; `administrative_area`, `city` and `district` stay the text shown and printed (in the address's language at saving). (f) A place the Super Admin retires stays on the addresses that use it (shipping.md §9.3 #4). (g) Addresses saved before this are test data and are reset (C6). **As built (stage 7 step 2, 2026-10-29), with the owner's answers (all as recommended):** (h) **the country's name is the printed address's last line** (`AddressDto.formatted`), in the language the address was saved in (Q1); (i) **a place retired since stays on the address while the customer leaves it as it was**; a new choice must be a place in use (Q2); (j) **a typed address in a country that has a place list is incomplete** (`isComplete` false) until its places are picked — a list that arrives after it was saved (Q3); (k) the refusal of (c) is `AddressCountryServedByAnotherStore` (CONFLICT), naming the store; an edit given no country keeps the address's own country and places; the address keeps its `language` (`ar`/`en`) beside the ids, with no foreign key to Platform's places (ids by value). | Shipping prices by city and district: typed names cannot be matched ("Jeddah", "jedda", "جدة"); and the owner's rule that a store's customers may give an address abroad (R1–R4). | Accepted 2026-10-28 |
| 77 | §1.5 | **[ACCEPTED — stage 7, owner 2026-10-28]** **A Shipping permission group** (shipping.md §3): `PermissionGroup::Shipping` (`shipping`), named "Shipping" / "الشحن"; it and Payments' group (amendment 78) come right after Orders in the role editor (owner, 2026-10-29, step 2 Q4). | Shipping's permissions need a home in the role editor. | Accepted 2026-10-28 |
| 78 | §1.5 | **[ACCEPTED — stage 7, owner 2026-10-28]** **A Payments permission group** (payments.md §3): `PermissionGroup::Payments` (`payments`), named "Payments" / "المدفوعات"; `payments.gateway.manage` reserved for Super Admins, as `sync.connection.manage` is. **And a sixth notification topic, Payment problems** (payments.md §1.2, question §9.4 #2), as amendment 71 added Sync's: `StaffNotificationTopic::PaymentProblems` (`PAYMENT_PROBLEMS`), named "Payment Problems" / "مشاكل الدفع": the gateway's key expires in 30, 7 or 1 days, or MyFatoorah refused it. Ops sends it only to the Super Admins; a topic with no row reads as its default, in the panel on and email off (amendment 19). | Payments' permissions need a home in the role editor; the owner wants the people in charge of the key told before it expires (2026-10-27). | Accepted 2026-10-28 |
| 79 | §1.2 (customer fields), §1.10, §2.1 | **[ACCEPTED — stage 8, Ops; ops.md §1.3; built in Ops step 1]** **Marketing consent on the customer.** (a) Three fields: `marketing_consent` (bool, **false by default**, and false for every existing customer), `marketing_consent_changed_at`, `marketing_consent_source` (`REGISTRATION`, `ACCOUNT`, `UNSUBSCRIBE_LINK`, `NEWSLETTER_PROVIDER`). Staff never set it. (b) Registration shows the box **"Send me offers and news"**, unticked; the account's settings change it. (c) `CustomerDto` carries `marketingConsent`. (d) **Ops withdraws it** on an unsubscribe — a signed link in a marketing email, or Brevo's webhook: a new `AccessApi::withdrawMarketingConsent(string $customerId, MarketingConsentSource $source): void` (`Public/Enums/MarketingConsentSource`; only `UNSUBSCRIBE_LINK` or `NEWSLETTER_PROVIDER`), **run as the system** under a new reserved permission `access.marketing_consent.withdraw`, idempotent, audited in the same transaction (lesson 220) as `access.customer.marketing_consent_withdrawn`. The customer's own switch is `SetOwnMarketingConsent` (`access.account.update`), posted to `/{store}/{lang}/account/marketing` as `marketing_consent`, audited as `access.customer.marketing_consent_changed`; the account page's data carries `marketingConsent`; the registration form posts `marketing_consent`. (e) **Anonymizing clears it** (`AnonymizeDueAccounts`). (f) A company account has the same switch (owner, 2026-10-28). (g) **Two new events**, ids only, after commit: `MarketingConsentChanged(eventId, customerId, occurredAt)` and `CustomerLocaleChanged(eventId, customerId, occurredAt)` — Ops keeps the newsletter provider's list current from them, and drops an anonymized customer on `CustomerAnonymized`. **Withdrawing is console-only** (`GrantRules::requireConsole`, as anonymizing): a Super Admin holds the reserved permission but may not use it. The registration box and the account switch on screen are the screens agent's. Personal data: audited only as "changed", never its value. **As built (Ops step 7, 2026-10-30):** withdrawing takes `GrantRules::requireSystemForVisitor` instead — the system on nobody's behalf, or Ops' job queued by a guest's or a customer's request (the unsubscribe link, Brevo's webhook); still refused to any person directly, and to a job a staff member or an integration queued; and a new read `AccessApi::isCustomerEmail(string $email): bool` (a yes or no only, ignoring case) lets Ops' newsletter box tell a guest whose email belongs to an account to tick the box in the account instead (ops.md §5). | The owner agreed (2026-10-28, ops.md round 2 #6): marketing email only to customers who agreed; nothing in Access recorded it. | Accepted 2026-10-28 (#249) |
| 80 | §1.4, §2.1 | **[ACCEPTED — stage 8, Ops; ops.md §1.4; built in Ops step 4]** **Who receives a staff alert, in one read.** `AccessApi::staffToAlert(StoreId $store, StaffNotificationTopic $topic, string $permission): list<StaffAlertRecipientDto{staffId, locale, emailAddress, phone, byPanel: bool, byEmail: bool, criticalSms: bool}>` — the **active** staff who hold `$permission` in that store (roles nest: admins and super admins hold every staff permission; a super admin's row is never hidden from this read, which no person sees), with their switches for the topic (a topic with no row reads as its default, amendment 19). **One query** beside `staffNotificationPreferences` — no read per person. `$permission` must be a declared key (`PermissionCatalog`), or the read throws. **An off store's staff are still alerted** — its unfinished orders stay with them (sales.md). The phone is returned for the critical SMS. A topic Ops sends only to super admins (amendment 78) passes a super-admin-only permission. **As built (2026-10-29):** "holds `$permission` in that store" is answered exactly as the permission check (`RoleAuthorizer`) answers it, in one SQL statement: a Super Admin always; a role permission whoever's role holds it with the store inside both their store row and the action's own stores (amendment 59) — an admin-only one an admin role only; a reserved permission, or a customer's or a guest's, Super Admins only. **Refused** (`InvalidArgumentException`, review of Ops step 4, 2026-10-30): an automatic staff permission (`EVERY_STAFF`) and a store-free one that is not reserved — an alert belongs to one store and lands in bells that show it, and their holders may not have that store; a reserved one stays allowed, store-free or not, since only Super Admins hold it and they see every store. Only active staff: invited, disabled and cancelled accounts are left out. An admin holds what their admin role holds, as everywhere else. `StaffAlertRecipientDto` is in `Public/Dto`; an undeclared permission throws `InvalidArgumentException` too. | Ops sends every staff alert to the people who may act on it (ops.md §1.6); reading staff one by one would be a query per person. | Accepted 2026-10-28; built 2026-10-29 (Ops step 4) |
| 81 | §1.4 | **[ACCEPTED — stage 8, Ops; ops.md §1.6; built in Ops step 4]** **The critical-SMS switch.** A staff account gets `critical_sms` (bool, **on by default**), shown in the person's notification settings **only to super admins**. It decides whether that person receives Ops' critical SMS: the gateway key expiring in 1 day, or refused (owner, 2026-10-28). Changing it is audited. **As built (2026-10-29):** the column `access.staff_users.critical_sms` (`NOT NULL DEFAULT true`, so existing staff have it on); `staffToAlert` returns it; the account page's data carries `criticalSms` — `null` for anyone but a Super Admin; `SetOwnCriticalSms` (`access.own_account.update`, refused to anyone but a Super Admin), posted to `/admin/account/critical-sms` as `critical_sms`, audited as `access.staff_user.critical_sms_changed` in the same transaction under a lock on the person's row (`SELECT … FOR UPDATE`), so two identical requests write one audit; the same value again records nothing. The switch on screen and its words are the screens agent's. | The owner wants one SMS for a critical moment and lets each person turn it off (2026-10-28, round 3 #13, §9.3 #10); only super admins can renew the key, so only they get it (owner, 2026-10-28, ops.md §9.3 #11). | Accepted 2026-10-28; built 2026-10-29 (Ops step 4) |
| 82 | §1.4 | **[ACCEPTED — stage 8, Ops; ops.md §1.6 S9; built in Ops step 4, migration `2026_10_29_110000_add_returns_topic.php`]** **A seventh notification topic, Returns** (owner, 2026-10-28): `StaffNotificationTopic::Returns` (`RETURNS`), named "Returns" / "المرتجعات": a customer asked for a return. Ops sends it to the store's holders of `sales.return.manage`, on Sales' new `ReturnRequested`. **Built after amendment 78's migration** (Payment problems); its migration swaps the topic CHECK to list every topic then present, explicitly, with a reversible `down()` that deletes the topic's rows first (the pattern of `2026_10_18_100000_add_sync_problems_topic.php`); words in `account.php`, both languages. No row reads as its default (amendment 19). | Staff should see a return request at once, and turn it off apart from New orders. | Accepted 2026-10-28; built 2026-10-29 (Ops step 4) |
| 83 | §2.1 | **[ACCEPTED — stage 8, Ops; ops.md §1.11; built in Ops step 1]** **New customers per day, for the daily report.** `AccessApi::customersRegistered(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to): array{individuals: int, companies: int}` — customers whose home store is that store, registered in the range, anonymized ones included (they were new that day). Counts only; no person. | The daily report counts new customers (owner, 2026-10-28); only Access knows when an account was made. | Accepted 2026-10-28 (#249) |
| 84 | §1.4 | **[ACCEPTED — stage 8, Ops; ops.md §1.6 S6, S7; built in Ops step 4, migration `2026_10_29_110001_add_payments_to_check_topic.php`]** **An eighth notification topic, Payments to check** (owner, 2026-10-28, ops.md §9.3 #11): `StaffNotificationTopic::PaymentsToCheck` (`PAYMENTS_TO_CHECK`), named "Payments to Check" / "مدفوعات للمراجعة": a bank transfer still unchecked 72 hours after its receipt was uploaded, or a payment not accepted (a refund owed). Ops sends it to the store's holders of `sales.payment.record`. Built after amendment 82, like it (CHECK swap, reversible `down()`, words in both languages; no row reads as its default). | Payment problems (amendment 78) stays super-admin-only, for the key; these two moments belong to the staff who record payments. | Accepted 2026-10-28; built 2026-10-29 (Ops step 4) |
| 85 | §1.3, §7 | **[ACCEPTED — security audit run-2, job E, owner 2026-10-29]** **SMS codes capped per account and per store**, on top of the 3 per number an hour (amendment 28): (a) at most **5 codes an hour per customer account** (setting `access.customer.sms_codes_per_account_hour`, per store, 1–100), so one account cannot make the shop text many numbers; (b) at most **500 codes an hour in the store** (setting `access.customer.sms_codes_per_store_hour`, per store, 1–100000), a spend guard: a flood in one store does not stop codes in another. Every limit is checked before any is counted, so a refused request uses none of them; a refusal is `CodeRequestTooSoon` with the wait. (c) **Staff codes are not counted** and keep their own per-number limit, so staff can always sign in during a customer flood. (d) **A limit per IP address waits for job G** (trusted proxies): until then every visitor may share the proxy's address. | An account could otherwise send codes to number after number, each within its own 3 an hour, at the shop's SMS cost. | Owner, 2026-10-29 (audit run-2 decision 5, job E answers) |
| 86 | §1.5 | **[ACCEPTED — stage 8, Ops; owner 2026-10-28 (ops.md §3); position and Arabic name mine; English in Title Case (owner, 2026-10-29); built in Ops step 2]** **A Messages and Reports permission group** (ops.md §3): `PermissionGroup::MessagesAndReports` (`messages_and_reports`), named "Messages and Reports" / "الرسائل والتقارير", right after Support in the role editor: Ops' six jobs a role may hold — a message to one customer, a message to many (admins only), offer notices, newsletter subscribers, the reports, the daily reports. | Ops' permissions need a home in the role editor; the owner named the group (ops.md §3). | Owner, 2026-10-28; built 2026-10-29 (85 is audit run-2's) |
| 87 | §3.3 (address formats), §7 | **[ACCEPTED — stage 7, owner 2026-10-29, frontend.md §8.4 Q12 (a)]** **Every store's address format keeps `administrative_area`, `city` and `district`.** The places a customer picks fill those three keys (amendment 76, `AddressPlaceRules`) and a format refuses a key it does not have, so `UpdateStoreAddressFormat` refuses a format missing any of them — `AddressFormatNeedsPlaces` (INVALID), naming the keys missing, before anything is saved or audited. Each also keeps a length of at least 100, the longest a place's name may be, so a picked place always fits (owner, 2026-10-29). Whether each is required stays the store's choice. The Address Formats page is to stop removing them (frontend.md §8.4 — the screens session's, pending); until then the server's refusal is shown at the top of the form. | A format without them would make every picked address fail to save. | Owner, 2026-10-29 (frontend.md §8.4 Q12 (a)); built (stage 7, the place lists' job) |
| 88 | §2.1, amendment 64 | **[ACCEPTED — stage 8, Ops; owner 2026-10-29; built in Ops step 4]** **The stores a staff member may view, for Ops' staff bell** (ops.md §1.2). `AccessApi::staffStores(string $staffId): list<StoreId>` — a **Super Admin every store**; anyone else **every store their assignment's store row covers, on or off** (owner, 2026-10-30: the bell shows every store the person is assigned to; `StoresForStaff::assignedTo`, a rule of its own — the panel's store menu, amendment 64, still offers only the ones that are on); **none** for an account that is not active, has no role, or is no staff member's. Read from the person's cached permissions (amendment 65), so it follows a change of assignment at once. Ops' staff bell lists, counts and marks read only the entries of those stores. | Ops' staff bell covered every store that is on (and every store for whoever may switch stores), so a staff member saw the entries of stores not theirs (review of Ops step 2). | Owner, 2026-10-29 |
| 89 | §1.9, §2.4 (`AddressDto`), §5.5 (`access.addresses`); replaces the recipient's phone of §1.9 and amendment 41(d) | **[ACCEPTED — stage 8, Ops step 3b; owner 2026-10-29, final]** **One phone per customer.** A customer has exactly one phone: the SMS-verified account phone (§1.3). (a) **An address has no phone**: `access.addresses.phone` and its check are dropped (existing addresses keep everything else), `SaveAddress` takes none, and `AddressDto` and every Access read and page lose it; the address form has no phone box, and nobody — customer or staff — types a delivery phone. (b) **Delivery uses the account's verified phone**: Sales already copies it onto the order (`orders.customer_phone`, shown as the contact phone); the order's address copy no longer holds a phone, and Shipping and the carrier use the contact phone. (c) **Saving an address does not need a verified phone**; placing an order does (Sales' cart check, `PHONE_UNVERIFIED`). (d) The store's address format never held a phone field, so it is unchanged. Orders placed before keep whatever their address copy held; nothing reads it. **An order keeps the phone as placed** (owner, 2026-10-30): a later change of the account's phone does not touch open (New, Processing) orders. | The owner wants one number to reach the customer, and it must be one the customer proved is theirs. | Accepted 2026-10-29 |
| 90 | §1.3, §1.4, §2.3, §2.4 | **[ACCEPTED — stage 8, Ops step 3; owner 2026-10-29]** **SMS countries: a phone's country decides whether, and through which provider, SMS reaches it.** (a) Ops keeps a list of **SMS countries** (`ops.sms_countries`): an ISO country (its name PHP's), its calling code typed by hand by a Super Admin (digits only, one to three, no leading 0, unique; no typo guard beyond the format) and its provider; one provider may serve many countries. Start list: Saudi Arabia 966 and Egypt 20, both `log`. Providers offered are only the SMS adapters built (now `log`); keys live in .env only, and a new provider is a new adapter in code. (b) Managing the list — list, add, change provider, change calling code, remove — is **reserved** (`ops.sms_countries.manage`, Super Admins only, store-free), like `platform.places.manage`, and audited. (c) Access asks through its own contract **`Public\Contracts\PhoneCountries::accepts(string $phone): bool`**, which Ops binds (as it binds `SecurityMessages`), so no module depends on Ops. A number belongs to the listed country whose calling code it starts with (longest match). (d) A phone from a country **not on the list is refused when it is entered**, for every account phone, staff and customers: `InviteStaff`, `AcceptStaffInvitation`, `CreateSuperAdmin`, `UpdateStaffProfile`, `RequestOwnPhoneChange`, `SendStaffSignInCodeToNewPhone`, `RequestCustomerPhoneCode` — and **before every code is sent** (`PhoneVerification`, `CustomerPhoneVerification`, before any limit is counted). The refusal is `InvalidAccessAttribute('phone')` with the rule `phone_country` and its own words in Arabic and English. Recipient phones in the address book are not checked (their own job after this step). (e) **Removing a country is allowed** while saved phones use it, and such a phone then counts as none where a code would go: a staff member's phone is changed by an admin; a **Super Admin** gives the right password and enters a new, listed number (the amendment 14 path, `needsPhone`), and anyone else on staff is refused at sign-in (`SignInRefused`) until an admin changes it; a **customer's `CustomerDto::$phoneVerified` reads false** (and `customerMayOrder` false), so Sales' cart stops them until they change their number. (f) Ops binds its own `SecurityMessages` (ops.md §1.5 C18) and Access's temporary sender is deleted (`TemporarySecurityMessages`, `SecurityMail` and its view, `LogSmsGateway`, the `SmsGateway` port, `access.sms.driver` / `ACCESS_SMS_DRIVER`, `CustomerLinks::shopFrontDoor`); the approved wording moves unchanged to Ops' `security` language file. Codes by SMS through the number's provider, links and B2B's decisions by email, sent at once, no bell, one `ops.sent_messages` row each with no code, link, text or address; a provider failure is recorded and thrown to the caller. Email stays global (Brevo). (g) Fix round 1: an admin's edit asks the country only of a **new** number, so an unchanged unlisted one never blocks the rest of the edit; the customer's own account page carries `phoneCountryUnlisted` (their saved number's country left the list - `phoneVerified` keeps its meaning, `mayOrder` reads false), so the screens can ask them to change it; `CustomerDto` carries `phoneCountryAllowed` (true with no phone or a listed country, false while the saved number's country is not listed) beside `phoneVerified`, which reads false in that case too, so Sales can name the reason; the emails link the logo at its address on APP_URL (`icons/email-logo.png`; frontend.md §1.11 said embedded, which EmailSender cannot carry); amendment 36(d)'s boot guard moves from `MAIL_MAILER` to Ops' email driver (production refuses to start unless `OPS_EMAIL_DRIVER` is `brevo`), Laravel mail sending nothing any more. (h) Fix round 2 (review of step 3): a pending sign-in whose saved phone SMS no longer reaches restarts (a resend or a code after a country's removal asks for a new sign-in, never a phone error on the code screen); the country is checked again after every code is verified (`VerifyCustomerPhone`, `VerifyOwnPhoneChange`, `ConfirmStaffInvitation`, the new-number branch of `VerifyStaffSignInCode`); every send that fails, whatever the failure, leaves a FAILED `ops.sent_messages` row; codes, links and texts are `#[\SensitiveParameter]`. **Known and kept:** a staff member (not a Super Admin) whose phone's country left the list still signs in from a **trusted browser** - that browser skips the code step altogether; and **password-reset emails are sent after the response** (`defer`), so a provider's failure there never reaches the person, who sees the same answer whether the address has an account or not. (i) **The owner's answers, 2026-10-30:** removing a country or changing its calling code stays **allowed** even while a Super Admin's phone uses it (their password is reset by email); and whenever a phone is replaced on the no-phone sign-in path (a Super Admin with no phone SMS reaches sets a new number), the account's **email address is told** - a new security message `SecurityMessages::staffPhoneChanged`, "your phone number was changed", in Arabic and English (wording **not yet approved**), sent at once after the change commits, recorded as kind `security` without the number. A calling code that is **the start of another listed code, or starts with one** (96 or 9 beside 966, 2 beside 20) is **refused** on add and on change (`CallingCodeOverlaps`); real neighbours such as 970, 972, 973, 90 and 965 beside 966 pass. | The SMS provider is chosen per country, not per store, and a number SMS cannot reach must never be saved as an account phone or sent a code. | Owner, 2026-10-29; built 2026-10-29 (Ops step 3) |
| 91 | §1.4, §1.6, §1.8, §2.3, §3.2, §3.3, §4.4, §5.3, §7 | **[ACCEPTED — owner 2026-10-31, final; built on `feat/access-authenticator`]** **Staff sign in with an authenticator app (TOTP).** **The owner's decisions:** (1) a **Super Admin-only** setting with two boxes for the **staff** sign-in methods, **SMS** and **Authenticator**; at least one stays ticked; both ticked: each staff member chooses on their account page; one ticked: everyone uses it. **Default at go-live: Authenticator only.** (2) The app comes **after** the existing flow, not instead of it: a new staff member's or Super Admin's **first sign-in still verifies the phone by SMS exactly as today** (accepting an invitation unchanged); after that, when the app is required (the only box) or chosen, they **set it up right after signing in** (a QR code and one code from the app) before they reach the panel. Trusted browsers stay exactly as they are: they skip the second step. (3) Unticking a method while staff use it moves its users to the other **from their next sign-in**; an app set up is kept, in case the box is ticked again. Unticking SMS: anyone without the app signs in once more by SMS and must then set the app up. (4) **10 one-time recovery codes**, shown once at setup (copy and download), stored hashed; "new codes" replaces all of them; a recovery code signs in in place of an app code. App and codes both lost: **any Super Admin resets that person's app from the staff page** (audited); a Super Admin is reset by another Super Admin; a lone Super Admin by an artisan command on the server, `php artisan access:super-admin:reset-authenticator {email}` (Access README). (5) Wrong app codes follow the **same limits as SMS codes** (the staff security settings). An app code is refused if used twice (the last time-step used is kept). The secret is stored **encrypted with the app's key**. (6) The **password is asked again** before the QR is shown (setup or change), before removing one's own app, and before new recovery codes. (7) Every setup, removal, reset, recovery-code use and change of the method setting is **audited**. (8) SMS stays for customers' phone codes, staff's first sign-in and Ops' critical gateway-key alert; nothing else changes there. **How it is built:** (a) two Global yes/no settings on the Settings page, `access.staff.sign_in_by_sms` (default off) and `access.staff.sign_in_by_authenticator` (default on), under the new **reserved** permission `access.sign_in_methods.update` (Super Admins only; Platform audits each change as every setting's); a setting guard refuses unticking the last one (`SignInMethodRequired`), after an advisory lock so two Super Admins unticking one box each at once cannot both pass. (b) `access.staff_authenticators` (one row per staff member: the secret encrypted, `confirmed_at`, `last_used_step`, `in_use` — false when the person chose SMS while both boxes are ticked —, the wrong tries of the current sign-in, and a pending secret with its own tries while a setup waits for its code) and `access.staff_recovery_codes` (a keyed hash per code, `used_at`). Codes are TOTP as every authenticator app reads them: 6 digits, 30 seconds, SHA-1, one step either side for a clock out by up to 30 seconds (pragmarx/google2fa); the QR code is drawn as SVG on our server (bacon/bacon-qr-code), so the secret never leaves it; the app shows the account as "TouchWood" (`APP_NAME`) and the staff email. (c) After the password, a person whose method is the app **and who has set it up** gives an app code (or a recovery code) instead of the SMS code — on a page of its own, with "use a recovery code" and the same "trust this browser"; anyone else takes the SMS path unchanged. **The limits** (decision 5): wrong app or recovery codes count to the staff "Tries at a Code" setting (5), after which that sign-in ends and the password is asked again — as a dead SMS code needs a new one; and the app step is opened at most "Codes an Hour" (3) times an hour per account, as an SMS code is sent at most 3 times an hour per number, given back when a sign-in succeeds. (d) **The setup gate:** every sign-in — the SMS code, a trusted browser, a Super Admin's accepted invitation — marks the session when the person's method is the app and none is set up; such a session reaches only the setup page, its posts and Sign Out until the app is confirmed. Choosing the app on the account page, or removing one's own app while the app is still the method, marks the session the same way. (e) Setup: the password, then a QR code and the key to type by hand (valid **15 minutes**, as the code step after a password), then one code from the app; a new setup replaces the old app only once its code is right; 10 recovery codes are made with every setup and every renewal, and shown once. Recovery codes are 10 characters in two groups of five, letters and digits without look-alikes, typed in any case and with or without the dash. (f) The account page's Security tab: the app's state and when it was set up, the method choice (both boxes only), Change App, New Recovery Codes (with how many are left), Remove App (password). The staff page: **Reset Authenticator**, for Super Admins only, on anyone with an app set up but themselves (their own is removed from the account page). (g) Audited: `access.staff_user.authenticator_set_up` (`replaced` true when it replaced one), `authenticator_removed`, `authenticator_reset` (by a Super Admin or the console), `recovery_codes_renewed`, `recovery_code_used` (with how many are left), `sign_in_method_chosen`. **My assumptions, stated for the owner to reject:** (i) with both boxes ticked, a person who has not chosen uses the app if they have set it up, otherwise SMS; (ii) the gate (d) is checked at sign-in, not on sessions already open, matching decision 3's "from next sign-in" — so at go-live an open session is asked to set up at its next sign-in (12 hours at most); (iii) a reset of someone's app - by a Super Admin or the console - ends none of their sessions or trusted browsers (decision 4 names none); (iv) choosing SMS on the account page, while both boxes are ticked, asks no password (decision 6 does not list it); it is audited; (v) a person who signs in by app needs no phone SMS reaches — the Super Admin "no phone" path of amendment 14 is only for SMS. **The owner's answers to the assumptions and the independent review (owner, 2026-10-31):** (i) kept as built; (v) kept as built; **(ii) changed:** the setup is required on every panel request, not only at sign-in, so sessions already open at go-live are sent to the setup at once (`AuthenticatorGate` in `RequireStaff`; the answer is kept in the session with the two boxes it was given under, and asked again when they change; a JSON request gets 403, in Arabic or English); **(iii) changed:** a reset - by a Super Admin or the console - signs the person out everywhere and forgets their trusted browsers; **(iv) changed:** choosing SMS over the app asks the password first, counted like a wrong one at sign-in. **New:** each sign-in that runs out of wrong app codes is audited (`access.staff_user.app_code_tries_used_up`, with the count in 24 hours) and told to the person's email at once (`SecurityMessages::staffAppCodeFailed`, "someone used your password and failed the app code", the time in UTC only - no code, no address; Arabic and English, wording not yet approved); the **third in 24 hours locks the app step** (`AppSignInLocked`, audited `access.staff_user.app_sign_in_locked`; recovery codes are refused too) until the person resets their password (the email link; a reset of the app by a Super Admin removes the lock with the app). **From the review:** the session gets a new id and CSRF token when the gate lifts; the setup and recovery-code pages are kept in the browser's history only encrypted, and the history is cleared on sign-out and once the app is set up; the guard reads the other box from `platform.settings` itself after its lock; yes-or-no checks read whether an app is set up without decrypting it; production sets `SESSION_ENCRYPT=true` (Access README). | The owner chose an authenticator app for staff, kept SMS for the first sign-in and the rest. | Owner, 2026-10-31 |
| 92 | §1.5, §2.2, §5 | **[Stage 7 step 8b — the build's pick under the owner's rule, payments.md §9.10 #1]** **A one-time copy of a permission.** `PermissionCatalog::copied(string $module, string $from, string $to)`: at the end of the next `php artisan migrate`, every role holding `$from` gets `$to` as well, and every exception on `$from` gets one on `$to` with the same level and stores, each change audited (`access.role.permissions_synced`, `access.staff_user.exceptions_synced`). `$to` is the declaring module's; `$from` may be any module's, or one the same migrate removes, and is copied before it goes. A management action never enters a staff role. **Each pair runs once**, recorded in `access.permission_copies` inside the sync's transaction, so a failed sync runs it again and a box unticked later stays unticked. A person's exception already on `$to` is kept, and one copied onto a `$to` their role already held narrows it to the same stores. **Only what exists when it runs is copied:** a role made later is ticked by hand, and a first migrate over no roles copies nothing. Rolling the table's migration back forgets the runs, so the pairs would run again; a rollback is for development only. While the table is missing (a partial `migrate --path`), the sync carries nothing at all, so a removal can never run before its copy. Refused at boot: `$from` neither declared nor removed, `$to` not a declared permission a role can hold, two names copied into one (their store choices cannot be merged). | The owner's gap answer 8.4 (a): `payments.payment.view` ticked once for every role that can view orders, then its own box. A rename takes the old name away and stays inside one module, so it could not do this, nor move `b2b.settings.update` to Payments (b2b.md amendment 33). | Stage 7 step 8b, 2026-11-01 |
| 93 | §1.2, §2.3, §3.2, §7 | **[Owner's go and decisions, 2026-11-01]** **A provider's failure on a security email.** These emails leave in `afterCommit`, so a failure used to reach the person after the row had committed: an error page, and a retry refused as already registered or already in use. Each is now caught with `rescue()`, inside the request as before, and reported to the log. (a) **Registration:** the account stays, the session starts, the customer lands signed in and asks for the link again from Confirm Your Email. The landing words no longer say the email was sent. (b) **A customer's own resend** is sent inside the request, not in `defer()`: no timing rule covers it, since amendment 90(h) and the module README keep `defer()` for messages whose timing could tell a stranger whether an account exists, and this is the signed-in customer's own address. A failure is logged and answered with `VerificationEmailNotSent` ("try again in a few minutes"). **That press does not count** toward the hourly limit: the count is taken before the send and given back on failure, so presses made during a send still see each other. (c) **Invitations:** the row stays. `Invitations::send` returns an `InvitationDelivery`, and each handler reads it once its transaction has returned, throwing `InvitationNotSent` (carrying the staff id). An exception, so that no caller can report "sent" by forgetting to look; thrown after the commit rather than from the callback, so the commit's other callbacks still run. Inside a caller's outer transaction the email has not left when the handler reads it, so a later failure reaches only the log and the audit; no caller does that today. Rarely it is a false alarm, when the provider took the email and the send's own record then failed. (d) **What each caller says:** an amber `warning` flash, never a success, naming Resend Invitation only to someone who can reach it (`mayResendInvitation`); anyone else is told someone who can view and invite staff must resend it. Inviting opens the new member's page, or the invitation form again for someone who may invite but not view them, on success too, since that page would answer "not found". `access:super-admin:create` and `access:super-admin:resend-invitation` print it and exit non-zero. **A failed resend keeps the rule that the old link dies**, and says so; so does a failed email change on someone invited. **The audit:** `invitation_resent` and the rest stay, written inside the transaction, and `invitation_not_sent` is added beside them when the email failed. (e) **A staff email change to an active member:** the link stays saved, and `EmailChangeLinkNotSent` gives the admin, or a Super Admin on their own account screen, a `warning` flash: enter the address again for a new link. (f) **The sign-in notices** `staffPhoneChanged` and `staffAppCodeFailed`: a failure goes to the log and never breaks the sign-in or replaces the wrong-code answer. (g) **Unchanged:** a rollback sends nothing, no link sits in the `jobs` table, and phone codes, password reset and the deletion message keep their behaviour. (h) **Super Admins are alerted in the bell when security emails start failing** (owner, 2026-11-01): the alert lands with Ops. | A person must not be stranded by a provider's outage, and nobody must be told a message went when it did not. | Owner, 2026-11-01 |
| 94 | §2.1 | **[Owner's go, 2026-11-02; ops.md §9.4 Q14]** **How many customers a store has, for Ops' confirmation.** `AccessApi::customerCountInStore(StoreId $store): int`: the customers registered in the store, of either account type, not anonymized, the same people `customerIdsInStore` gives over both types and whom a notice's or a message's bell reaches. Blocked customers, those with a deletion pending and those who never agreed to offers are counted, as the bell reaches them; who gets the email is Ops' rule and is not counted. One count, with no new index: `customers_by_store_type`, the index by store (amendment 70), serves it, and the planner reads the table instead when a store holds a large share of it. Measured over 200,000 customers: a store of 1,000 by that index in 0.2 ms; stores of 49,000 and 150,000 by a scan of the table in 14 to 17 ms. | The confirmation before a send to a whole store names the number, and it must not disagree with what is sent. | Owner, 2026-11-02 |
| 95 | §1.8, §4.4 | **[Owner's decision, 2026-11-02]** **A signed-out staff member who opens a panel address is taken back to it after signing in**, so an alert's link works. `RequireStaff` remembers a signed-out page visit in the panel's own session; every way through signing in already ends at the panel's home (`access.staff.home`), which sends them on once and forgets it. So the password, the SMS code, the app or a recovery code, a forced new phone, a forced authenticator setup with its recovery codes, and a trusted browser all keep it, with no step of their own to change. With both method boxes ticked there is no choosing step at sign-in: the person's choice on their account page decides the code asked for, and both ways keep it. **It lasts 30 minutes**, so neither a stale address nor another person's on a shared computer is used hours later. Within them it cannot tell one person from another: whoever signs in on that browser is sent to the page, and their own permissions still apply. **Only a route that answers a page** is remembered: its action declares an Inertia response, so a new route that answers a file or JSON is left out with nothing to list. Someone signed out who opens a download (a report, a daily report's PDF, a company's or an order's file) signs in and lands on home, as the sign-in form would otherwise stay on screen after the file came. A sign-in page left open across a deploy loses the address and lands on home; that is left so. **Only** a GET that does not ask for JSON, and only a path under `/admin` with its query (`StaffReturnAddress`), never home itself with or without its slash, a full address, another host, a backslash or control character, a climb out (`..`, or encoded), or a sign-in, sign-out, password or invitation address, and at most 2,000 characters. It is read back through the same check. The latest visit wins, and a signed-out visit to home forgets it; signing out ends it with the session. A person still needs permission: a page they may not open refuses as it does today. An Inertia visit is sent on by a full page load, as the address may be a file. A customer's `url.intended` is untouched: the panel's session is separate. | Alert links in the bell and in emails must open their page for someone who was signed out. | Owner, 2026-11-02 |
| 96 | §1.8, amendment 91 | **[Owner's go, 2026-11-03; frontend.md §1.12]** **Going Back once signed out shows nothing of theirs.** Every page for someone signed in, staff or customer or a staff view, is kept in the browser's history encrypted, and every GET answered for nobody clears the key, in `KeepNoCopy` in `app/`, which only reads who is here. So the sign-out actions no longer say it themselves: `StaffAccountController::signOut` loses its `Inertia::clearHistory()`. **The QR code's page and the recovery codes' page** are encrypted whatever the request looks like, so they hold even behind a CDN not yet trusted and fail closed on plain http, and they keep a key of their own: each clears the history on the way in and again on the next page, on setup and on renewal, which costs a list's Show More rows on Back once each time. On ordinary pages, plain http away from a developer's machine encrypts nothing: the browser cannot, and a page asked to would never draw; the owner hosts on HTTPS only (2026-11-03), on Namecheap shared hosting where `secure()` is true with no proxy setup (tested that day: `HTTPS` on, `SERVER_PORT` 443, the visitor's own `REMOTE_ADDR`, no Via, no Cloudflare), so trusting a proxy is needed only if a CDN or Cloudflare is added later. The local names count only away from production, being read from the Host header. A panel read told 401 reloads the tab. No session or sign-in rule changes. | Back drew the private rows with no request, and the old clearing removed keys that nothing but the authenticator's pages used. | Owner, 2026-11-03 |
| 97 | §1.5, `PermissionGroup` | **[Owner's acceptance of content.md, 2026-11-10]** **A Content group for Content's jobs.** `PermissionGroup::Content` (`content`), named **Content / المحتوى** in `access::permission_groups`, in the role editor and the menu (content.md §4.3, Q12 (a)). **The Arabic name المحتوى and the group's place in the role editor are the writer's pick.** The permissions' names in both languages come with the build, for the wording review later (reminder 16). Content declares its permissions through `PermissionCatalog` (content.md §3): per store `content.homepage.manage`, `content.bar.manage`, `content.page.manage`, `content.banner.manage`, `content.campaign.manage`, `content.popup.manage`, `content.blog.manage`, `content.project.manage`, `content.seo.manage`; reserved to Super Admins `content.theme.manage` and the store-free `content.redirect.manage`; the system's `content.campaigns.advance`, `content.sitemap.build`, `content.redirects.check`. Content uses Access's public surface for that alone, as Catalog does (handoff §4.4; `ContentAccessUseTest`). Nothing else in Access changes; S8 reaching `content.campaign.manage` goes through `staffToAlert` as built (ops.md §9.7). | Content's jobs need their place in the role editor and the menu. | Accepted, not built |
| 98 | §1.3, §1.4 (lines 126, 131, 134), §1.8, §2.3, §7, §8; amendments 81, 85, 90, 91(8) | **[ACCEPTED 2026-11-15; built 2026-11-22]** **Codes by WhatsApp, not SMS** (ops.md §9.8): wherever this document says a code goes "by SMS", it goes through the phone country's provider, now Meta's WhatsApp Cloud API (an authentication template with Meta's fixed words). Who gets a code, when, how often, its length and its life are unchanged settings. The staff sign-in code's warning line is no longer in the message (ops.md §9.8 W4). The critical-SMS switch stays: the gateway key's critical alerts go by WhatsApp (ops.md §9.8 W1, point 9), its words reading "WhatsApp". A number's lack of WhatsApp is learned only after a send (§9.8 D6). **As built (2026-11-22):** Access changes nothing in code - `SecurityMessages::phoneCode` and `staffSignInCode` keep their signatures, and Ops' `CodeSender::sendCode(phone, locale, purpose, code)` replaces `SmsSender::send`; a code Ops cannot send because WhatsApp is not set up or Meta refused the setup is `CodesUnavailable` (`ops.codes_unavailable`, 503: "Codes can't be sent right now. Try again later." (the writing rules ban "Please")), which reaches the caller as any provider failure did, and the site goes on (ops.md §9.8 W3). Every visible "SMS" in Access's Arabic and English words reads "WhatsApp" (the sign-in code label, the two sign-in methods, the account page, the staff page's reset note, the Settings page's sign-in box); the `access.*.sms_*` settings, their keys and amendment 90's names are unchanged. | The owner replaces SMS with WhatsApp (direct with Meta, a new API-only number, codes only) | Owner, 2026-11-15; built 2026-11-22 (Ops, ops.md §9.8) |
| 99 | §1.1 (the terms columns), §1.2, §1.5, §2.5, §3.3, §5.1, §7, §8 (Feature); amendment 37 (b) | **[Owner's decisions, 2026-11-20; built 2026-11-20, `02e7e344`, flags-2026-11.md S3.4, F18]** **The terms a customer accepts come from the store's published policies.** (a) **The sign-up sentence** names the store's published Terms and Conditions and Privacy Policy, each a link opening its page in a new tab (`CustomerRegisterPage::$terms`, `$privacy`, each Platform's `ShopPolicyLinkData`); a kind the store has not published is named in plain text. The tick stays required. (b) **The account keeps the policy and the version of each that the form showed** (`terms_policy_id`, `terms_policy_version`; `privacy_policy_id`, `privacy_policy_version`, the owner: the Privacy Policy's version is kept too), read through Platform's `ShopPolicies`, never Content's tables; each id with its version or neither, a version of 1 or more (`Customer::register`); the registration's audit entry names them. (c) **The version kept is the one the customer was shown**: the form sends back the policies and versions it showed (`terms_id`, `terms_version`, `privacy_id`, `privacy_version`); anything else live now, another policy published, a new version, one taken down, or one published since a form that showed none, is refused with **`TermsChanged`** (`access.terms_changed`, CONFLICT, 409 as Sales's): "The Terms were updated. Read them and tick again." No account is made; the form reads the store's policies again, clears the tick and shows the new links. (d) **A store with no published Terms still lets people sign up**, recording none (the owner's decision, 2026-11-20): the store takes no orders until it has them (sales.md §9.11). (e) **The setting `access.customer.terms_version` is retired**: its declaration is gone and the values stored for it are deleted by the migration; a store's own settings are now addresses per store and the verification numbers (§1.5, §3.3). The old `terms_version` column stays as history, now NULL: it is what the accounts made before accepted; new accounts leave it empty. (f) The policy read is one call of the store's policies (`allPublished`; Content's cache, 2 queries warm). | The owner's flagged list of 2026-11-17 (S3): the sign-up box linked to nothing and a typed version said nothing about what was accepted. The shown-version rule came from the independent review of build 4 steps 5-7. | Owner, 2026-11-20 |
| 100 | §2.1; amendment 83 | **[Owner's decision, 2026-11-21; built in build 7, the admin dashboard]** **New customers by day, for the admin home's trend line.** `AccessApi::customersRegisteredByDay(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to, string $timezone): array<string, int>` — the same accounts as amendment 83 (home store, in the range, anonymized ones included), both types together, counted by the day (`Y-m-d`) they registered on in the store's time zone; a day nobody registered on is left out. An empty range or an unknown time zone is refused. One query. | dashboard.md §2 B gives every figure card a small trend line; New Customers had none, because Access answered a range's total only (dashboard.md §6.3 said "nothing new in Access"). | Owner, 2026-11-21 ("Add the line") |
| 101 | §1.4, §1.8, §2.3; amendments 90, 98 | **[Owner's decision, 2026-12-02; ops.md §9.11]** **A code that could not be sent leaves no resend wait, and sign-up says when its email could not go.** (a) `PhoneVerification` and `CustomerPhoneVerification` store the code and count the hour before the send, which leaves after the commit; when that send fails the stored code is removed, so asking again is not refused as too soon - the hourly count keeps the try, so failed sends cannot be asked for without limit. The person reads `CodesUnavailable`'s sentence (ops.md §9.11). (b) Sign-up: when the verification email could not be sent the account is still made, and the welcome notice says the email could not be sent now and to press Confirm Your Email later, in place of "confirm your email from the message we sent you" |
| 102 | §2.5 (the shop's signed-in pages) | **[Owner's decision, 2026-12-02; shop-design.md §16 point 3]** **A guest who opens a signed-in shop page goes to sign-in, then back to it.** `RequireCustomer` sent anybody not signed in as a customer to the store's home page with nothing said - a placeholder from before the sign-in page existed. It now redirects to `storefront.sign-in` remembering the page (Laravel's intended address), which sign-in and sign-up already follow; a staff viewer is treated as before |
| 103 | §1.3, §1.4, §2.3; amendments 90, 101 | **[Owner's decision, 2026-12-03; temporary]** **While codes cannot be sent, a customer may order with a phone that is not confirmed.** A server switch, `ACCESS_PHONE_WITHOUT_CODE` (config `access.storefront.phone_without_code`, off by default). While it is on: a customer with no confirmed phone who enters a number on the account's Phone tab has it **saved without a code, marked not confirmed** (no code is sent); that number lets them order (`Customer::mayOrder`, the cart, checkout) and lets a company send its application (B2B); WhatsApp messages still go only to confirmed numbers. A customer with a confirmed phone changes it by code as before. The database keeps one rule in place of the old pairing: a confirmed date needs a phone (`customers_phone_verified_needs_phone`), and a number is unique among confirmed phones only. **Switched off**, nothing is changed in the data: a not-confirmed number no longer lets its holder order until it is confirmed by code, exactly as before |
| 104 | §1.4 | **[changes-2026-12.md §3.5 #5, pick P12, owner 2026-12-17; ops.md §1.6 S11; built with the dealerships' emails, migration `2026_12_17_400000_add_dealership_emails_topic.php`]** **A ninth notification topic, Dealership emails**: `StaffNotificationTopic::DealershipEmails` (`DEALERSHIP_EMAILS`), named "Dealership Emails" / "بريد الوكلاء": a dealership's order email could not be sent, so staff send it the order's PDF by hand. Ops sends it to the store's holders of `sales.order.fulfil`. Built as amendment 84 was (CHECK swap, reversible `down()`, words in both languages; no row reads as its default: in the panel on, email off). | The existing topics each name another job; this one belongs to the staff who follow dealership orders (P30). | Built 2026-12-17 |
