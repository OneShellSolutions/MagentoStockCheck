# Step-by-step setup

Two parts:

- **Part A** — for the website team (Acer dev team): install and switch on the add-on.
- **Part B** — for the OneShell team: create login details and support the customer.

Time needed for Part A: about 15–30 minutes.

---

## Part A — Website team (Magento)

### Step 1. Check what you need

- [ ] Magento 2.4.6 – 2.4.9, PHP 8.2 – 8.4
- [ ] SSH access to the Magento server and permission to run `php bin/magento`
- [ ] The add-on zip `OneShell_StockCheck-<version>.zip` (sent by OneShell)
- [ ] **Account ID** and **Secret Key** (sent by OneShell)
- [ ] Your Magento product **SKUs are the same as the Part Numbers in OneShell POS**

> Do the steps on your **staging** site first, then repeat on live.

### Step 2. Take a backup

```bash
cd /path/to/magento
php bin/magento maintenance:enable      # optional, live site only
```

Back up the code and database as you normally do.

### Step 3. Copy the add-on files

Unzip so the files end up in `app/code/OneShell/StockCheck`:

```bash
mkdir -p app/code/OneShell
unzip OneShell_StockCheck-<version>.zip -d app/code/OneShell/
ls app/code/OneShell/StockCheck/registration.php   # must exist
```

(If you use Composer instead, see "Option B — Composer" in [README.md](README.md).)

### Step 4. Turn on the add-on

```bash
php bin/magento module:enable OneShell_StockCheck
php bin/magento setup:upgrade
```

Production mode only:

```bash
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy -f
```

Then:

```bash
php bin/magento cache:flush
php bin/magento maintenance:disable     # if you enabled it in Step 2
```

Check it is enabled:

```bash
php bin/magento module:status OneShell_StockCheck
# OneShell_StockCheck : Module is enabled
```

### Step 5. Enter your login details

1. Magento admin → **Stores → Configuration → OneShell → Stock Check**.
2. Fill in:

   | Field | Value |
   |-------|-------|
   | Enable | **Yes** |
   | Account ID | from OneShell |
   | Secret Key | from OneShell |
   | OneShell API URL | Staging: `https://apiqa.oneshell.in` · Live: `https://api.oneshell.in` |
   | Button Text | leave "Check availability" (or your own text) |
   | Popup Link Life (minutes) | leave 30 |

3. Click **Save Config**.
4. Flush cache: `php bin/magento cache:flush`.

> Staging and live use **different** Secret Keys. Use the one OneShell gave for that site.

### Step 6. Test it

1. Open a product page that your stores sell.
2. You should see the **Check availability** button below Add to Cart.
3. Click it → a popup opens.
4. Type a pincode where you have a store → click **Check**.
5. You should see "In stock at N stores near …" and the store list.

Server check (use a real product ID from admin → Catalog → Products):

```bash
curl -s "https://<your-site>/oneshellstock/link/index?product=<product-id>"
```

Good answer: `{"url":"https://api.oneshell.in/v1/vendor/stockcheck/popup?account=...&sig=..."}`

| Answer | Meaning |
|--------|---------|
| `{"error":"Stock check is not enabled."}` | Enable is No, or Account ID / Secret Key empty. Go back to Step 5. |
| `{"error":"Product not found."}` | Wrong product ID, or the product is disabled / not on this website. |

### Step 7. Go live

When staging works:

1. Repeat Steps 2–5 on the live site, with API URL `https://api.oneshell.in` and the **live** Secret Key.
2. Repeat Step 6 on the live site.
3. Tell OneShell it is live.

### If something is wrong

See **Troubleshooting** in [README.md](README.md#troubleshooting). Most common:

- **No button** → Step 5 not saved, or cache not flushed.
- **"This link has expired" every time** → wrong Secret Key for this site (staging vs live), or server clock wrong.
- **"No store near … has this product"** → no stock in that city, or SKU ≠ OneShell Part Number.

To switch the add-on off at any time: set **Enable = No** and flush cache. To remove it:

```bash
php bin/magento module:disable OneShell_StockCheck
rm -rf app/code/OneShell/StockCheck
php bin/magento setup:upgrade && php bin/magento cache:flush
```

---

## Part B — OneShell team

### B1. Create the customer's login details

1. Make one secret per environment:
   ```bash
   openssl rand -hex 32    # staging (QA)
   openssl rand -hex 32    # live (prod)
   ```
2. Add `accountId:secret` to secret `vendor-stockcheck` (namespace `default`) on QA and prod, and restart VendorIntegrationService.
   Commands: `SetupRelated/cluster_setup/secrets-notes/vendor-stockcheck.md`.
   Several customers: `acer:<secret>,othershop:<secret>`.
3. Check the pod log says `Stock check: N account(s) configured`.

### B2. Check the server answers

```bash
ACC=acer; SECRET=<secret>; SKU=<real part number>; EXP=$(( $(date +%s) + 600 ))
SIG=$(printf "%s\n%s\n%s" "$ACC" "$SKU" "$EXP" | openssl dgst -sha256 -hmac "$SECRET" | awk '{print $2}')
curl -s -X POST https://api.oneshell.in/v1/vendor/stockcheck/availability \
  -H 'Content-Type: application/json' \
  -d "{\"account\":\"$ACC\",\"sku\":\"$SKU\",\"expires\":$EXP,\"sig\":\"$SIG\",\"pincode\":\"<pincode>\"}"
```

- `200` with `stores` → OK. `401` → wrong secret / account. `400` → bad pincode.

### B3. Send to the customer

- The zip from the latest release: https://github.com/OneShellSolutions/MagentoStockCheck/releases
- This file (`STEPS.md`).
- Account ID + staging Secret Key + live Secret Key — over a **private channel** (not plain email, not in a ticket).

### B4. Make a new version (when the module changes)

1. Bump `version` in `composer.json`.
2. Commit and push to `main`.
3. Make the release zip and publish it:
   ```bash
   V=1.0.1
   git archive --format=zip --prefix=StockCheck/ -o OneShell_StockCheck-$V.zip HEAD \
     ':!docs' ':!Test' ':!phpunit.xml.dist' ':!.gitignore'
   gh release create v$V OneShell_StockCheck-$V.zip --title "v$V" --notes "What changed"
   ```

Popup page or stock lookup changes do **not** need a new module version — they live in VendorIntegrationService.
