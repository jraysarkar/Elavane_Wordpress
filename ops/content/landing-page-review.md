# Landing page review (9 Dec 2026, on dev)

Reviewed: https://dev.elvaneclothing.com/ (a copy of live), desktop 1440 px and phone.

## What the home page shows today

| # | Section | Source |
|---|---------|--------|
| 1 | Hero "Less noise. More style." (two photos) | Banners → Home banners |
| 2 | HOODIES full-screen banner | Banners |
| 3 | T-SHIRTS + JACKETS half banners | Banners |
| 4 | TROUSERS full-screen banner (links to BOTTOM) | Banners |
| 5 | Scrolling words, then "New arrivals" grid that loads more while scrolling (all 85 products) | Site settings |

## What is missing

1. **Most categories cannot be reached from the page.** The shop has 12 categories with products, but the banners only lead to 4: Hoodies, T-shirts, Jackets and Bottom.
   - Not on the home page at all: **Jeans (19 products, the biggest)**, **Shirts (11)**, Polos, Sweatshirts, Exclusives, Cargo, Linen, Relaxed and Smart.
   - The only way to them is the Shop menu, which is hidden behind a hover on computers and the menu button on phones.
2. **The page is long but plain.** After 4 full-screen banners it becomes one endless product grid. Nothing breaks up the rhythm and there is no editorial content.
3. **No reasons to buy.** Free delivery on prepaid orders, cash on delivery and secure Razorpay payments appear only in the moving announcement bar, which is easy to miss.
4. **No brand story.** The new Our Story page isn't linked from the home page (only from the menu).
5. **No category pictures.** No category has a Thumbnail set (Products → Categories), so any category block would need a fallback photo.
6. **Weak SEO.** The home page has a single H1 and no text about what Elvane sells.

## What changes (dev only)

Three new sections go between the banners and New arrivals. New arrivals stays last because it loads endlessly.

1. **Shop by category**
   - A card for every category that has products, with its photo, name and number of products.
   - Photo: the category's own Thumbnail if one is set, otherwise the newest product photo in that category. New categories appear automatically once they have a product.
   - Order follows the drag order in Products → Categories.
   - "Shop Top" / "Shop Bottom" links sit next to the heading.
   - A category can be left out with a new "Hide on the home page" tick on its edit screen.
   - Phones: one swipeable row.
2. **Why Elvane:** three short benefit lines (free prepaid delivery, cash on delivery, secure payments), editable in Site settings.
3. **Our Story teaser:** a photo, a short line and a button to the Our Story page. The text, photo and button are editable in Site settings; by default it uses the first photo on the Our Story page.

Everything is managed in **Banners → Site settings → Home page**. Clearing a section's heading hides that section.

## Must keep working (regression checklist)

- Banner stack: pinned and overlapping on scroll, with the photo dimming.
- Scrolling words above New arrivals (they used to attach to the first section, so they now target New arrivals explicitly).
- Endless loading on the home page, Shop and category pages.
- Header menu, search, login popup and wishlist.
- Product page: swatches and colour photos.
- Cart, checkout and the account pages.

## Follow-up: category photos (9 Dec 2026)

Problem: the cards used whatever product photo was newest, so close-ups sat next to full-length shots (model sizes jumped), and Jackets showed a jeans photo.

Fix:
- Each category now has its own **Thumbnail** (Products → Categories), cut from its own product photos to one framing:
  - tops: head to hip;
  - trousers: waist to feet;
  - all 800 × 1200 JPG.
- Source files and the script that made them: `ops/content/category-photos/`.
- The section now shows **one row per group** (Bottom, Top), in the order of Products → Categories, so the two framings never mix in a row.
- Exclusives joins Top because its products are also filed under Shirts.
- Each row ends with a "Shop all" card. A row with more than 6 cards scrolls, with arrows on computers.
- New photo for a category: upload a 2:3 portrait in the same framing as its row, as the category Thumbnail.

## Update 9 Dec 2026: products first

Problem (owner feedback): a new visitor scrolled past 5 full-screen banners before
seeing anything to buy (categories at 4 screens, first product at 6.5–6.8 screens),
and the banners' only "button" was underlined text, so it was not obvious they were clickable.

New order: **1 top banner → New arrivals (8 products + "View all products" button) →
Shop by category → Collections (the other banners as a compact grid: 4 across on
desktop, 2×2 on phones) → Why Elvane → Our Story.**

- First product is now on the first screen (desktop 740 px of 900; phone 711 px of 844).
- Every banner shows a solid black button (its button text from Banners).
- The top banner is 74% of the screen on desktop and 66% on phones, so products peek out.
- Banners → Site settings: **Banners at the top** (default 1) and **Collections heading**.
- New arrivals no longer loads more while scrolling on the home page (it would push
  everything below it away); Shop still does.
- The scrolling words now sit above Collections.
- Fix: banner text faded early when the banner was shorter than the screen
  (coverage is now measured on the banner's own height).
