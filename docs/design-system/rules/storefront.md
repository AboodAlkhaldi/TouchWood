# The Shop

**Read when:** building or changing a shop page (`pages/*/Storefront/**`, `layouts/StorefrontLayout.tsx`, `components/shop/**`), the customer's account or the shop's sign-in.
**Owns:** how the shop applies the one system: its ground and bands, colour, frame, theme artwork, product card, and the list, product and cart pages.
**See also:** [design.md](design.md#areas) (the shop area's sizes) · [components.md](components.md) · [layouts.md](layouts.md) · [docs/modules/shop-design.md](../../../../docs/modules/shop-design.md) · [docs/modules/content.md](../../../../docs/modules/content.md) §1.8 (themes)

## The system on the shop

- The shop uses the panel's tokens, presets, components and rules; a shop page never brings its own colour, size or component. The shop area ([design.md](design.md#areas)) gives it larger text, 44px controls and softer corners.
- Sizes come from the spacing scale (`h-9.5`, `w-115`), never a bracket value.
- Every icon-only button carries an accessible name (`aria-label`).
- Empty and error pages show `Empty` without the card frame ([components.md](components.md#empty-and-loading-states)).

## Ground and bands

- The page's ground is white (`bg-page` is `background-100` in the shop area).
- Each band brings its own content box, `shop-box`: 1400px at most, 40px each side, 24px from 1024px down, 16px from 640px down. A band's ground reaches the screen's edges; its content sits in the box.
- A warm band is `bg-sand` with `text-sand-ink`; a card or edge inside it uses `border-line-warm` (the points band).

## Colour

- One colour for buying: Add to Cart, Checkout and every buy action are the default navy `Button` (`ActionButton`).
- Copper is decoration and accent text only, never a button fill: the wholesale link, Clear All, the Last Pieces flag, the wholesale chip, the preview line, the points figures.
- A flag on a photo is a soft badge (its colour's 100 tint and 900 text) with a white ring (`ring-1 ring-white/90`).

## The frame

- `StorefrontLayout` draws every shop page: top bar, header, category row, content, footer, and on a phone the bottom tab bar. A page passes `title`; `bands` when its sections bring their own box (the home); `compact` for a phone's compact top bar (category, cart); `tabBar={false}` where a buy bar takes the bottom (product).
- **Top bar:** 38px, `bg-logo-navy`, white text in both modes: the announcement at the start, Track Order and the language at the end; shown even with no announcement.
- **Header:** 78px, `bg-card`, sticky: the logo (a 46px tile with the wordmark), the search filling the row (46px, a grey well with a border, 16px text on phones), the cart as a filled navy button with the product count, 42px icon buttons (40px on phones), and the country, language, bell, staff view, shopper lines and verify-email badge.
- **Category row:** one line, 50px: the first six top categories in the store's order (fewer as the screen narrows), the rest under **All Categories**, which opens full width in four columns. At its end the copper «اطلب بالجملة» link, for guests and individuals only.
- **Lines under the header:** the staff view's on `bg-navy-100`, a theme preview's on `bg-copper-100`, the shopper lines in their tone, each in `shop-box`.
- **Footer:** `<footer data-mode="dark">` on `bg-logo-navy`, dark in both modes: the logo, the store line and phone, up to three link columns, the bottom line with the policies, the newsletter box at the top. A live theme's footer artwork sits above it.
- **Theme switch:** in the account menu on a computer and the drawer on a phone, never in the header or footer.
- **Drawers:** a side drawer is `SheetContent edge`: flush on its edge, sliding in (the phone's category drawer, from the inline start).
- **Phone:** stacked sections, two-column grids, the bottom tab bar (Home, Explore, Cart, Favourites, My Account) with the current tab navy and semibold; section spacing 22 to 28px.

## The theme artwork from Content

- A theme (content.md §1.8) is artwork and words a Super Admin sets: the announcement bar, hero, promises row, points band, logos band, product flag word, gallery ribbon, listing banner, cart message, footer artwork and the page's edges.
- The server writes its images as custom properties (`theme.style`): `--tw-theme-bar`, `--tw-theme-promises`, `--tw-theme-points`, `--tw-theme-logos`, `--tw-theme-footer` and `--tw-backdrop`, over `--tw-page`, `--tw-overlay` and `--tw-backdrop` in `themes.css`.
- A band reads its property with `bg-cover bg-center [background-image:var(--tw-theme-…)]`, only when the page data says it has art. In dark mode a band is softened with half of `--tw-overlay`. The page's edge artwork shows from 1025px, starting 700px from the centre, beside the box.
- A theme never changes text and button colours, prices, cards, photo backgrounds, the tab bar, stars and hearts, or the logo, and never touches the panel.

## Home

- **First: rotating banners** (`Carousel`): every 5 seconds, looping; arrows and dots choose one; paused while the pointer, a finger or focus is on them and while the tab is hidden; still under reduced motion. Each banner's title, line and optional button are real text on a dark band. At most five, a live theme's hero first. Under them a slim line holds the page's `h1`.
- **Then the bands**, each in `shop-box`: the service strip (four columns, two up to 820px), the category tiles (4:3), best sellers (with the grid / list switch), individuals and companies (the companies block on `bg-navy-100`), the points band (sand, two stat cards), projects, and the client logos (grey until hovered, moving slowly, still under reduced motion).

## The product card

Every list: category, brand, search, home, Goes With, You May Also Like.

- On a computer the card is `rounded-xl` with a 1px `border-border` (hover: `navy-500` border, `shadow-border-medium`, 2 px up; shop-design.md §17) on `bg-card`; the square photo reaches its edges, the whole product shown (`object-contain`) on a grey well; the next photos (up to four) show while the pointer is over it, with small bars at the photo's foot. Phones keep one photo.
- Top to bottom: the brand (small grey), the name (two lines kept), the price in navy with its unit («ر.س / للحبة»), the wholesale line (always its row), the stars and count, the button.
- The button: one orderable size is **Add to Cart**, navy; several are **Choose Options**, outline, opening the product page; in the staff view, the product page.
- A sale: the price in `text-red-900`, the old price struck through in muted text, then «وفّر» and the saving in `text-green-900`; the −% on the photo.
- **Flags:** at the photo's top-start corner (the campaign word, Last Pieces, Best Seller, New Arrival, then the store's labels), at most four on a computer and three on a phone; the −% at the bottom-start; the heart at the top-end. Their words are fixed per language and read with the card.
- **The heart:** 32px on a white disc, `on-photo-ink` empty, `red-700` filled. Pressed, it changes at once and saves in the background; a failed save puts it back with a toast; the last of quick presses wins. A guest goes to sign in and comes back with it saved.
- **The phone card:** no border, a smaller name and price, and a 32px «+» doing the same as the button.

## Category and brand pages

- The heading, the description, «عرض 1–24 من 918» (the count under the chosen filters), a line.
- A 248px sticky filter column (`w-62`) with its title, a copper **Clear All** and the chosen chips at the top; then how it is sold (Retail / Wholesale), brand, the attribute values; sizes are chips.
- Sort in a box labelled «الترتيب:»: Best-Selling (default), Newest, Best Rated where ratings are on, price low to high and high to low.
- A grid / technical list switch, remembered per browser. Four columns at 1400px, two up to 1024px.
- **Show More** appends ([lists.md](lists.md#totals-and-paging)).
- **Phone:** a compact top bar and a sticky Sort and Filter bar; Filter and Sort open as bottom sheets.

## The product page

- The gallery fills what is left; the details column is 460px (`w-115`).
- The gallery: a 4:3 main photo, the whole product shown, four thumbnails under it, the theme's ribbon over it.
- The details: the brand and flags, the name, the rating, the price box (price and unit, tax note, wholesale note, the Retail / Wholesale switch), the choices as chips (the chosen one navy), one 48px buy row (a typeable − / + stepper, Add to Cart, an icon-only heart), the total, the delivery and returns lines.
- Below: tabs (Description, Specs, Returns and Warranty), Goes With as compact rows, You May Also Like as cards, reviews as two-column cards with star filters, the questions.
- **Phone:** a swipe gallery with «1/4», back and the heart over the photo; the buy bar fixed at the bottom, the tab bar hidden; sections fold (`Accordion`).
- Added to the cart: a toast saying what was added, with **View Cart**.

## The cart

- The heading with the product count; the lines and a 392px summary (`w-98`).
- The lines as one bordered list: a 96px photo, the brand, a chip per chosen value and the way of buying, one stepper, «إزالة» as text; **Continue Shopping** under them.
- The summary as one sticky box: the free-shipping bar, the total, the navy Checkout.
- **Phone:** a compact top bar and the Checkout bar fixed at the bottom with the subtotal before tax.

## The account and sign-in pages

- They sit in the shop's frame: `AccountLayout` / `AccountTabsLayout` for the account, `ShopCard` for sign in, register, a forgotten password and confirming an email.

## Verify

```bash
./vendor/bin/pest tests/Architecture/UiConventionsTest.php   # bracket sizes, raw controls and the rest, shop included
grep -rnE 'max-w-6xl|max-w-7xl' resources/js/layouts/StorefrontLayout.tsx resources/js/components/shop resources/js/pages/*/Storefront --include='*.tsx'   # prints nothing: the shop's box is shop-box
grep -rnE 'logo-(navy|cream|copper)|on-photo-ink' resources/js --include='*.tsx' | grep -v components/Logo.tsx   # check each hit is the logo, the top bar, the footer or over a photo
```
