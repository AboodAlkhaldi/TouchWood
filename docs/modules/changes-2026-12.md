# Six changes of 2026-12: ways to pay, partners, dealerships, carts, category banners, the order PDF

The owner's six points of 2026-12-16 and 2026-12-17, investigated read-only and answered in five rounds on
2026-12-17. This document holds the specs those answers need, in one round: **every answer, every builder's pick
and every question together**, so the owner accepts once and the build then runs without stopping (as
`flags-2026-11.md`).

**State:** written 2026-12-17. **Accepted by the owner, 2026-12-17, with all 31 picks and the three questions
answered as recommended** ("All as recommended"; §9, §10). Points marked **[ACCEPTED Pn]** are the builder's picks,
now accepted. Points marked **(owner)** are the owner's answers. Everything else follows from them or from the
code as it is. **Nothing here is built.**

**After acceptance** each part is written into its module's document as an amendment (§11) **in the build PR that
builds it**, and the build follows an execution plan per part, each waiting for the owner's go.

**Sources:** the code on `main` at `05777c78e`, read on 2026-12-16 and 2026-12-17 (file and line given where it
matters); `payments.md`, `sales.md`, `shipping.md`, `ops.md`, `content.md`, `catalog.md`, `dashboard.md`; Google's
Maps Embed API pages ([overview](https://developers.google.com/maps/documentation/embed/get-started),
[usage and billing](https://developers.google.com/maps/documentation/embed/usage-and-billing)).

**Words used here.**
- **Store**: one of the shops (`sa`, `eg`, …); every switch below is per store **(owner)**: "we might activate
  something in KSA and not in Egypt".
- **Way to pay**: `ONLINE` (MyFatoorah), `BANK_TRANSFER` (IBAN, with the receipt upload), `STAFF_CONTACT` ("our team
  will contact you"), the three that exist (`Sales/Public/Enums/WayToPay.php:13-17`). **No new way is added (owner,
  round 2).**
- **Delivery mode**: a store delivers by **Carriers** (today) or by **Dealerships** (new, §3).
- **Partner**: a company shown on the home strip with its own page (§2). A **Dealership** is a partner of the kind
  Dealership, which also takes orders in a dealerships store.

---

## 1 · Ways to pay as per-store switches

### 1.1 Now

- Who gets which way is fixed by account type in one function, `QuoteRules::waysToPay`
  (`Sales/Application/Quote/QuoteRules.php:195-202`): an individual gets Online (while the store's gateway is
  active) and Staff contact; a company gets Bank transfer (while the store's IBAN, bank name and holder are all
  filled in) and Staff contact.
- Payments refuses online payment for a company outright (`Payments/Application/PaymentsApiImpl.php:56-58`).
- The gateway (`payments.gateways.active`) is a Super Admin's (`payments.gateway.manage`, reserved). The bank
  account (`payments.bank.iban`, `.name`, `.holder`, per store) is an admin's (`payments.bank_account.update`,
  `BankAccountSettings.php`).
- The receipt upload (3 files) and the overdue alert (`payments.transfer.check_hours`, 72 h) already work for any
  bank-transfer order.

### 1.2 The switches

**Six switches per store (owner: Q2 (b), R2-1 (a))**, one per way and per account type:

| | Individuals | Companies |
|---|---|---|
| Online | `payments.ways.individual.online` | `payments.ways.company.online` |
| Bank transfer | `payments.ways.individual.transfer` | `payments.ways.company.transfer` |
| Staff contact | `payments.ways.individual.staff` | `payments.ways.company.staff` |

1. **Only a Super Admin flips them (owner, R2-2 (b))**: a new reserved per-store permission
   `payments.ways.manage`. **The bank account stays editable by that store's admins too, as today (owner, R3-7
   (a)).** The gateway's keys, test/live and its own on/off stay as they are (Super Admin).
2. **A switch offers its way only while that way can work**: Online also needs the store's gateway active; Bank
   transfer also needs all three bank fields filled in. A switch that is on but cannot work says why beside it
   ("The gateway is off", "The bank account is not filled in").
3. **Staff contact is offered by itself whenever nothing else can be offered (owner, Q3 (c))**, even with its
   switch off, so a customer is never left with no way. Otherwise it is offered while its switch is on.
4. **Checkout picks Online first when it is offered, for everyone (owner, Q4 (a))**; otherwise the first offered
   way in the order Online, Bank transfer, Staff contact **[ACCEPTED P1]**.
5. **Companies may pay online** when their switch is on: Payments stops refusing companies. The reads change
   with it: `waysToPay` reads the store's switches for the order's audience (individual or company), and
   `PaymentsApiImpl::availability` loses its company refusal.
6. **The "pay the rest" link** staff send after editing an order opens to companies too (owner, Q5 (a)).
7. **An individual paying by transfer** gets the same receipt upload (3 files) and the same overdue alert as a
   company (owner, Q6 (a)). The existing rule that a company sees the bank account only while it is approved stays.
8. **Starting values, so nothing changes on the day it ships [ACCEPTED P2]**: individuals Online on, Transfer off,
   Staff on; companies Online off, Transfer on, Staff on.
9. Orders already placed keep the way they were placed with.
10. **A dealerships store with "staff contact only" on** overrides the six (§3.6).

### 1.3 Screens

- **Settings › the store › Payments** gets a "Ways to pay" card: the 2 × 3 table of switches above, each with its
  reason when it cannot work, Super Admin only (others see it read-only) **[ACCEPTED P3]**.
- Checkout, the order page, the receipt upload and the staff screens lose their "companies only" wording.

### 1.4 Scenarios to test

- Each switch alone, per account type; a switch on with its way unable to work; all off → Staff contact alone.
- A company paying online end to end; a company's "pay the rest" link; an individual's transfer with upload and
  the 72 h alert.
- An admin cannot flip a switch but can still edit the bank account; a Super Admin can do both.
- KSA and Egypt with different switches.

---

## 2 · Partners instead of client logos, each with its own page

> **The words, after acceptance (owner, 2026-12-17):** "we only have dealerships or companies we work with, they are
> not partners as they are customers". No screen says "partner": the kind `PARTNER` reads **Client** / «عميل», the
> kind `DEALERSHIP` **Dealership** / «وكيل», and the section **Our Clients and Dealerships** / «عملاؤنا ووكلاؤنا».
> The shop's pages are at `/{store}/{locale}/clients`, filtered by `?kind=client|dealership`. The code keeps
> `partner` (owner: only the visible words change), as `docs/CONVENTIONS.md` "Names in code that people never see"
> records; this section keeps "partner" as the code's word. Written into `content.md` (amendment 7).

### 2.1 Now

- The home strip is the home section `CLIENT_LOGOS` (content.md §1.4 row 8): 6 to 40 logos per store, each an
  image, a name and an optional link, drawn by `Logos` (`resources/js/pages/Content/Storefront/Home.tsx:306`).
- **Projects** (content.md §1.13) is the closest page: title, slug, story, 1-20 photos, products, videos, city,
  SEO, Draft/Published.
- No map anywhere on the site. The security headers would not block an embedded map
  (`app/Http/Middleware/SecurityHeaders.php:26` sets only `frame-ancestors`).
- Content cannot pick Catalog categories today.

### 2.2 The partner

**One record per partner, of one of two kinds (owner, R2-3 (b), R3-1 (a))**: **Partner**, a company we worked
with (like today's logos), or **Dealership**, the same page plus the order side of §3.

**Per store (owner, Q9 (a)).** Fields:
- name (ar/en, 100), kind (Partner / Dealership, shown as a label and a filter, owner Q8 (a)), logo (required);
- country and city (ar/en), the address line (ar/en, 200) and **optional map coordinates** pasted from Google
  Maps; the map uses the coordinates when set, otherwise the address line (owner, Q11 (a));
- about (the story editor, as projects), photos (0-20 **[ACCEPTED P4]**), products worked on (up to 20, the existing
  picker), **categories worked on** (our categories, shown as tiles linking to our category pages, owner Q13 (a));
- **phones 1 to 3, at least one required for a Dealership, optional for a Partner (owner, R2-4 (a))**;
- **opening hours, optional, free text per language (owner, Q12, R2-5 (a))**, 200 characters each **[ACCEPTED P5]**;
- **website, optional (owner, Q12)**, HTTPS only **[ACCEPTED P29]**, opened in a new tab with `noopener noreferrer`;
- slug per language, SEO, Draft/Published, "Show on the home strip" tick and its dragged order.

### 2.3 The pages

- `/{store}/{locale}/partners`: the list, filtered by kind and country (owner, Q14 (a)), with a footer link; in the
  sitemap. Hidden (404, no link) until the store's first partner is published, as projects **[ACCEPTED P6]**.
- `/{store}/{locale}/partners/{slug}`: logo, name, kind label, city; about; photos (the projects' gallery and
  viewer); phones as `tel:` links; opening hours; website; the map; categories as tiles; products as shop cards.
- **The map (owner, Q10 (a))**: Google's Maps Embed API, free with unlimited use, needs an API key the owner makes
  in Google Cloud, restricted to the site's addresses, kept in `.env` (`GOOGLE_MAPS_EMBED_KEY`). **It loads only
  when the visitor presses "Show map"**, like our YouTube videos, so Google loads nothing for those who don't.
  With no key set the map box is an "Open in Google Maps" link instead. Google's pages disagree on whether a
  billing account is needed; checked when the key is made.

### 2.4 The home strip

- **It reads the published partners ticked "Show on the home strip", in their dragged order (owner, Q15 (a)).**
  Each logo opens **our** partner page, never the partner's site.
- The section keeps its heading. With fewer than 6 ticked the strip is not drawn **[ACCEPTED P7]** (today's minimum).
- **Today's strip logos become Partners, published and ticked for the strip** (logo and name kept, link dropped)
  by a migration, so the strip stays; staff fill in their pages after (owner, §10 Q3 (a), replacing Q16's drafts).
- **A project may pick a partner, optional (owner, Q17 (b))**: its "With <client>" chip then links to the partner's
  page; the project's own client fields stay for clients who are not partners.

### 2.5 The panel

- **Content › Partners**: list (kind, country, published, on the strip), drag order for the strip, the form.
- **A Dealership's page has two tabs, "Page" and "Orders"**: Page is §2.2 (Content); Orders is §3.3 (Shipping),
  each with its own Save **[ACCEPTED P8]**. Both under one address, one record, typed once.
- Permissions **[ACCEPTED P9]**: the Page tab under Content's `content.project.manage` (the projects' key, the same
  holders); the Orders tab and the Dealerships page under Shipping's `shipping.carriers.manage`.

### 2.6 Scenarios to test

- A Partner and a Dealership published; strip order; an unticked partner off the strip; fewer than 6 ticked.
- The migration of today's logos; a project linked to a partner.
- The map with coordinates, with an address only, and with no key; nothing from Google loads before the press.
- Per store: an Egypt partner never shows in KSA.

---

## 3 · Dealerships mode for a store (Egypt)

### 3.1 Now

- Carriers (Shipping) per store, with prices per place group; Egypt has 27 governorates and 389 cities, no
  districts. Checkout lists the carriers that serve the address, cheapest first.
- No carrier for the place → the fee is "to be set" (`shipping_fee_pending`) and the only way is Staff contact.
- Staff follow an order with Ship → Delivered / Came back (`sales.order.fulfil`).
- Every sent message is tied to a customer or a staff member (`ops.sent_messages`).
- Shipping needs the order approved **and** paid, or the per-order "may ship unpaid" (sales.md:246-247,
  `NotShippable` sales.md:1411).

### 3.2 The mode

1. **Per store: Delivery by Carriers | Dealerships.** Only a Super Admin changes it (owner, Q28 (a)).
2. **In a dealerships store, dealerships replace carriers at checkout.** Carriers keep their data, unused, and come
   back if the store returns to Carriers.
3. **The panel keeps both pages, Carriers and Dealerships.** Each says which mode the chosen store uses; the page
   for the other mode shows "This store delivers by dealerships/carriers" and a button to the other page. The mode
   and the switch of §3.6 sit at the top of the Dealerships page.
4. Changing the mode never changes orders already placed. A checkout opened before the change is refused at
   placing with the usual "something changed, review your order" **[ACCEPTED P10]**.

### 3.3 The dealership's order side (Shipping)

On the dealership's "Orders" tab:
- **order emails, 1 to 3 (owner, Q29 (a))**; **the language of its emails, Arabic or English (owner, Q27 (a))**;
- **the areas it serves**: governorates or cities, with the carriers' place picker. **Each area belongs to one
  dealership in the store** (owner, Q18 (a)); a city set on one dealership wins over its governorate set on
  another **[ACCEPTED P26]**;
- **a delivery fee per area, optional (owner, Q19 (a) "but optional", R2-6 (a))**, in price groups like carriers';
  an area with no fee means "agreed with the dealership";
- active on/off; internal notes (staff only).

### 3.4 Checkout in a dealerships store

1. **The dealership is chosen automatically by the customer's area (owner, Q18 (a))**; the customer does not pick.
2. **The customer sees its name and phone (owner, Q25 (b))** on checkout, the order page and the order emails.
3. **The fee**: the area's fee when set; **with none, "Delivery fee: agreed with the dealership"**, no delivery in
   the total, and nothing added later (owner, R2-6 (a)). Unlike today's "to be set", this does **not** force
   Staff contact. **Such a fee is outside the order**: the customer settles it with the dealership, whoever
   receives the order's money (§3.6), and our figures never count it.
4. **An area no dealership serves (owner, Q24 (a))**: the order is still taken, "Delivery to be arranged"; the
   Egypt admin assigns a dealership by hand on the order.
5. The ways to pay follow §3.6.

### 3.5 The dealership's emails (Ops)

1. **Sent when the order is placed (owner, R2-8 (b)), and that email is the go-ahead (owner, R3-5 (b))**. For an
   order with no dealership yet (§3.4 #4), it is sent when the Egypt admin assigns one, approved or not.
   **The owner's chosen trade-off:** the go-ahead comes before staff approve, so a dealership may start on an order
   that staff later reject; the rejection email (#2) then tells it to stop.
2. **Later emails when the order is cancelled, rejected or edited (owner, Q21 (a))**; a rejection says "Cancelled,
   do not deliver".
3. **Contents (owner, Q22 (a))**: the order number and date; items with quantities, codes and prices; totals;
   the way to pay and the payment status; the customer's name, phone and email; the address with a Google Maps
   link to its pin when one is stored; the customer's note; the fee or "agreed with the dealership". **The order
   PDF of §6 is attached [ACCEPTED P11].**
4. **No copy to the Egypt admin (owner, Q30 (a))**: they already get the new-order alert (S1).
5. **A failed email alerts the store's staff holding `sales.order.fulfil`** with "Dealership email failed" and the
   order's link, so they can send the PDF by hand **[ACCEPTED P12]**.
6. These are messages to an outside address: `ops.sent_messages` gains a recipient kind for a dealership (the
   partner's id), not a customer or staff member.
7. **Privacy:** the store's privacy policy must say that a customer's name, phone, email and address are sent to
   the dealership that delivers the order. The owner writes that text before Egypt uses this mode.

### 3.6 Money in a dealerships store

**No new way to pay (owner, R2-9).** One more per-store switch, **"Dealership orders: staff contact only"**:

- **Only a Super Admin flips it (owner, R3-2 (a))**; **it starts On when a store turns dealerships on (owner, R3-3
  (a))**.
- **On**: Online and Bank transfer are off in that store, for individuals and companies; **the only way is Staff
  contact, and the customer pays the dealership's staff, not us (owner, round 3).** Egypt, with several
  dealerships, would have it On.
- **Off**: the store's six switches (§1.2) apply as normal; **the customer pays us**, and the dealership only
  delivers. A one-dealership store (Qatar, for example) might use this.
- **The order keeps who receives its money**, fixed at placing from the switch: `money_to` = `STORE` or
  `DEALERSHIP` **[ACCEPTED P13]**. Changing the switch later never moves an order already placed. An order placed with
  no dealership yet (§3.4 #4) keeps its `money_to` too; "Paid to the dealership" and the handover wait until a
  dealership is assigned **[ACCEPTED P25]**.
- Paying the dealership directly without staff is a later feature, not in this document (owner).

**When the money goes to the dealership:**
1. **The Egypt admin marks "Paid to the dealership"** once the dealership confirms the money (owner, R2-10 (a),
   R3-4). It settles what is due on the order, recorded with the amount, the date, the staff member and an
   optional note. "Record payment" stays for money we receive.
2. **Refunds are settled between the customer and the dealership**, and the order records "Refund through the
   dealership" with the amount (owner, R2-11 (a)).
3. **The order may be handed to the dealership before it is marked paid (owner, R4-1 (a))**: no "may ship unpaid"
   tick needed, since the dealership often collects on delivery. The rule follows the order's
   `money_to = DEALERSHIP`, not the switch as it is now; an order with `money_to = STORE` follows today's rule.

### 3.7 Following the order

- **Approval stays for every order (owner, R2-7 (a)).** Approve and Reject as today.
- **The follow-up steps (owner, Q26 (a))**: "Handed to the dealership" (the dealership shown, which the Egypt admin
  can change until then), then Delivered or Came back, by the Egypt admin: staff holding `sales.order.fulfil` in
  that store **[ACCEPTED P30]**. The customer's status
  reads "With the dealership" where a carrier order reads "Shipped" **[ACCEPTED P14]**; there is no tracking number.
- **Returns (owner, §10 Q1 (a))**: the same return flow as today, run by the Egypt admin; the pieces go back to the
  dealership; with `money_to = DEALERSHIP` the refund is recorded "through the dealership".

### 3.8 Seeing the dealerships' money (owner, R4-2 (c), R5-1 (a))

1. **On each dealership's panel page**: its orders, the amount paid to it, refunds through it, for a chosen date
   range.
2. **A "Dealerships" report**: every dealership of the store side by side, same figures and range.
3. **The panel's home dashboard** gains a choice at the top, **All / Site / Dealerships**, starting on All, and
   **every number and chart says which one it shows**. "Site" is the orders whose money comes to us
   (`money_to = STORE`); "Dealerships" is `money_to = DEALERSHIP`. The choice shows only when the scope holds a
   dealerships store **[ACCEPTED P15]**. The owner named the Super Admin's dashboard; the panel has one dashboard
   shared by everyone who holds its sections (dashboard.md §5), so the choice shows to all of them
   **[ACCEPTED P24]**.
4. **The daily report** (ops.md) shows dealership money on its own line, apart from the store's **[ACCEPTED P16]**.

### 3.9 Scenarios to test

- A city served, a governorate served, a city overriding its governorate, an area served by none.
- Fee set, fee blank ("agreed"), and the total in each.
- The email at placing; at assignment; after cancel, reject and edit; a failed email and its alert; Arabic and
  English dealerships.
- The switch On (Staff contact alone, `money_to = DEALERSHIP`, handed over unpaid, "Paid to the dealership",
  refund through the dealership) and Off (the six switches, `money_to = STORE`, today's shipping rule).
- Changing the mode or the switch with orders open; the Carriers and Dealerships pages in each mode.
- The dashboard's All / Site / Dealerships totals adding up.

---

## 4 · Staff see customers' carts, and may place an order for a customer

### 4.1 Now

- One cart per customer per store (`sales.carts`, `sales.cart_lines`), guests' carts by a cookie; carts untouched
  for 90 days are emptied each night (`EmptyOldCartsHandler::DAYS = 90`).
- No staff screen reads carts. Favourites have the pattern to copy: a panel page and a section on the staff
  customer page (`feedback.wishlist.view`).
- Only the customer can check out and place (`StartCheckoutHandler.php:67`, `PlaceOrderHandler.php:143`).
- What blocks ordering: `Customer::mayOrder` (`Access/Domain/Model/Customer.php:289-297`: active, email verified,
  phone present and verified unless `ACCESS_PHONE_WITHOUT_CODE`, no deletion scheduled, not anonymized); the
  store on; a company approved; at most 3 waiting orders; each line orderable and in stock; a complete address;
  the terms ticked.

### 4.2 Seeing carts (4A)

- **Signed-in customers' carts only (owner, Q31 (a))**.
- **A "Carts" page in the panel plus a Cart section on the customer's page (owner, Q32 (a))**: newest change first;
  customer, items and quantities, value at today's prices, last change; filtered by store.
- **Actions (owner, Q33 (a))**: open the customer, send them a message (the existing staff message), call or
  WhatsApp their phone. Staff never change the cart.
- A new per-store permission **`sales.cart.view`**, through roles.

### 4.3 An order for a customer (4B)

- **Built, from the customer's cart (owner, Q34 (a))**, by holders of a new per-store permission
  **`sales.order.place_for_customer`**, through roles (owner, Q36 (a)).
- Steps: the customer's page → "Place an order" → the cart's lines as they are → **one of the customer's saved
  addresses (owner, Q39 (a))** → the delivery (carrier, or the dealership by area) → a way to pay → **a required
  note (owner, Q37 (a))**, 1-500 characters **[ACCEPTED P27]** → Place.
- **Ways to pay**: the ways the store's switches give that customer (§1.2, §3.6). Online becomes a "pay online"
  link sent at once (the existing payment request, 60 minutes) **[ACCEPTED P17]** (owner, Q38 (a)).
- **Blockers staff may pass (owner, Q35)**: the email not verified; the terms tick; the waiting-orders limit. Each
  is passed by its own tick naming it, and for the terms ("The customer agreed to the Terms by phone") the order
  keeps the published version and who confirmed it **[ACCEPTED P28]**. **Staff never pass the phone**: it follows the temporary switch, and once WhatsApp codes
  work a verified phone is required again (owner). **Never passed**: stock, prices, a store that is off, a blocked
  or deleting account, an unapproved company.
- **No coupon and no points** on a staff-placed order; staff may edit it afterwards under the existing rules
  **[ACCEPTED P18]**.
- The order shows **"Placed by <staff>"** with the note, and the audit log keeps both.
- **The customer gets the usual order email and bell, saying our team placed it for them (owner, Q40 (a)).**
- The cart empties as when the customer places.

### 4.4 Scenarios to test

- Carts page and section, per store, without the permission; a guest's cart never shown.
- Placing for a customer with each passable blocker, and refused for each never-passed one and for the phone.
- The note required; "Placed by"; the email's line; a pay-online link sent; a dealerships store.

---

## 5 · A banner on top of each category page

### 5.1 Now

- The top of a category page: breadcrumb, the name (h1), an optional description; no image
  (`Catalog/Storefront/Category.tsx`).
- Categories are shared by every store (`catalog.categories`, one optional photo for its tile).
- The page's JavaScript is at its accepted ceiling (61,000 bytes, `tests/Architecture/JavaScriptBudgetTest.php`).

### 5.2 The banner

1. **Each category may have a banner in one of two forms (owner, R2-13 (c))**, chosen by a tick **"This image has
   words on it"**:
   - **unticked: one photo**, on which the site writes the category's name, the slogan and an optional line, in
     the page's language;
   - **ticked: finished artwork, one per language**, on which the site writes nothing.
2. **The slogan, one per store, per language, changeable in Settings (owner, Q42)**. Arabic «تاتش وود اكسسوارات بلا
   حدود»; English **"Accessories Without Limits"** (owner, R2-12 (a)), starting as "TouchWood: Accessories Without
   Limits" to match the Arabic's brand name **[ACCEPTED P31]**.
3. **The optional line**: per category, per language, 120 characters **[ACCEPTED P19]**.
4. The banner is per category, the same in every store **[ACCEPTED P20]**, since categories are shared; the slogan is
   the store's.
5. **A category with no banner (owner, Q43 (a))**: its parent's, else the store's default banner, else today's plain
   heading.
6. **Not on brand pages (owner, Q44 (a))**.
7. **On phones (owner, Q45 (a))**: a shorter banner, the same image cropped to the middle.
8. Sizes: desktop 1600 × 400, phone crop 1200 × 500 **[ACCEPTED P21]**; served at the screen's size in modern formats
   as the site's other images. The h1 stays a real heading for search engines.
9. **The category page may go a little over its JavaScript ceiling for this (owner, round 1)**: the test's named
   exception is raised by what the banner needs, measured and written in the PR.

### 5.3 The panel

- The category dialog (`/admin/categories`) gains: the banner (photo, or two artworks with the tick), the optional
  line ar/en.
- Settings › the store gains the slogan (ar/en) and the default banner.

### 5.4 Scenarios to test

- Photo with words written, in Arabic and English; artwork per language; the fallbacks; a phone width; a brand page
  with none; the JavaScript test's new ceiling.

---

## 6 · "Download PDF" on every order

### 6.1 Now

- The packing slip `/admin/orders/{id}/print` (`PrintOrder`, sales.md P3; `Sales/Admin/Orders/Print.tsx`) is printed
  by the browser. It holds the contact name and phone, the address, lines with codes, totals and the way to pay;
  no email, payment status, delivery or pin.
- The PDF library `mpdf/mpdf` 8.3.1 is installed and makes the daily report PDFs, Arabic included
  (`Ops/Infrastructure/Pdf/MpdfDailyReportRenderer.php`).

### 6.2 The PDF

1. **On every order, carrier or dealership.** It holds **everything, including prices and product codes (owner,
   R2-14 (a))**: store, number, dates, status; the customer's name, phone, email; the address and a Google Maps
   link to the pin when stored; the lines with codes, quantities and prices; totals and VAT; the way to pay, paid
   and due, `money_to`; the delivery (carrier and tracking, or dealership with its phones, or "to be arranged");
   the customer's note; "Placed by <staff>" when so.
2. **Its language is chosen at download (owner, R2-15 (b))**: one "Download PDF" button opening a small menu,
   العربية / English (owner, R3-6 (a)).
3. **Where (owner, R2-16 (a))**: the order page and each row's menu in the orders list. The print page stays for
   the warehouse.
4. Made by the server with mpdf on each press, never stored; named `order-<number>.pdf`. Permission
   `sales.order.view`, as the print page. Each download is written in the audit log, since it carries a
   customer's details **[ACCEPTED P22]**.
5. It is the same document attached to the dealership's email (§3.5 #3).

### 6.3 Scenarios to test

- Arabic and English; a carrier order, a dealership order, an unassigned one, a staff-placed one; an anonymized
  customer (the email gone, the contact kept as the packing slip keeps it); without the permission.

---

## 7 · Build order and size

Suggested order (owner, Q46 (a)): **5, 4A, 1, 2, 3, 4B**, and 6 before 3 since the dealership email attaches it
**[ACCEPTED P23]**.

| Part | PRs |
|---|---|
| 5 Category banner | 1 |
| 4A Carts | 1 |
| 1 Ways to pay | 1 to 2 |
| 6 Order PDF | 1 |
| 2 Partners | 2 (panel and data; shop pages, strip, map) |
| 3 Dealerships | 4 (mode and order side; checkout and the order; emails; money and reports with the dashboard) |
| 4B Order for a customer | 2 |

About 13 to 14 PRs, each with its own execution plan and the owner's go.

---

## 8 · Left out, on purpose

- Paying the dealership directly, without staff (owner: later).
- Staff changing a customer's cart; guests' carts (owner, Q31, Q33).
- A weekly hours table for partners (owner, R2-5).
- A copy of the dealership email to the Egypt admin (owner, Q30).

---

## 9 · The builder's picks (accepted 2026-12-17)

| # | Pick |
|---|---|
| P1 | With Online not offered, checkout picks the first offered way: Bank transfer, then Staff contact |
| P2 | Starting values keep today's behaviour: individuals Online + Staff; companies Transfer + Staff |
| P3 | The six switches sit on Settings › the store › Payments, read-only to non-Super Admins |
| P4 | A partner's photos 0-20 (a logo is enough to publish) |
| P5 | Opening hours: 200 characters per language |
| P6 | The partners pages are hidden until the first partner is published, as projects |
| P7 | Fewer than 6 partners on the strip: the strip is not drawn |
| P8 | A Dealership's panel page: two tabs, Page and Orders, each with its own Save |
| P9 | Partners' pages under `content.project.manage`; a dealership's Orders tab under `shipping.carriers.manage` |
| P10 | A checkout opened before a mode change is refused at placing with "review your order" |
| P11 | The dealership email attaches the order PDF |
| P12 | A failed dealership email alerts the store's `sales.order.fulfil` holders |
| P13 | Each order keeps `money_to` (`STORE` / `DEALERSHIP`), fixed at placing |
| P14 | The customer's status reads "With the dealership" instead of "Shipped" |
| P15 | The dashboard's All / Site / Dealerships shows only when the scope holds a dealerships store |
| P16 | The daily report shows dealership money on its own line |
| P17 | Staff choosing Online for a customer sends the existing 60-minute payment link |
| P18 | A staff-placed order carries no coupon and no points |
| P19 | The category banner's optional line: 120 characters per language |
| P20 | A category's banner is the same in every store; the slogan is per store |
| P21 | Banner sizes: 1600 × 400, phone 1200 × 500 |
| P22 | Each PDF download is written in the audit log |
| P23 | Build 6 (order PDF) before 3 (dealerships) |
| P24 | The dashboard's All / Site / Dealerships shows to everyone who sees the dashboard, not only Super Admins |
| P25 | An order placed with no dealership keeps its `money_to`; "Paid to the dealership" and the handover wait for one |
| P26 | A city set on one dealership wins over its governorate set on another |
| P27 | The note on a staff-placed order: 1-500 characters |
| P28 | Each passed blocker has its own tick; the terms keep the version and who confirmed |
| P29 | A partner's website: HTTPS only |
| P30 | Dealership follow-up steps by staff holding `sales.order.fulfil` in that store (the Egypt admin's role) |
| P31 | The English slogan starts as "TouchWood: Accessories Without Limits" |

---

## 10 · Questions: answered 2026-12-17, all (a)

**Q1. Returns of a dealership order.** (a) The same return flow as today, run by the Egypt admin; the pieces go back
to the dealership, and when the money went to the dealership the refund is recorded "through the dealership"
**[Recommended]**; (b) no returns through the site for dealership orders; the customer deals with the dealership.

**Q2. Whose stock the Egypt shop shows.** (a) As today, the store's own stock; the dealerships deliver from it
**[Recommended]**; (b) each dealership's own stock (a much larger change, not specced here).

**Q3. Today's strip logos on the day partners ship.** You chose (Q16) to move them in as draft Partners. Drafts are
not shown, so the home strip disappears until staff publish and tick 6. (a) Move them in **published and ticked**,
logo and name only, so the strip stays; staff fill in their pages after **[Recommended]**; (b) drafts, as chosen,
and the strip is hidden until 6 are ready.

---

## 11 · Written into the module documents after acceptance

Each in the build PR that builds it:
- `payments.md`: §1 the six switches, companies paying online, the payment link for companies (part 1).
- `sales.md`: `QuoteRules::waysToPay`; the order's delivery mode, dealership, `money_to`, "Paid to the dealership",
  "Refund through the dealership", handing over unpaid; carts for staff; placing for a customer; the PDF (parts 1,
  3, 4, 6).
- `shipping.md`: the delivery mode and the dealership's order side (part 3).
- `ops.md`: the dealership's emails, the failed-email alert, the daily report's line (part 3).
- `content.md`: partners, the strip, the project's partner (part 2).
- `catalog.md`: the category banner and a read of categories for Content (parts 2, 5).
- `dashboard.md`: All / Site / Dealerships (part 3).
- `access.md`: the new permissions (`payments.ways.manage`, `sales.cart.view`, `sales.order.place_for_customer`).
