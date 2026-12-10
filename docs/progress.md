# Project Progress

> Loaded into every session: keep it under ~80 lines, one line per point. Rules: `01`. Tables / flows: `02`. Views / JS: `03`. Module decisions + dependencies map: `04` (in `docs/context/`).
> Full text of the older status, known issues and log entries: `docs/archive/progress-log.md` (search it, don't read it whole).

## Current status
- **Working on:** nothing open. The log entries marked pending (alerts, dashboard, ledger, switches, My account) are not committed yet.
- **Done:** accounts (students by mobile number, admins, roles), pricing / zones / pickup points / settings back office, referrals, coupons, orders (student + admin side), admin students screens, live new-order alerts, admin dashboard, payments ledger.
- **Students:** New order (uploads, quote, coupon), My orders, order page, profile, address, My referrals; own theme, no admin shell.
- **Admin:** dashboard, My account (profile, password, alerts), new-order alerts (sound, desktop, badge), orders list + order page (status, payment, refund, delivery, pages, ZIP), students, referrers / payouts, coupons, prices, order files purge.
- **Language:** English UI, Arabic texts ready but no switcher; one lang file per section since 2026-12-10.
- **Tests:** 157 pass (full suite, 2026-12-10) + `DashboardTest` (4) + 2 ledger tests + `AdminAccountTest` (4); the full suite was not rerun since, only the related files. **Local DB:** all migrations ran, seeded (referral settings off).
- **Hidden on purpose:** minimum order and free delivery settings (`settingmodule.features.order_limits` = false, see `04` SettingModule).

## Next up
- Balance usage on orders (setting `balance_usable_on_orders`, default off; no logic yet).
- Admin creates an order for a student: deferred (user). Open: optional email, page-count override, no lead time, initial status, paid at creation, manual discount, saving the address, student cancel rule.
- Ratings, content, landing page (`/` is still Laravel's welcome view); `account.dashboard` still redirects to the profile (could go to My orders).

## Known issues
- **Production setup:** real mail server (`MAIL_MAILER=log` now; set-password link lasts 60 min); cron for `schedule:run`; PHP `zip` extension; `upload_max_filesize` / `post_max_size` ≥ `max_file_size_mb`.
- **Old databases:** migrations were merged on 2026-12-09, so rebuild (`migrate:fresh --seed`), don't migrate. Rows from before 2026-12-13 hold UTC times.
- **Server, next deploy:** run the new migrations with the code (`2026_12_17_000004` adds `admins.alert_*`), and `2026_12_17_000003_create_order_payments_table` soon: an order paid before `paid_at` existed gets its payment row at `updated_at`, so any edit before the migration moves that day (local: LO-1002 counts on 2026-12-10).
- `ordermodule::admin.orders.partials.alert-menu` is unused since the switches left the account menu: asked to delete it, no answer yet.
- **Old rows:** some addresses have `zone_id` null until saved again; orders with an unproven discount rule have `discount_type` null (a page fix keeps the amount).
- The seeded extra "Foam board mounting" has price 0: set it on the Extras screen.
- Flaky test: `PaperPricingTest::test_price_matrix_save_where_empty_means_not_available` (`assertDontSee('A9')` can match the CSRF token; rerun it).
- Not tried: real phone uploads, big ZIPs, owner-only PDFs from real apps, two parallel MySQL coupon redeems, Arabic dates / plurals on a page.
- New-order alerts: the switches, banner and permission states were checked in Chrome; a real new order (message + sound + desktop notification) not yet, nor Safari / Firefox. Desktop alerts need HTTPS and don't work on phones.
- An unpaid not collected order is in neither "Expected" nor "Due" (the user's rule; told, no answer). The admin student page's Due is wider on purpose (`04` DashboardModule).
- The alert sound is a generated `.wav` (no mp3 encoder here); to use an mp3, put the file in `public/assets/sounds` and change `alert-script.blade.php`.
- Never seen in a browser: "My referrals", referrer / payouts lists, coupon page with uses, locked coupon form, types / sizes / extras / zones lists with rows.
- PDFs encrypted with a certificate are refused like password ones.
- Browsers before 2023: no `:has()` (admin order cards inside one card) and no `color-mix()` (plain status badges).
- Yellow badges (`.bg-light-warning`) are pale; offered to darken them, no answer yet.
- `ti-discount-check` isn't in the local tabler font (applied coupon on New order shows no icon).
- Pickup points list: the Notes header uses `class="text-wrap"`, `datatables.js` reads `data-class`; the cells probably don't wrap.
- Admin pages log `feather is not defined` (template script order); not investigated.
- Logo files are ~400 KB each; `favicon.png` is still the old one.
- DataTables is 2.0.0: its empty-table bug is patched in `datatables.js` (`emptyMessage()`); an upgrade makes that unnecessary.
- `UploaderHelper` needs `intervention/image` (not installed).
- Unused, delete once confirmed: `layoutmodule::account/main` + `account/sidebar` (+ lang `account.dashboard / welcome / placeholder`); `app/Helpers/GeneralHelper.php` (other project, its `messages.*` keys never existed); migration `2026_12_08_000001` + its test.
- Migrations that ran keep old comments (the old `Student` class name, `messages.order_statuses`).

## Pending per module
- **LayoutModule:** language switcher + locale middleware; ~100 missing rules in `lang/ar/validation.php`; gallery / images-input partials; template dark mode / sidebar settings; check on real devices.
- **StudentModule:** own reset-password email (translatable); email verification (not requested); several addresses per student.
- **AdminModule:** should the `admins` permission open the Admins screen for sub-admins.
- **PickupPointModule:** maps (lat / lng are stored); maybe show `notes` to students; drag and drop on a real device.
- **ExtraModule:** drop the "Applies to" column? (asked the user, no answer yet).
- **ZoneModule:** maybe per-zone fees (the column is per zone already).
- **SettingModule:** contact page.
- **ReferralModule:** balance usage; maybe cancel / adjust an approved reward, partial payouts (the dashboard shows the total of the balances).
- **CouponModule:** later: coupons for one student / college; a DataTables list of uses.
- **OrderModule:** balance usage; maybe a cancel reason the student sees; hide "Check pages" too? (asked, no answer yet).
- **DashboardModule:** the Collected card has no link (no page lists payments and refunds); maybe add one. Hourly chart for today: skipped.
- **UserModule, PaperModule, architecture:** none.

## Session log
> Last 5 entries, 2 lines each. Older ones are in the archive in full.

- **2026-12-11 — Admin My account + alert controls:** `admin.account` (profile, password, alerts), alert preferences per admin in the DB, switches only on that page (not in the header or its menu), banner only when this browser needs an action (a plain reload doesn't show it); account menu = My account + Log out, tighter rows.
  Affects AdminModule, LayoutModule (`header`, `main` `banner` section, `admin.main`), OrderModule (`alert-*` partials), `order-alerts.js`, `custom.css`. Commit: pending
- **2026-12-11 — Alert switches + Next 12 hours:** sound / desktop icon switches with clear states, always visible (the desktop one was hidden once the browser had an answer); "Next 12 hours" replaces "Upcoming today".
  Affects `order-alerts.js`, `alert-buttons`, `custom.css`, OrderModule (`next12h` filter, stats), DashboardModule. Commit: pending
- **2026-12-10 — Dashboard layout:** Now first (Operations / Money), clickable cards with info tooltips, no charts for today, Late / Upcoming lists apart; checked at 375 / 768 / 1024 / 1440.
  Affects DashboardModule, OrderModule (`late` filter, stats), `datatables.js` (`data-url-filters`), students + referrers lists. Commit: pending
- **2026-12-10 — Payments ledger + Due fix:** table `order_payments` (backfilled), Collected from the ledger, Due includes delivered unpaid orders, ledger rows in the Payment card.
  Affects OrderModule (`setPaidAmount()`, `whereDue()`, stats), dashboard numbers. Commit: pending
- **2026-12-10 — Orders phase C:** live new-order alerts (`admin.orders.poll`, `order-alerts.js`) and the admin dashboard (new DashboardModule).
  Affects OrderModule (`OrderStatsService`), LayoutModule (header, sidebar badge), AdminModule (placeholder removed), StudentModule, ReferralModule. Commit: pending
