# Bar Italia — Fast Order Taking App (PHP + MySQL, Hostinger ready)

Phone-first order taking for Bar Italia Soho, built from Md's two menu photos.
**15 categories · 156 menu items** with exact names, variants (Regular/Large, 125ml/Bottle…) and prices.

## The idea
You don't memorise orders any more. On your phone you tap:
**Table Number → Guests → tap the items → Place order.**
Every order is saved in the database with **who took it (User ID), table, guests, items, total and time** — and you can track it live until it is Served and Paid.

## Login — just User ID
- Staff: type your **User ID only** (e.g. `MD-001`). No password.
  - First time with a new ID? Your account is created automatically — add your name once.
  - Every order shows `by MD-001`, so you always know who took it.
- Admin: User ID `ADMIN` + the PIN you set in `.env` (`ADMIN_PIN`).
  Admin can edit menu/prices, add or switch off staff IDs, see reports and export CSV.

> Keep the app link private: staff login is User-ID-only by design (fast, nothing to remember).
> Switch off any ID in Admin if someone leaves, and change `ADMIN_PIN` before go-live.

## Features
- **New Order** — big Table Number (quick chips T1–T20, Bar, Outside, Takeaway), Guests stepper,
  ★ Popular tab, category chips, instant search (latte / pizza / tiramisu…), tap-to-add with quantity badge.
- **Cart sheet** — quantity +/−, per-item note with quick chips (No sugar, Oat milk, Decaf, Gluten-free…),
  order note, ⚠ allergy note, live total, copy summary for WhatsApp.
- **Draft auto-save** — if the page refreshes or the phone locks, your half-finished order is restored.
- **Same table protection** — if the table already has an open order, the app asks:
  *Add items to that order* or *separate new order*. No duplicate confusion.
- **Live board** — all open orders oldest first, elapsed timer (red after 20 min),
  one-tap Preparing → Served → Paid, auto-refresh every 30 seconds.
- **History** — search by table / order code / item / User ID; filter Today / Yesterday / 7 days / All,
  status and person; totals for the filter.
- **Order page** — items, who took it, timeline of every change, edit table/guests/notes,
  add items, repeat order, copy summary, print receipt view.
- **Admin** — today's orders/sales/guests, sales by User ID, top items, CSV export for Excel,
  staff management, full menu editor (price, availability, ★ popular), add category,
  reset menu back to the photo menu.
- **Phone app feel** — Add to Home Screen (PWA manifest), stays logged in 30 days,
  prices are always checked on the server (a tampered phone price is rejected).

## Deploy on Hostinger (10 minutes)
Recommended: use a **subdomain** like `orders.yourdomain.com` so it never clashes with another site.

1. hPanel → **Domains → Subdomains** → create e.g. `orders` (skip if using a fresh domain).
2. hPanel → **Databases → MySQL Databases** → create a database + user,
   then **Add user to database → All Privileges**. Note the 3 values.
3. hPanel → **File Manager** → open the subdomain folder (or `public_html`)
   → upload **`bar-italia-order-app-hostinger.zip`** → **Extract** there → delete the zip.
   - Make sure files like `index.php`, `.env`, `.htaccess`, `app/`, `assets/` are directly in that folder
     (not inside an extra sub-folder). Turn on **Show hidden files** in File Manager settings to see `.env`.
4. Edit **`.env`** — only these lines:
   ```
   DB_HOST=localhost
   DB_DATABASE=your_database_name
   DB_USERNAME=your_database_user
   DB_PASSWORD=your_database_password
   ADMIN_PIN=choose-your-own-pin
   ```
5. Open `https://orders.yourdomain.com/install.php` → **Install now**.
   It creates the tables and loads the full 156-item menu. No phpMyAdmin import needed
   (`database/schema.sql` is included only if you prefer manual import).
6. Open the app → login `MD-001` → take a test order → check **Live**.
   Login `ADMIN` + your PIN to check Admin. Then delete `install.php` (optional, safer).
7. On your phone: open the link → Share/Menu → **Add to Home Screen**.

PHP 8.0+ (Hostinger default is fine). No Composer, no build step.

## Daily use (fast flow)
1. Guest sits → tap **T12** (or type table), set **Guests**.
2. Tap items (use ★ Popular or search). Tap again = quantity +1.
3. Tap the green bar → check items, add notes/allergy → **Place order ✓**.
4. **Live** tab: tap **Preparing / Served / Paid** as you go.
5. More items later? Live → **＋ Add items** on that table's order.

## Troubleshooting
- **500 error / install fails:** almost always `.env` database details.
  `DB_HOST` should be `localhost` on Hostinger; check database name/user/password exactly,
  and that the user was added to the database with All Privileges.
- **Menu empty:** run `install.php` once; or Admin → *Reset menu to the photo menu*.
- **Forgot Admin PIN:** edit `ADMIN_PIN` in `.env` in File Manager — that is the PIN.
- **Staff ID blocked:** Admin → Staff User IDs → Edit → tick Active → Save.
- **Prices changed:** Admin → Menu → search item → tap it → change price → Save.
  Old orders keep the price they were sold at.

## Files
```
index.php            app (New Order / Live / History / Order / Admin)
install.php          one-click installer (tables + menu + users)
.env                 YOUR database details + Admin PIN (edit this)
.htaccess            blocks .env / app / database / storage from the browser
app/bootstrap.php    env, database, session, helpers
app/actions.php      login, place order, status, admin, CSV export
app/installer.php    table creation + seeding
app/menu_data.php    the extracted Bar Italia menu (source of truth)
assets/app.css|js    phone UI
database/schema.sql  optional phpMyAdmin import (same tables + menu)
MENU-EXTRACTED.md    full extracted menu list to check against the photos
TEST-REPORT.md       what was tested
```
Database tables: `users`, `categories`, `menu_items`, `orders`, `order_items`, `order_events`.
