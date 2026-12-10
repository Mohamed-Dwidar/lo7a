# Project Progress

> Loaded into every session: keep it under ~80 lines, one line per point. Rules: `01`. Tables / flows: `02`. Views / JS: `03`. Module decisions + dependencies map: `04` (in `docs/context/`).
> Full text of the older status, known issues and log entries: `docs/archive/progress-log.md` (search it, don't read it whole).

## Current status
- **Done:** accounts (students by mobile number, admins, roles), pricing / zones / pickup points / settings back office, referrals, coupons, orders (student + admin side), admin students screens.
- **Students:** New order (uploads, quote, coupon), My orders, order page, profile, address, My referrals; own theme, no admin shell.
- **Admin:** orders list + order page (status, payment, refund, delivery, pages, ZIP), students, referrers / payouts, coupons, prices, order files purge.
- **Language:** English UI, Arabic texts ready but no switcher; one lang file per section since 2026-12-10.
- **Tests:** 157 pass (full suite, 2026-12-10). **Local DB:** all migrations ran, seeded (referral settings off).
- **Hidden on purpose:** minimum order and free delivery settings (`settingmodule.features.order_limits` = false, see `04` SettingModule).

## Next up
- Balance usage on orders (setting `balance_usable_on_orders`, default off; no logic yet).
- Admin creates an order for a student: deferred (user). Open: optional email, page-count override, no lead time, initial status, paid at creation, manual discount, saving the address, student cancel rule.
- Ratings, content, landing page (`/` is still Laravel's welcome view); `account.dashboard` still redirects to the profile (could go to My orders).

## Known issues
- **Production setup:** real mail server (`MAIL_MAILER=log` now; set-password link lasts 60 min); cron for `schedule:run`; PHP `zip` extension; `upload_max_filesize` / `post_max_size` ≥ `max_file_size_mb`.
- **Old databases:** migrations were merged on 2026-12-09, so rebuild (`migrate:fresh --seed`), don't migrate. Rows from before 2026-12-13 hold UTC times.
- **Old rows:** some addresses have `zone_id` null until saved again; orders with an unproven discount rule have `discount_type` null (a page fix keeps the amount).
- The seeded extra "Foam board mounting" has price 0: set it on the Extras screen.
- Flaky test: `PaperPricingTest::test_price_matrix_save_where_empty_means_not_available` (`assertDontSee('A9')` can match the CSRF token; rerun it).
- Not tried: real phone uploads, big ZIPs, owner-only PDFs from real apps, two parallel MySQL coupon redeems, Arabic dates / plurals on a page.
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
- **AdminModule:** should the `admins` permission open the Admins screen for sub-admins; admin "my profile / change password" page.
- **PickupPointModule:** maps (lat / lng are stored); maybe show `notes` to students; drag and drop on a real device.
- **ExtraModule:** drop the "Applies to" column? (asked the user, no answer yet).
- **ZoneModule:** maybe per-zone fees (the column is per zone already).
- **SettingModule:** contact page.
- **ReferralModule:** balance usage; maybe cancel / adjust an approved reward, partial payouts, "has balance" counter on the dashboard.
- **CouponModule:** later: coupons for one student / college; a DataTables list of uses.
- **OrderModule:** balance usage; maybe a cancel reason the student sees; hide "Check pages" too? (asked, no answer yet).
- **UserModule, PaperModule, architecture:** none.

## Session log
> Last 5 entries, 2 lines each. The four older ones are already in the archive in full.

- **2026-12-10 — Less context per session:** docs split (`04-decisions.md`, `archive/progress-log.md`), shorter `progress.md`, new `CLAUDE.md` rules.
  `messages.php` → one lang file per section (en + ar), every `__()` call and the JS texts updated; texts unchanged; 157 pass. Commit: pending
- **2026-12-10 — UI tweaks (admin + student):** darker green badges, "My orders" in the account menu, Student column first, text sizes, muted zeros.
  Affects LayoutModule, OrderModule, StudentModule views. Commit: f154b4b
- **2026-12-10 — Admin students screens:** list, add / edit, student page, reset link, guarded delete; `StudentsAdminTest` (9).
  Affects StudentModule, `AuthService`, the orders table partial, sidebar. Commit: f154b4b
- **2026-12-17 (dated ahead) — Admin orders list polish:** Active / Today tabs with counts, late rows, clickable rows.
  Affects OrderModule, `datatables.js`, `custom.css`. Commit: 23aa4ed
- **2026-12-17 (dated ahead) — New logo files:** shared `partials.logo`, horizontal on the admin side.
  Affects LayoutModule, AdminModule dashboard. Commit: 84de16c
