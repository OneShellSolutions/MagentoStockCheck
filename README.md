# OneShell Stock Check for Magento 2

Adds a **"Check availability"** button to Magento product pages.
The shopper enters a pincode and sees which nearby stores have the product in stock — live from OneShell POS.

- Magento module name: `OneShell_StockCheck`
- Works with Magento Open Source / Adobe Commerce **2.4.6 – 2.4.9** (PHP 8.2 – 8.4)
- No database tables, no cron, no changes to checkout

**Setting it up? Follow [STEPS.md](STEPS.md)** — numbered steps for the website team and the OneShell team.

![Check availability popup](docs/popup.png)

---

## How it works

```
Shopper clicks "Check availability" on a product page
        │
        ▼
Your Magento server  (GET /oneshellstock/link/index?product=123)
  • looks up the product SKU
  • signs a short-lived link with your Secret Key (HMAC-SHA256)
        │  returns the signed link (no secret inside)
        ▼
Popup (hosted by OneShell at api.oneshell.in) opens in a Magento modal
  • shopper types a pincode
        │
        ▼
OneShell checks the link signature, then checks live POS stock
in all your stores near that pincode → shows the list of stores
```

- The **Secret Key stays on your Magento server**. It is stored encrypted and is never sent to the browser.
- Each popup link works for **one product** and **expires** (30 minutes by default, 60 at most).
- The product page itself has no signature in it, so full-page cache and Varnish keep working.
- The popup page is hosted and updated by OneShell. You do not need to update the module when the popup changes.

---

## Before you start

You need from OneShell:

| Item | Example |
|------|---------|
| Account ID | `acer` |
| Secret Key | 64-character string (keep it private) |

Your Magento **product SKU must be the same as the product's Part Number in OneShell POS**.
If the SKUs differ, the check will say "not in stock".

---

## Install

### Option A — copy into `app/code` (simplest)

1. Download the release zip from [Releases](https://github.com/OneShellSolutions/MagentoStockCheck/releases) (or this repository).
2. Unzip into your Magento folder so the files are here:
   ```
   app/code/OneShell/StockCheck/
   ├── registration.php
   ├── composer.json
   ├── etc/ ...
   └── view/ ...
   ```
3. Run from the Magento root:
   ```bash
   php bin/magento module:enable OneShell_StockCheck
   php bin/magento setup:upgrade
   # production mode only:
   php bin/magento setup:di:compile
   php bin/magento setup:static-content:deploy -f
   php bin/magento cache:flush
   ```

### Option B — Composer

Add the repository and require the package:

```bash
composer config repositories.oneshell-stock-check vcs https://github.com/OneShellSolutions/MagentoStockCheck
composer require oneshell/module-stock-check:^1.0
php bin/magento module:enable OneShell_StockCheck
php bin/magento setup:upgrade
```

(Then the same `di:compile`, `static-content:deploy` and `cache:flush` steps as above in production mode.)

---

## Configure

Magento admin → **Stores → Configuration → OneShell → Stock Check**

| Field | What to enter |
|-------|---------------|
| Enable | Yes |
| Account ID | From OneShell |
| Secret Key | From OneShell |
| OneShell API URL | Leave `https://api.oneshell.in` (testing: `https://apiqa.oneshell.in`) |
| Button Text | Default "Check availability" |
| Popup Link Life (minutes) | Default 30 (5 – 60) |

Save, then flush the cache: `php bin/magento cache:flush`.

The button appears on every product page under the Add to Cart area once Enable is Yes **and** both Account ID and Secret Key are set.

---

## Check it works

1. Open any product page that is sold in your OneShell stores.
2. Click **Check availability**.
3. Enter a pincode where you have a store, e.g. `560034`.
4. You should see the store name, address and phone of each store that has stock.

Quick server check (replace `123` with a real product ID):

```bash
curl -s "https://your-shop.example/oneshellstock/link/index?product=123"
# {"url":"https://api.oneshell.in/v1/vendor/stockcheck/popup?account=...&sku=...&expires=...&sig=..."}
```

Open that `url` in a browser — the OneShell popup should load.

---

## Troubleshooting

| What you see | Why / fix |
|--------------|-----------|
| No button on the product page | Module disabled, or Account ID / Secret Key empty. Check config, then `cache:flush`. If you use a custom theme without the `product.info.main` container, move the block `oneshell.stockcheck` in your theme layout. |
| "This link has expired" | Popup was open longer than the link life. Close and click the button again. Also check the Magento server clock is correct (NTP). If it happens every time, the Account ID or Secret Key is wrong. |
| "No store near … has this product" | No store in that city has stock, or the Magento SKU is not the same as the OneShell Part Number. |
| Popup is blank | Your Content Security Policy blocks the iframe. The module allows `https://api.oneshell.in` in `frame-src` (`etc/csp_whitelist.xml`); if you use another CSP tool, allow that host too. |
| "Too many checks" | More than 30 checks a minute from one shopper. Wait a minute. |

---

## Good to know

- **Which stores are "near"**: OneShell matches the pincode to its city and lists stores in that city with at least 1 unit in stock.
- **Configurable products**: the check uses the SKU of the product page itself. If stock in OneShell is kept per variant, tell OneShell — variant support can be added.
- **Privacy**: the pincode is sent only to OneShell to find stores. No shopper name, email or cart data is sent.

---

## Files

| Path | Purpose |
|------|---------|
| `etc/adminhtml/system.xml` | Admin settings screen |
| `Model/Config.php` | Reads settings, decrypts the Secret Key |
| `Model/Signer.php` | Signs popup links (HMAC-SHA256) |
| `Controller/Link/Index.php` | Returns a fresh signed link for a product |
| `Block/StockCheck.php`, `view/frontend/templates/button.phtml` | The button |
| `view/frontend/web/js/stock-check.js` | Opens the popup in a Magento modal |
| `etc/csp_whitelist.xml` | Allows the OneShell popup iframe |

## Developer tests

Unit tests run without a Magento install:

```bash
docker run --rm -v "$PWD":/app -w /app php:8.3-cli sh -c \
  "curl -sSLo /tmp/phpunit.phar https://phar.phpunit.de/phpunit-10.phar && php /tmp/phpunit.phar"
```

`Test/Unit/SignerTest.php` checks the same signing test vector as OneShell's server, so both sides always agree.

---

## For the OneShell team

Server side lives in **VendorIntegrationService** (`vendor/stockcheck/`):

- `GET  /v1/vendor/stockcheck/popup` — the hosted popup page
- `POST /v1/vendor/stockcheck/availability` — checks the signature, then live stock (pincode → city → stores with ledger qty ≥ 1)

**Add a customer account**

1. Make a secret: `openssl rand -hex 32`
2. Add it to the `STOCKCHECK_ACCOUNTS` env var of VendorIntegrationService (k8s secret, never in git), format:
   `accountId:secret,otherAccount:otherSecret`
3. Restart VendorIntegrationService.
4. Send the customer their Account ID and Secret Key over a private channel.
