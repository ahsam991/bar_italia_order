# Test Report — Bar Italia Order App (13 Dec 2026)

Tested locally with PHP 8.3 built-in server + SQLite (same code paths;
Hostinger runs MySQL — the installer creates identical tables there).
**31 automated checks passed, 0 failed.**

## Menu extraction
- Read both menu photos at full resolution (quadrant crops checked item by item).
- **15 categories, 156 orderable items** — sizes are separate buttons
  (e.g. Espresso Regular £3.00 / Large £4.20; Prosecco 125ml £9.50 / Bottle £44.00;
  Cannoli Small £3.80 / Large £4.80).
- Full list in `MENU-EXTRACTED.md` for Md to check against the photos.
- Note: "Extra Toppings — from £3.20" is priced £3.20 with a note prompt;
  "Mixers £1.50", coffee extras (honey/syrup/decaf/alt-milk) and panini add-ons are orderable items.

## Checks passed
1. Installer creates 6 tables, seeds 156 items / 15 categories, users ADMIN + MD-001.
2. Staff login with User ID only; new User ID auto-creates staff account.
3. Admin wrong PIN blocked (403); correct PIN logs in.
4. Place order Table 12, 3 guests: 2× Espresso + Margherita + Tiramisù = **£29.70** ✓
5. Same table again → open-order warning (409) with existing order details.
6. Add items to open order: + Cappuccino = **£33.50** ✓
7. Empty table number rejected; fake/unavailable item rejected (server-side prices).
8. Status flow New → Preparing → Served → Paid.
9. Live board, History search by item (finds Table 12 / MD-001), order detail + timeline,
   print receipt view, staff "My work today".
10. Admin dashboard (156 items, stats), CSV export contains the order,
    menu price edit, deactivate staff → that ID is blocked at login.
11. Staff cannot call admin actions (403).
12. Static/PWA files serve 200; all PHP files pass `php -l`; JS passes `node --check`.
13. Fresh-copy retest after a bug fix (Live page date query) — all 31 green.

## Honest limits
- **Live Hostinger/MySQL deploy not tested by Muse** — Md does the upload + `.env` + install steps;
  the installer is the same one tested locally and is safe to re-run.
- No screenshot QA (no headless browser in this environment); UI is phone-first CSS,
  please check on your phone after install and tell me any spacing issue.
- No push notifications / kitchen printer integration — Live board + print view + copy summary instead.
- Staff login is User-ID-only as requested (fast). Keep the link private;
  Admin is PIN-protected and IDs can be switched off.
