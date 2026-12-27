# Developer Assessment Report

## Summary
| Part | Status | Time spent |
|---|---|---|
| 1. Setup | [Completed] | [5 to 8 hours] |
| 2. Gift Message Plus and fix pages| [Completed] | [4 to 7 hours] |
| 3. Slow category pages | [Completed] | [3 to 5 hours] |
| 5. Supplier | [Completed] | [2 to 4 hours] |

*Times are approximate and estimated afterwards.*

## Part 1: Set up the project

### What I did
- I compared ways to set up the environment (Docker or a local installation) and chose Docker, because I expected it to be easier to maintain.
- [Magento version, Hyvä installation, child theme, custom modules]

### Child theme
- I created `Mindzer/default` in `app/design/frontend/`, with `Hyva/default` as its parent. It has `registration.php` and `theme.xml`.
- I copied the parent's `web` folder, added the parent theme to `hyva.config.json` so Tailwind also scans its templates, and built the CSS.
- I applied the theme in Content > Design > Configuration.
- I overrode `hero.phtml` (home page banner) and `product/list/item.phtml` (hover effect on product cards).


### Problems and solutions
- On 24/12, Adobe Commerce Marketplace was under maintenance, which blocked my Magento installation. Meanwhile, I got the Hyvä theme licence.
- I installed Magento Open Source with Docker, using Mark Shust's docker-magento environment.
- Copying the parent's `web` folder failed with "No such file or directory". Hyvä was in the container's `vendor` folder but not on my computer. I fixed it with `bin/copyfromcontainer vendor/hyva-themes`.
- My theme changes on my computer were not synced to the container automatically. I used `bin/copytocontainer`, built the CSS, and copied the result back.
- Running `bin/magento` inside `src` failed with "pdo_mysql extension is not installed", because it used my computer's PHP. I run it from the `magento` folder, so it runs in the container.

While waiting, I also tested the supplier API in Postman and saw 20 items.

## Part 2: Fix the Gift Message Plus module and pages

### Problem 1: the modules not load
- **Symptom**:  gift message form did not appear on the product page.
- **How I found the cause:** l found it when l didn't see the gift message l assume l have problem with moving the module to the project.
- **Root cause**: The module was copied into the project but not enabled in Magento.
- **Fix**: l see that the magento have a command: `bin/magento module:enable  naem of module`

### Problem 2: Errors on add to cart and cart pages
- **Symptom:** Adding a product to the cart showed an error.
- **How I found the cause:** when l am trying the page find it when click 
- **Root cause:** `Config.php` and `GiftWrapFee.php` were in `Observer/Model/`, but their namespaces expect `Model/`, so Magento could not load them.
- **Fix:** Moved both files to `Model/`.

### Problem 3: Gift message form missing on the product page
- **Symptom:** The form did not appear, even with the module enabled.
- **How I found the cause:** I searched the code with grep.
- **Root cause:** `catalog_product_view.xml` added the block to `product.info.gift.options`, a container that did not render in the Hyvä theme.
- **Fix:** Changed the container to `product.info.additional`.

### Problem 4: View and Edit Cart page error
- **Symptom:** The cart page showed an error.
- **How I found the cause:** [e.g. error log, grep]
- **Root cause:** `di.xml` referenced `Model\GiftConfig`, a class that does not exist.
- **Fix:** Removed the reference, so Magento injects the existing `Config` class.

### Problem5: Checkout page did not work with Hyvä
- **Symptom:** [what you saw, e.g. blank page or error on checkout]
- **How I found the cause:** I learned that the default Hyvä theme does not include a checkout.
- **Root cause:** The store used the Hyvä theme, but no Hyvä-compatible checkout was installed.
- **Fix:** Installed Hyvä's Luma Checkout package, so the checkout pages use the Luma theme while the rest of the store stays on Hyvä

### What I tried that did not work
l try do something from admin page, there is a setting for gift then  l see the problem didn't come from it.

## Part 3: Fix the slow category pages

### Symptom
The "Test Product" category page (203 products) took about 30 s to load.

### Evidence
**1. Browser Network tab, before:** Waiting 30.18 s, Receiving 3 ms, so the delay was on the server.

**2. Disabling Mindzer_EcoRating** dropped the load time to about 4 s.

**3. Magento profiler, before** (`bin/magento dev:profiler:enable html`), selected lines, times in seconds:

```
magento            30.612624
eco-panel.phtml    28.411484
product load_after  Cnt 406
```

**4. Code:** `EmissionCalculator.php` had `ITERATIONS = 250000`, and products were loaded with `getById(..., true)` inside loops.

### Root causes
1. A 250,000-iteration simulation ran for each product.
2. Products were force-reloaded one by one, in the block and the calculator.
3. The panel processed all 203 products.

### What I changed, step by step
| Step | Total | Eco panel | Individual product loads |
|---|---|---|---|
| Original | 30.61 s | 28.41 s | 406 |
| Block loads through a collection (250,000 iterations) | 32.08 s | 29.96 s | 203 |
| 500 iterations, all products, original loading | 5.08 s | 2.84 s | 406 |
| 500 iterations, pagination (36 products) | 2.59 s | 0.35 s | 36 |
| Plus variants loaded through a collection | 0.23 s | 0.016 s | 0 |

The first change alone did not work: the panel still took about 30 s.

### Load time before and after
| Measurement | Before | After |
|---|---|---|
| Browser "Waiting" | 30.18 s | 0.239 s |
| Profiler total | 30.61 s | 0.23 s |
| Eco panel | 28.41 s | 0.016 s |


Cache conditions: [full page cache on/off, first or repeat load]

### Limitations
- The panel shows ratings for the current page only.
- It does not follow filters or other sort orders.


## Part 5: Display products from the supplier API

### What I did
I built a new module, `Mindzer_SupplierProducts`, that shows the supplier's
products on the product view page. I used an AI assistant for guidance and code.

- Settings are in Stores > Configuration > Mindzer > Supplier Products:
  Enabled, API URL, Token and Private Key.
- The token and private key are stored encrypted and are not in the code.

### How I handled the API
The products are not imported into the Magento catalog. They are fetched
when needed and cached.

- `ApiClient` sends the `Token` and `Private-Key` headers and reads all pages
  using `meta.total_pages` (30 products on 2 pages).
- `ProductProvider` caches a successful result for 15 minutes.
- If the API fails, the error is logged, the section is hidden and the empty
  result is cached for 1 minute. The request timeout is 5 seconds.
- A special price is used only between `special_from` and `special_to`.

### Assumptions about the data
- Prices are in the currency the API returns (BHD), shown with 3 decimals
  and not converted.
- The API returns `tax: "10"` but does not say if prices include it, so I
  show prices as given.

- A maximum of 50 pages is read, to prevent an endless loop.


### Problem and solution
- **Symptom:** The supplier section did not appear.
- **How I found the cause:** `var/log/system.log` showed that the API
  returned status 400.
- **Root cause:** The token and private key were decrypted twice: by Magento
  (backend model in `config.xml`) and again in `Config.php`.
- **Fix:** Removed the second decryption.

### Result
The product page shows all 30 products with names and prices.

### Limitations
- Full page cache can keep old prices, or a hidden section, longer than the
  module's cache times.
- After changing the token or private key, the cache must be flushed.
- Supplier products cannot be added to the cart.