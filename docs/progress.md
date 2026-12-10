# Project Progress

> Loaded into every session via CLAUDE.md. Keep it short and current; edit module sections in place.
> Rules: `docs/context/01-overview.md`. Tables / flows: `02`. Views / partials / JS: `03`. Don't repeat them here.
> Session log: last 10 entries only (git has the rest).

---

## Current status
- **Working on:** Foundation, student account, the pricing / settings back office, the referral program, coupons and **orders (student + admin side)** are done:
  - admin look (DESIGN) and code patterns (STRUCTURE); accounts (UserModule shared + StudentModule + AdminModule), roles / permissions
  - student theme: own layouts `student.main` (top navbar) / `student.auth`, engineering-paper grid, sharp corners
  - students: register, **login by mobile number**, My profile, edit profile, password, default address (now with a **zone** select)
  - pricing back office (2026-12-10): PaperModule (types, sizes, price matrix), ExtraModule (paid extras), ZoneModule (delivery zones), SettingModule (super-admin settings), pickup point `delivery_fee`; sidebar group "Pricing & settings"
  - referrals (2026-12-11): ReferralModule (`referral_rewards`, `referral_payouts`, `students.first_order_id`), `ReferralService` order hooks (tested without orders), admin Referrers / referrer page / payout popup / Payouts log / Referral settings (`can:referrals`, sidebar group "Referrals"), student "My referrals" (`account.referrals.index`, in the account menu)
  - coupons (2026-12-12): CouponModule (`coupons`, `coupon_usages`), `CouponService` order hooks `check()` / `redeem()` / `releaseForOrder()` (tested without orders), admin list / coupon page / popup form with Generate (5 characters; the code input takes no spaces) (`can:coupons`, sidebar group "Discounts")
  - orders phase A (2026-12-13): OrderModule (`orders`, `order_files`, `order_extras`, `order_status_logs`, `order_uploads` + FKs `students.first_order_id` / `referral_rewards.order_id` / `coupon_usages.order_id` → `orders`), private-disk uploads with a server page count (`PdfPageCounter`: pdfinfo → light parser → smalot/pdfparser), pdf.js in the browser, `OrderPricingService` (quote = place), `OrderService::place()` / `cancel()` wired to the coupon + referral hooks, student New order / My orders / order page, hourly `orders:clean-uploads`, setting `min_lead_hours`
  - orders follow-ups (2026-12-14): `order_statuses` table (key, color, icon, student_step, is_final; `orders.order_status_id`, log status ids), one shared colored status badge + colored tracker, owner-password-only PDFs accepted (`PdfStandardSecurity`), student file downloads, compact upload box, one-row file specs from 768px, My orders cards without file names
  - student order pages polish (2026-12-15 / 16, current state): human dates (`Str::date*`) + plurals everywhere; navbar active states; New order: 24/7 delivery slots (48 half hours, nearest allowed one preselected), summary = selections, totals (one Delivery line + "includes … handling", "Discount" + source), coupon, Confirm disabled until complete; B&W | Color buttons, per-file calc row, pickup fees / Free, no recent orders panel. Order page: status badge in the title, light summary card (date / delivery / total / payment + green "Pay now" → `#payment` with a 2s flash), soft payment badges (Paid green, cash "Pay on delivery" grey, InstaPay / wallet "Unpaid" amber), payment instructions only while payable (hidden for not collected / cancelled), WhatsApp "Contact us" in the not collected / cancelled message and "Send screenshot" in the payment box. My orders: Track (in progress) / View (final), 2-row card headers of equal height with a badge-sized "Contact us" on not collected cards, 12 per page
  - orders phase B, admin side (2026-12-17): orders list (tabs Active (default) / Today / All / statuses with counts, late orders in red, clickable rows, filters), order page (status, cancel, payment, delivery, notes, printed switches, page fixes with recalculation, ZIP, timeline), referral approval, super-admin Order files purge
  - admin students (2026-12-10, `can:students`): list with filters, add / edit popup (a new student gets a "Set your password" email), student page (totals, address, referrals, orders, coupons), active switch, reset link, guarded delete; sidebar group "Orders"
  - new logo files (2026-12-17): default on student pages, horizontal on the admin side
  - responsive layout, English UI (Arabic ready as a later second locale), context docs, toasts top right

  157 feature tests pass (148 before the admin students screens). Local DB: the 3 phase B migrations ran (rollback checked; order 16's coupon rule was backfilled). The admin order pages and popups were checked in headless Chrome at 375 / 768 / 1024 / 1440 on a separate temporary database and storage folder, removed afterwards (status, payment, page fixes, printed, ZIP, purge; no sideways page scroll, no console errors).

  Soft deletes: `students`, `pickup_points`, `paper_types`, `paper_sizes`, `extras`, `zones`, `coupons`. Every migration so far ran on the local DB (seeded: prices, 51 zones, settings; referral settings off). Student order pages: checked in headless Chrome on 2026-12-15 / 16.

- **Next up:**
  - **balance usage on orders** (setting `balance_usable_on_orders`, default off; no logic yet)
  - ratings, content; landing page (`/` still shows Laravel's welcome view); `account.dashboard` still redirects to the profile (could go to My orders)
- **Hidden features (code + DB only, 2026-12-10):** settings `min_order_enabled`, `min_order_amount`, `free_delivery_enabled`, `free_delivery_threshold`. Never shown, saved from the screen or applied while `config('settingmodule.features.order_limits')` is false (`SettingService::minOrderAmount()` / `freeDeliveryThreshold()` return null). Free delivery, once enabled, removes ALL delivery fees of the order (zone / pickup point fee + extras' delivery fees), not the extras' prices.
- **Known issues:**
  - The emails (reset, "Set your password") need a real mail server in production: `.env` has `MAIL_MAILER=log`. The set-password link works for 60 minutes (`auth.passwords.users.expire`); after that the student uses "Forgot your password?".
  - Flaky test: `PaperPricingTest::test_price_matrix_save_where_empty_means_not_available` uses `assertDontSee('A9')`, which fails when the page's random CSRF token contains "A9" (seen once; passes on a rerun).
  - The logo files are ~400 KB each (could be compressed); `favicon.png` was not changed with the new logo. Exporting a logo with other margins needs new crop numbers in `.brand-logo` / `.brand-logo--h`.
  - Admin pages log `feather is not defined` in the console (template `script.js` runs before `feather.min.js`); not investigated.
  - Production (shared hosting): the hourly `orders:clean-uploads` needs the cron `* * * * * php artisan schedule:run`; PHP's `upload_max_filesize` / `post_max_size` must be at least the `max_file_size_mb` setting, else big uploads fail before Laravel (the screen shows "larger than … MB" for a 413).
  - `config/app.php` timezone is now `env('APP_TIMEZONE', 'Africa/Cairo')` (was UTC, 2026-12-13): delivery times / lead hours / coupon days are local. Rows written before that are stored as UTC times.
  - "Download all (ZIP)" needs PHP's `zip` extension on the server. A big order builds a ZIP as large as its files on the disk first (free space, time limit); not tried with real big files.
  - Discount rule backfill: an old order whose rule couldn't be proven has `discount_type` null; a page fix then keeps its discount amount.
  - The icon `ti-discount-check` (applied coupon on New order) isn't in the local tabler font: nothing shows there.
  - The pickup points list sets `class="text-wrap"` on its Notes header; `datatables.js` reads `data-class`, so the notes cells probably don't wrap.
  - Encrypted PDFs: only the standard security handler is read; a public-key (certificate) encrypted PDF is refused like a password one. Owner-only files were tested with PDFs built in the tests (RC4 / AES-128 / AES-256), not with files from real apps (Acrobat, Word export).
  - The admin order page's separate cards use CSS `:has()` (2023+ browsers); older ones show them inside one outer card.
  - `color-mix()` (status colors) needs a 2023+ browser; older ones show the badge without its soft background / dark text.
  - The Arabic date / plural lines (`ui.formats`, `*_count`) were not seen on a page (no Arabic locale yet). The New order selections build "Thu, 10 Dec" with `Intl` (`, ` separator also in Arabic).
  - Order pages were checked in headless Chrome only; a real phone upload (camera images, big PDFs, slow network) was not tried.
  - `app/Helpers/GeneralHelper.php` (unused, from another project) calls `__('messages.january')` etc., keys that don't exist.
  - The password reset email is Laravel's default (needs our own for Arabic later).
  - `UploaderHelper` needs `intervention/image` (not installed).
  - A stale comment that still names the old `Modules\UserModule\app\Models\Student` in the users migration (already ran, left as is).
  - `layoutmodule::account/main` + `account/sidebar` (and the `messages.account.dashboard / welcome / placeholder` keys) are no longer used since the student theme; delete them once confirmed.
  - `2026_12_08_000001_move_student_class_to_student_module` (data only) is a no-op on a fresh DB; kept with its test until the user says to delete it.
  - Migrations were merged / renamed on 2026-12-09: any DB that ran the old files must be rebuilt (`migrate:fresh --seed`), not migrated.
  - `public/assets/admin/js/plugins/dataTables.min.js` is DataTables 2.0.0: its empty-table bug is patched around in `datatables.js` (`emptyMessage()`); an upgrade to 2.0.x+ would make that unnecessary.
  - The new admin lists (types, sizes, extras, zones) and the `data-fit` / row menu changes were not screenshotted with real rows (only the matrix, settings, address and an empty zones list were).
  - Existing student addresses got `zone_id = null` (the old free-text `area` was dropped); the student picks a zone the next time they save the address.
  - The seeded extra "Foam board mounting" has price 0: set its price on the Extras screen.
  - The referral pages: the forms (payout popup, referral settings) were checked in headless Chrome at 375 / 768 / 1024 on 2026-12-11; the student "My referrals" page and the admin referrer / payouts lists were not.
  - Coupon redeem under real concurrency: the lock (`findByCodeLocked()`, `SELECT … FOR UPDATE`) is only checked by a mock in the tests (SQLite has no row locks); not tried with two parallel MySQL requests. The coupon page with uses and the locked edit form were not screenshotted (tests only).

---

## Modules

### Architecture (cross-cutting)
- **Last updated:** 2026-12-10
- **Status:** Modules, layering, the lang layout and the context docs are in place. Shared list code (2026-12-10): `App\Repositories\Concerns\SortOrderQueries` + `App\Services\Concerns\ReordersRows` (drag and drop order, used by every sortable list incl. pickup points), `App\Http\Requests\RowActiveRequest` / `ReorderRequest` (new lists), `Str::money()`.
- **Decisions:** Strict layering (user). Repositories have no interfaces yet.
- **Pending:** none.

### LayoutModule
- **Last updated:** 2026-12-17
- **Status:** Done:
  - 2026-12-10 (admin students): sidebar item "Students" in the "Orders" group (`@canany(['orders', 'students'])`, icon `ph-student`); optional `title_extra` in the admin layout; `.page-actions__danger`; lists without rows show only their message (`.dt-no-rows`); one title spacing on phones; CSS `.student-referrals`, `.order-overview--stats`
  - 2026-12-17: new transparent logo files: `logo.png` (student pages), `logo-h.png` horizontal (admin login, sidebar, dashboard); shared `partials.logo`, new crop numbers in `.brand-logo`
  - 2026-12-17: sidebar group "Orders", "Order files" under System; shared `partials.address`; CSS section "Orders, admin side"; file icons `ti-file-text`
  - 2026-12-15: `student.main`: "My orders" active on index / show only, "New order" active (`.st-nav__new.active`) on create, optional `title_extra` section in the h1; more space under the navbar (`.st-main` 2.25rem / phones 1.5rem); `choice-cards` option `aside`; `field` `rows` (textarea); CSS "Orders" additions (strip, picks, segmented color, side column, missing line)
  - 2026-12-14: `custom.css` `.btn-whatsapp` (deep WhatsApp green `#168a42`, white text; any WhatsApp link can use it; the referral "Share on WhatsApp" button still uses `btn-outline-dark`); "Orders" section: status colors from `--status-color` (badge / tracker / message), compact drop zone, one-row file specs, card foot, small download icon (opts out of the student theme's 44px button height)
  - 2026-12-13: the `student.main` "My orders" / "New order" links are live (OrderModule routes exist); student theme `.btn-outline-dark` hover / active = dark with white text (it was white on white); CSS section "Orders" in `custom.css`; page script `public/assets/js/orders.js` + local pdf.js (`public/assets/vendor/pdfjs`) are loaded by the New order page only
  - admin / guest (admin login) / popup layouts; student layouts `student.main` (account menu: Profile / My orders / Referrals / Password / Logout; "My orders" moved there from the navbar, user 2026-12-10) + `student.auth` (own "Student theme")
  - shared partials (new: `choice-cards`)
  - `custom.js` (popup, ajax forms, confirms, toggles, dynamic forms; toasts at the top end) and `datatables.js` (now also drag and drop row order: `data-reorder`, SortableJS 1.15.7 local copy)
  - brand recolour and the responsive layer
  - empty lists show their "no data" / "no matching results" text instead of "Loading..." (`emptyMessage()` in `datatables.js`, works around DataTables 2.0.0, 2026-12-10)
  - `th[data-fit]` in `datatables.js` (2026-12-10): Active / status and actions columns of every list are as narrow as their content (user)
  - row "⋮" menu items: 6px top / bottom padding (`.row-menu`), 40px min height on touch screens (user)
  - forms (user, 2026-12-11): every form follows the "Forms" rule of `01-overview` (rows by meaning, `wrapperClass`); select labels are never auto-capitalised (`field` / `filter-options` `humanize` off by default)
  - no number input is full width (user, 2026-12-11): every `field` of `type => number` is `.field-number` (max 220px), with a unit addon from `'money' => true` (EGP) or `'addon'` (`messages.ui.units.percent` / `mb` / `mm`): prices, delivery fees, discounts / percents, max file size, paper mm sizes, lat / lng, the payout amount; settings use `'money'` / `'unit'` in `DEFINITIONS`
  - admin sidebar group "Discounts" with Coupons (`@can('coupons')`, 2026-12-12); `custom.js` `[data-generate-code="#input"]` (random chars without look-alikes, `data-length`, default 8; the coupon form uses 5, 2026-12-12); `input[data-no-spaces]` (coupon code: spaces can't be typed or pasted)
  - admin sidebar group "Referrals" (`@can('referrals')`, 2026-12-11); student account menu item "Referrals" (`Route::has('account.referrals.index')`); `menu-item` `active` takes an array
  - admin sidebar group "Pricing & settings" (2026-12-10): Paper types, Sizes, Price matrix, Extras (`@can('pricing')`), Zones (`@can('zones')`), Pickup points (`@can('pickup_points')`), Settings (`@role('super-admin')`); CSS `.price-matrix*`, `.settings-group*`
- **Decisions:**
  - Admin keeps the template shell (`main` + sidebar). Students have their own look (user): top navbar, no sidebar, grid-paper background, sharp corners; the template's `script.js` / `theme.js` are not loaded there.
  - i18next / multi-lang.js are not loaded (texts come from the Laravel lang files).
- **Pending:**
  - Language switcher + locale middleware (when Arabic is wanted).
  - Fill the ~100 missing rules of `lang/ar/validation.php`.
  - Port `partials/gallery` / `images-input` with the first upload screen.
  - Wire the template's dark mode / sidebar settings.
  - Check the responsive layer on real devices (student pages were checked in headless Chrome only).

### UserModule (shared account code)
- **Last updated:** 2026-12-09
- **Status:** Done: `users` (login only), `User`, `Userable`, `HasUserAccount`, `AuthService` (`login()` by email for admins, `loginFound()` for a user the caller found, e.g. students by phone; `sendResetLink()` with an optional own notification, 2026-12-10), `UserService`. No pages.
- **Decisions:**
  - `HasUserAccount` deletes the `users` row only on a force delete; a soft-deleted userable keeps it (login refused, no reset link).
  - UserModule imports no userable module (user): no `isAdmin()` / `isStudent()`; callers use `hasUserableType(X::class)`.
  - `userable_type` / `userable_id` are not fillable; they are set only through `$userable->user()->create()`.
  - The default `0001_01_01_000000` migration keeps only `password_reset_tokens` + `sessions`.
- **Pending:** none.

### StudentModule
- **Last updated:** 2026-12-10 (admin side)
- **Status:** Done:
  - admin side (2026-12-10; flows in `02`): `StudentAdminService`, `admin.students.*` (`can:students`), `StudentAdminRequest` (reuses `StudentProfileRules`), `SetPasswordNotification`; `StudentsAdminTest` (9)
  - 2026-12-13: `students.first_order_id` now has a FK → `orders` (null on delete, migration in OrderModule); the default address prefills the New order address (an order keeps its own copy, the default address is not changed); `account.dashboard` still redirects to My profile
  - register (name, mobile number, email, college cards, password, friend's code / `?ref=`), login by mobile number + password, password reset (by email), logout, `student` middleware
  - `/account` → profile (details, default address, referral code + link with copy, balance), edit profile, change password, default address
  - My profile's Invite friends panel links to "My referrals" (when the route exists); `students.first_order_id` is added and written by ReferralModule
  - FK `students.pickup_point_id`, `student_addresses` (`area` replaced by `zone_id` → `zones`, restrict on delete, 2026-12-10)
- **Decisions:**
  - Soft deleted (user): the row and its login stay, the mobile number / email stay taken, no login / reset; only a force delete removes the `users` row.
  - Split from UserModule (user). No department, no year (user; `academic_year` dropped 2026-12-09).
  - Mobile number (was "WhatsApp number", renamed by the user) = `students.phone`, Egyptian mobile `01[0125]` + 8 digits (spaces / dashes dropped), unique: it is the student login (user). The email stays for password reset.
  - College must be an active pickup point, on register and on the profile.
  - The address zone must be an active zone (`ZoneService::activeZoneIds()`); a deleted zone still shows on an old address (`withTrashed()`).
  - Admin side (2026-12-10): every order counts in "Orders" / "Total paid" (cancelled too); Due leaves cancelled orders out, refunds include them. Parts of the student page follow the other permissions: orders table `orders`, referral page link `referrals`, coupon links `coupons`. Delete only on the student page, soft, refused with any order / reward (either side) / payout / coupon use. The friend's code is set only when adding.
  - StudentModule reads `orders`, `coupon_usages` and the referral tables through the tables (`StudentRepository`), it never imports those modules; the orders table on the student page is the view `ordermodule::admin.orders.partials.table`.
  - One default address per student, enforced in `StudentAddressService`; the student pages edit only the default one. lat / lng are stored but not on the form yet (maps later).
  - My profile (user): on desktop Personal details | Invite friends side by side at the same height, then Default address | Balance (phones: details, address, invite, balance); Edit profile / Edit address buttons inside their panels; the address is a written block, not rows; saving the address returns to My profile; no Address link in the account menu.
- **Pending:**
  - Our own reset-password email (translatable).
  - Email verification (not requested yet).
  - Several addresses per student (only the default one has a page).

### AdminModule
- **Last updated:** 2026-12-10
- **Status:** Done: admin login, dashboard, Admins + Roles CRUD (super-admin only), permissions + super-admin seeders, `admin` middleware.
- **Decisions:** The Admins / Roles screens are super-admin only (user), so the `admins` permission isn't used yet. Permissions added: `pickup_points`, `zones` (2026-12-10).
- **Pending:**
  - Decide whether the `admins` permission should open the Admins screen for sub-admins.
  - Admin "my profile / change password" page.

### PickupPointModule
- **Last updated:** 2026-12-10
- **Status:** Done: `pickup_points` table (name, address, notes, lat / lng, `delivery_fee` (on the form + list, 2026-12-10), active, sort), model / repository / service, seeder (Alex Engineering, Arab Academy, Fine Arts, Pharos University), admin screen (list with search / status filters, active row toggle, drag and drop order, popup create / edit, delete with confirm).
- **Decisions:**
  - Admin-managed (user). No type, no spot details (user): every active point is offered to students (`activePoints()`). `notes` are admin-only for now.
  - Sort order is not on the form or list (user): set by dragging rows (`admin.pickup_points.reorder`, the dragged rows swap their own sort orders); a new point goes last; no hint text above the list (user).
  - Soft deleted (user). A point used by a student who isn't deleted can't be deleted (422, "deactivate it instead"); the check reads `students` through the table so the module doesn't import StudentModule. Students still see a deleted college (`withTrashed()`).
- **Pending:** maps (lat / lng are stored), choosing a point at order time, maybe showing `notes` to students.
  - Drag and drop order checked in headless Chrome (mouse at 1280, touch at 375), not on a real device.

### PaperModule (`can:pricing`)
- **Last updated:** 2026-12-10
- **Status:** Done: `paper_types` (name, active, sort), `paper_sizes` (name, width / height mm, active, sort), `paper_prices` (type × size, `price_bw` / `price_color`, unique pair); admin lists for types and sizes (search / status filter, row toggle, drag and drop order, popup create / edit, delete with confirm); one "Price matrix" page (menu label "Pricing"; rows = sizes, columns = types with B&W | Color inputs side by side, small centred inputs with an EGP addon (`messages.ui.currency`), every cell centred (user, 2026-12-10), one ajax save). Seeder: Plain, Semi-glossy, Glossy; A0–A4 with mm sizes; starting prices 100–500 by size + type place (`PaperPricesSeeder`, fills empty cells only; user, 2026-12-10).
- **Decisions:**
  - An empty price = that option is not available (user); a cell with both empty has no row. Every pair of the matrix is saved on submit (a missing pair is emptied); deleted / unknown ids are ignored.
  - The matrix shows inactive types / sizes (badge), not deleted ones.
  - Types / sizes soft deleted; one used in `paper_prices` can't be deleted (422, "deactivate it instead"). Sort order set by dragging (same as pickup points).
- **Pending:** none for orders (the order screen offers active types / sizes with a price since 2026-12-13).

### ExtraModule (`can:pricing` + super-admin)
- **Last updated:** 2026-12-10
- **Status:** Done: `extras` (name, price, delivery_fee, applies_to `file` / `order`, active, sort), admin list (search / applies-to / status filters, row toggle, drag and drop order), popup create / edit, delete. Seeder: "Foam board mounting" (file, price 0).
- **Decisions:**
  - `file`: price × boards of that file (pages × copies, every page is a board; 2026-12-13); `order`: price once per order. `delivery_fee` is added to the order's delivery fee ONCE if any line uses the extra (user).
  - Super-admin only (user): create, delete, edit name / applies_to / delivery_fee (routes `role:super-admin` for create / store / destroy). `pricing`: list + price / is_active only, enforced in `ExtraRequest` (rules limited to `ExtraService::editableFields()`) and `ExtraService::update()` (drops the other keys); the form shows the other fields as text.
  - Soft deleted, no delete guard yet (no orders).
  - The list shows the price with its unit ("40.00 EGP per file" / "per order", `messages.extras.price_per.*`) and the header "Delivery fee (per order)" (user). The Applies to column is still there (asked the user whether to drop it, no answer yet).
- **Pending:** a delete guard is not needed (orders keep `extra_id` null on delete + their own snapshot). Used by the order screen since 2026-12-13 (`ExtraService::activeExtras()`).

### ZoneModule (`can:zones`)
- **Last updated:** 2026-12-10
- **Status:** Done: `zones` (name, delivery_fee, active, sort), admin list (search / status, row toggle, drag and drop order), popup create / edit (name, active), delete; student address zone select.
- **Decisions:**
  - `delivery_fee` is hidden from every screen and JSON, also for super-admin (user). A new zone gets the setting `zone_delivery_fee`; changing that setting updates ALL zones (soft-deleted too) through `SettingService::set()` → `ZoneService::syncDeliveryFee()`. The zone forms never take it.
  - Soft deleted. A zone used by an address of a student who isn't deleted can't be deleted (422); the guard reads `student_addresses` + `students` through the tables (no StudentModule import).
  - Seeder (user, 2026-12-10): 51 Alexandria areas with the setting fee (`ZonesSeeder`, skips existing names); the list order = the seeder order (user placed Janaklis between Louran and Gleem; the user spells it "Janaklis").
- **Pending:** maybe per-zone fees later (the column is per zone already).

### SettingModule (super-admin)
- **Last updated:** 2026-12-11
- **Status:** Done: `settings` (key unique, value, type `string` / `number` / `boolean`), `SettingService` (`get()` cast by type with defaults, `set()`, cache `settingmodule.settings` cleared on save, `seedDefaults()`), one grouped page: Delivery (`zone_delivery_fee`), Uploads (`max_file_size_mb`), Contact (`whatsapp_number`), Payment (`instapay_number`, `instapay_name`, `wallet_number`). Seeder writes missing defaults only.
- **Decisions:**
  - The keys, types, groups, defaults and validation live in `SettingService::DEFINITIONS`; the page and `SettingRequest` are built from the visible ones.
  - Hidden features: see "Current status" (gated by `config('settingmodule.features.order_limits')`).
  - Pages (2026-12-11): a definition's `page` (`site` default / `referrals`) picks its screen; the referral keys live in `DEFINITIONS` but are edited on the Referral settings page (`can:referrals`), never on the site page. `nullable` definitions store empty as null (no cap / no minimum). The fields of both pages come from `settingmodule::admin.settings.partials.groups`.
- **Pending:** a contact page. Used by orders (2026-12-13): `max_file_size_mb`, `min_lead_hours` (new, group Delivery, default 3), InstaPay / wallet / WhatsApp on the order pages.

### ReferralModule (`can:referrals`)
- **Last updated:** 2026-12-11
- **Status:** Done:
  - `referral_rewards` (one per referee, `pending` / `approved` / `paid` / `cancelled`), `referral_payouts` (cash / instapay / wallet, paid by an admin), `students.first_order_id`
  - `ReferralService`: `refereeDiscount()`, `registerFirstOrder()`, `approveForOrder()`, `cancelForOrder()`, `payout()` (+ page data); balance changes inside a transaction with the student row locked
  - admin: Code owners list (= referrers; DataTables, "has balance" filter), referrer page (referees, rewards, payouts, "Pay out" popup with confirm), Payouts log (DataTables, method filter), Referral settings page
  - student: `account.referrals.index` (code + link, copy, WhatsApp share, how it works from the settings, referees with first name / date / status, rewards, payouts, balance)
  - tests: `ReferralsTest` (14)
- **Decisions:**
  - UI wording (user, 2026-12-11): "New student (signed up with a friend's code)" for the referee, "Code owner" for the referrer, "Friend's first order printing" for the base amount; used on the settings page, the student page and the admin screens (code / keys still say referee / referrer).
  - Settings in `SettingService` (page `referrals`), seeded off. Access: `can:referrals` (super-admin passes through `Gate::before`).
  - Both sides are a percent OR a fixed amount (user, 2026-12-11): `referee_discount_type` / `_value`, `referrer_reward_type` / `_value`; the old percent keys were migrated (type percent) and removed.
  - Referee discount: first order only, print subtotal only (no delivery), never with a coupon; percent capped by `referee_discount_max` (null = no cap, percent only); fixed never more than the print subtotal. Referrer reward: percent of the first order print subtotal before the referee discount, or a fixed amount; only if the subtotal reaches `referrer_min_order_amount` (null = any). The reward row keeps `type` + `rate`.
  - "First order" = `students.first_order_id`, set by `registerFirstOrder()` for every student (also below the minimum / without a referrer / program off).
  - A cancelled first order does NOT count (user, 2026-12-11): `cancelForOrder()` sets `first_order_id` back to null and deletes its pending reward (not marked `cancelled`), so the next order gets the discount and a new pending reward (the one-per-referee slot is free). An approved / paid reward is never touched (its order stays the first one). The `cancelled` status is no longer set by the code.
  - A soft-deleted referrer counts as no referrer (no discount, no reward); a deleted referrer with a balance is still listed and can be paid out.
  - Approve needs the order Delivered AND Paid: the caller (OrderModule) checks it.
  - A payout always pays the whole balance (the amount is shown read-only, never sent); refused at 0. Referees are shown to the referrer by first name only.
  - Rewards / payouts are money logs: no soft deletes; FKs to `students` restrict on delete.
- **Pending:**
  - none of the order hooks: all wired (`approveForOrder()` + `updateForOrder()` since 2026-12-17).
  - Balance usage on orders (`balance_usable_on_orders`).
  - Maybe: cancel / adjust an approved reward, partial payouts, a "has balance" counter on the admin dashboard.

### CouponModule (`can:coupons`)
- **Last updated:** 2026-12-12
- **Status:** Done:
  - `coupons` (code unique upper-case, notes, type percent / fixed, value, max_discount, min_order_amount, first_order_only, usage_limit, per_student_limit (default 1), starts_at / expires_at dates, is_active, soft deletes), `coupon_usages` (coupon, student, order_id unique no FK yet, base_amount, discount)
  - `CouponService`: `check()`, `redeem()` (transaction + coupon row locked, idempotent for the same order), `releaseForOrder()`, `discountFor()`, computed `status()`; admin CRUD
  - admin: list (DataTables: code, discount "10% (max 100.00 EGP)" / "50.00 EGP", uses "12 / 100" / "12 / ∞", valid dates, status badge, active toggle; filters search / status / type), popup form (lg) with Generate (5 characters), coupon page (summary: uses, total discount, last used; settings; uses table), delete (soft, confirm)
  - lang `messages.coupons` (incl. `referral_removed` for the order screen, `errors.*` for the student)
  - tests: `CouponsTest` (13)
- **Decisions:**
  - Base = print + extras subtotal (no delivery). Percent capped by `max_discount` (null = no cap, saved null for fixed); fixed never more than the base.
  - Valid: active, not deleted, today within starts_at .. expires_at (whole days, end of the last day), total uses < `usage_limit`, the student's uses < `per_student_limit` (null = unlimited), `first_order_only` → `students.first_order_id` null (or equal to the order being redeemed, so the call order with `registerFirstOrder()` doesn't matter), base ≥ `min_order_amount`. Each refusal has its own message; the first failing check wins (not found, inactive, not started, expired, used up, already used, first order only, min order).
  - A use counts when the order is created (`redeem()`); a cancelled order deletes its usage row (frees the use).
  - Coupon + referral discount never together: the coupon wins (ReferralService already returns 0 with `hasCoupon`).
  - Once a coupon has uses, code / type / value are locked: left out of `CouponRequest` rules and dropped by `CouponService::update()`; the form shows them as text with a hint. Dates, limits, min order, max discount, notes, flags stay editable.
  - Codes (user, 2026-12-12): Generate makes 5 characters without look-alikes (`data-length="5"`; `CouponService::newCode()` also 5); the code input takes no spaces (`data-no-spaces`: the space key does nothing, pasted spaces are removed); the server still refuses spaces (`^[A-Z0-9_-]+$`, 3–30 chars for typed codes).
  - A deleted coupon's code stays taken (DB unique index, validation counts deleted rows) and isn't found by `check()`.
  - The status filter / badge is computed (no column): Off (inactive) > Expired > Used up > Scheduled > Active (`CouponRepository::whereStatus()` = `CouponService::status()`).
  - No seeder (coupons are made by the admins).
- **Pending:**
  - none of the order hooks: all wired (admin cancel, reopen → `restoreForOrder()`, page fix → `updateForOrder()` since 2026-12-17).
  - Later: coupons for one student / one college; a DataTables list of uses if a coupon gets many.

### OrderModule
- **Last updated:** 2026-12-17
- **Status:** Done:
  - 2026-12-10 (admin students): the list's table is the partial `admin/orders/partials/table` (also on the admin student page), `admin.orders.data` takes `student_id` (the scope of the query: `recordsTotal` counts only that student), "All orders of this student" opens the student page (the searched list without `students`)
  - 2026-12-17 (orders list polish, user): tabs Active (default) / Today / All / statuses; columns Order (+ placed), Student, Delivery time (+ "in 3h" / "Tomorrow" / "Late 11h"; the default sort, column 2), Files, Delivery, Total, Payment, Status; late rows red (`Order::isLate()`); equal filter widths, applied count on the Filters button; the whole row opens the order
  - 2026-12-17 (phase B, admin side; flows in `02`): `OrderAdminService`, `OrderZipService`, `OrderFilePurgeService`, `OrderPricingService::recalculate()`; `admin.orders.*` (`can:orders`), `admin.order_files.*` (super-admin); discount rule snapshot on orders; `OrdersAdminTest` (30)
  - 2026-12-17 (refund, user): "Mark as refunded" on the admin order page while a refund is owed (popup with the amount + optional note, `OrderAdminService::markRefunded()`, logged); a cancelled paid order is a refund of everything, refunded → no payment
  - 2026-12-17 (paid amount, user): `orders.paid_amount` / `paid_at` / `paid_by` replace `payment_status`; derived states unpaid / paid / due / refund (badge, list filter, log, student payment box asks for the rest)
  - 2026-12-17 (order page layout, user): separate cards, summary row in the top card, notes bar; title row = back + Cancel order, top card = Change status + Mark as paid; "Edit pages" button hidden for now ("Check pages" of unverified files stays; asked the user whether to hide it too, no answer yet); Change status starts on the current status
  - 2026-12-16 ("Pay now", user): summary card Payment column shows "Pay now" (lang `orders.show.pay_now`, same height as the badge, 40px touch area) when the instructions box shows AND the status isn't final (files received / printing / out for delivery); not for cash, paid or final orders. `href="#payment"` (the box's id, `scroll-margin-top` below the navbar); a page script scrolls smoothly (instant with reduced motion) and adds `.is-flash` (2s accent outline). `$showPayBox` / `$showPayNow` computed once at the top of `account/show`. `OrdersTest` payment test extended (printing / out for delivery / paid / delivered / cash)
  - 2026-12-16 (order page fixes, user): the unpaid InstaPay / wallet instructions box (`data-pay-box`) shows only while the status isn't not_collected / cancelled (a delivered unpaid order keeps it); the tracker's status message (not collected / cancelled) has a WhatsApp "Contact us" button (lang `orders.whatsapp_status_text.*`: "Order <code> — not collected / cancelled"; the partial takes `whatsapp`); "Send screenshot" and that button are compact (34px, `.order-pay-box__send` / `.order-state-message__action`). Tests: `OrdersTest` +1
  - 2026-12-16 (small fixes, user): `payment-badge` states paid (green) / pay_on_delivery (unpaid cash, grey, lang `payment_statuses.pay_on_delivery`) / unpaid (InstaPay / wallet, amber); order card header as a 2-row grid (code | badge, date | Contact us), "Contact us" = small outline green button the badge's height (40px touch area through `::after`), the date row reserves that height. Tests: pay badge states asserted
  - 2026-12-16 (tweaks, user): delivery slots all day (`delivery_hours` `'00:00'`–`'23:30'`, `firstSlot()` at night too); New order: Recent orders panel removed (`OrderService::recentFor()` / `OrderRepository::recentForStudent()` removed), "Discount" line with its source; order page: light summary card (`.order-overview`), soft payment badge partial (amber / green), WhatsApp "Send screenshot" in the unpaid InstaPay / wallet box, Delivery panel row "Pickup point" / "Address", "Discount" + source; My orders: "Track" (filled, not final) / "View" (outline, final), not collected "Contact us" button under the badge. Tests: `OrdersTest` +1 (discount line), slot / card tests updated
  - 2026-12-15 (page polish, user): New order: recent orders moved under the summary (desktop only); "Print specs · N files"; B&W | Color segmented radios (unavailable hidden); "Copy these specs to all" (2+ files); per-file bottom row (extras | "6 pages × 1 copy = 6 boards · X / board" + line total); pickup point cards show the fee or "Free"; nearest slot preselected (`OrderService::firstSlot()` / `timeSlots()`), time labels "1:30 PM", human date under the date input; notes 3 rows; summary = selections, totals with one Delivery line + "includes <extra> handling" (quote `delivery_extras`), coupon (normal-case placeholder), Confirm (disabled until complete, `data-missing` line). Order page: status badge in the title, dark strip (time, destination, total, payment), payment badge amber / green, one Delivery line (`Order::deliveryExtras()`), "· X / board" on file lines, WhatsApp text "Order <code>". My orders: no page "New order" button (empty state keeps it), "View" filled / outline by `is_final`, not collected → "Contact us" WhatsApp link, 12 per page. Shared: `OrderFile::iconClass()`, plurals (`copies_count`, Arabic 1 / 2 / 3–10 / 11+), human dates (also in the referral tables). Tests: `OrdersTest` +4
  - 2026-12-14: `order_statuses` table + `OrderStatusesSeeder` (6 statuses, colors / icons / steps / final), `orders.order_status_id`, logs `from_status_id` / `to_status_id` (migration converts by key); `OrderStatus` key constants, `OrderStatusService` (singleton), `Order::status` accessor (key) + `withStatus()` scope; lang `messages.order_statuses.<key>` (moved from `orders.statuses`); shared badge `ordermodule::partials.status-badge` (moved from `account/partials`), tracker in the status color
  - 2026-12-14: PDFs with only an owner / permissions password are accepted and counted (`PdfStandardSecurity`: R2–R6, empty user password check, object streams decrypted); a PDF that needs a password is refused as before
  - 2026-12-14: student file download (`account.orders.files.download`, own order only, private disk); order page: order date and delivery time bold, a small icon-only download button (26px box, 40px touch area) right after each file name, "Message us on WhatsApp" in a deep WhatsApp green (`.btn-whatsapp`), Cancel order moved from the header to right after the Payment box (full width of that column); My orders cards: no file names, destination on its own row, total in the foot, "Track order" button in the primary (accent) color, no arrow (lang `orders.track`, was `orders.view`); New order: compact upload box, one-row specs (type, size, color, copies) from 768px with file extras below, See all as a button
  - tables `orders` (code `LO-` + (1000 + id), statuses, payment, destination + address snapshot, recipient, `delivery_at`, notes, every total, `discount_source`, coupon id / code, `needs_page_review`, `cancelled_by`), `order_files` (file + specs + price snapshot), `order_extras` (file / order level snapshot), `order_status_logs`, `order_uploads` (temporary); FKs from students / referral_rewards / coupon_usages
  - uploads: `account.orders.uploads.store` / `destroy` (ajax, one file per request, PDF / JPG / PNG ≤ `max_file_size_mb`), private disk `order_uploads/{student}/` → `orders/{order}/` on place; `orders:clean-uploads` hourly (uploads without an order > 24h)
  - page count: browser pdf.js 4.10.38 (local `public/assets/vendor/pdfjs`, legacy build renamed `.js` for shared hosting MIME types, loaded on first upload); server `PdfPageCounter` (pdfinfo if exec + binary → `PdfLightParser` (xref tables / streams / object streams, stream-read) → smalot/pdfparser ≤ 30 MB with a memory guard); all failed → browser count, unverified → `needs_page_review`; encrypted / no `%PDF-` header → refused
  - `OrderPricingService` (options, `quote()`, `calculate()` strict for place), `OrderService::place()` (one transaction, uploads locked, files moved back on failure) / `cancel()` (student, only `files_received`)
  - student pages: New order (4 sections + summary, sticky / phone bottom bar, past orders strip), My orders (cards, paginated), order page (tracker or cancelled / not collected message, files, totals, payment details while unpaid, Cancel, WhatsApp)
  - tests: `OrdersTest` (20)
- **Decisions:**
  - Prices per page: line print = unit × pages × copies; file extras = price × pages × copies (every page is a board, user); order extras once. Discount: coupon (on print + extras) OR referral (on print); delivery = destination fee + each used extra's delivery fee once.
  - The summary shows only `account.orders.quote`; `place()` recomputes everything from the stored page counts (the browser count is never trusted unless no server counter could read the file).
  - Money records: no soft deletes on any order table; orders are cancelled, never deleted.
  - Delivery times: 30-minute slots all day, 24/7 (`ordermodule.delivery_hours` 00:00–23:30, user 2026-12-16), ≥ now + `min_lead_hours`, ≤ 60 days (`max_days_ahead`). The address on an order is a snapshot typed / prefilled from the default address (the default address itself is not changed).
  - Student cancel only in `files_received` (read by key); it frees the coupon use and resets the referral first order.
  - Statuses are a table (user, 2026-12-14): code compares keys (`OrderStatus::*`), never ids; labels stay in the lang files by key; colors / icons / tracker steps come from the table. Every status display uses the one badge partial.
  - The order form is sent by fetch (`orders.js`), so uploaded files are kept on a validation error; errors show at `data-field` (the error key or its parent key).
  - Payment (user, 2026-12-17): the state is derived from `paid_amount` and `total`, no stored status; the referral reward needs Delivered AND `paid_amount` ≥ `total` (a refund owed counts as fully paid).
  - Admin (2026-12-17): status changes are free in every direction; notes in the log are rows with from = to; a page fix uses the order's snapshots only; an approved reward is never taken back; purge "older than" counts from the last real status change.
- **Pending:** balance usage; maybe a student-visible cancel reason (it stays in the admin log now).

## Dependencies map
- **UserModule** ↔ StudentModule + AdminModule:
  - shared `users` table, userable class names, `AuthService` login / reset, `HasUserAccount`, shared `messages.auth` texts
  - later, OrderModule (`orders.user_id`)
  - UserModule imports neither StudentModule nor AdminModule.
- **StudentModule** ↔ UserModule (User, AuthService, UserService), PickupPointModule (`PickupPoint` relation, `PickupPointService::activePoints()` for register / profile), LayoutModule (`student.*` layouts, `choice-cards`), ReferralModule (`referred_by`, `balance`), OrderModule (student area, `student_addresses`), AdminModule (`students` permission). Its admin side reads `orders` (`total`, `paid_amount`, the status key `cancelled`), `referral_rewards`, `referral_payouts`, `coupon_usages` through the tables: `StudentRepository::orderTotals()` repeats `Order::amountDue()` / `refundAmount()` in SQL, change them together.
- **ZoneModule** ↔ StudentModule (`student_addresses.zone_id` FK restrict, `StudentAddress::zone()` `withTrashed()`, `AddressRequest` uses `activeZoneIds()`, the delete guard reads `student_addresses` + `students`), SettingModule (`zone_delivery_fee` → `syncDeliveryFee()`; `ZoneAdminModuleController` reads the setting for a new zone), AdminModule (`zones` permission), later OrderModule (delivery fee snapshot).
- **ReferralModule** ↔ StudentModule (`Student` model, `students.referred_by` / `balance` / `first_order_id`, the referral code + `register?ref=`), SettingModule (referral keys in `DEFINITIONS`, page `referrals`, the `groups` partial), UserModule (`referral_payouts.paid_by` → `users`), AdminModule (`referrals` permission), LayoutModule (sidebar group, student account menu via `Route::has`), OrderModule (the order hooks incl. `updateForOrder()`, `order_id` / `first_order_id` FKs). StudentModule never imports ReferralModule.
- **CouponModule** ↔ StudentModule (`Student` model, `coupon_usages.student_id` FK restrict, reads `students.first_order_id` through the table), ReferralModule (coupon and friend's code discount never together: `refereeDiscount(..., hasCoupon)`), AdminModule (`coupons` permission), LayoutModule (sidebar group "Discounts", `data-generate-code`), OrderModule (the order hooks incl. `restoreForOrder()` / `updateForOrder()`, `order_id` FK).
- **SettingModule** ↔ ZoneModule (above), ReferralModule (above); later OrderModule (upload size, payment details, hidden order limits).
- **PaperModule / ExtraModule** ↔ AdminModule (`pricing` permission, `super-admin` role for extras), later OrderModule (order lines snapshot prices / extras).
- **Shared list code** (`App\Repositories\Concerns\SortOrderQueries`, `App\Services\Concerns\ReordersRows`, `App\Http\Requests\RowActiveRequest` / `ReorderRequest`) ↔ PickupPoint, Paper, Extra, Zone lists.
- **PickupPointModule** ↔ StudentModule (`students.pickup_point_id` FK, the delete guard reads `students` incl. `deleted_at`, `Student::pickupPoint()` is `withTrashed()`), AdminModule (`pickup_points` permission + sidebar), later OrderModule (pickup choice).
- **AdminModule** ↔ every admin screen: permission names must match `PermissionsSeeder::PERMISSIONS`.
- **LayoutModule** ↔ all views: partials, `config('layoutmodule.form.*')`, the data attributes and JSON answers of `custom.js` / `datatables.js` (incl. `data-reorder` → a `PATCH {ids}` route answering `{message}`), the responsive rules and the "Student theme" section in `custom.css`. `student.main` links to `account.orders.index` / `account.orders.create` when they exist.
- **OrderModule** ↔ StudentModule (`Student`, `StudentAddressService::defaultFor()` to prefill), PaperModule (`PaperPriceService::matrix()`), ExtraModule (`activeExtras()`), PickupPointModule / ZoneModule (active points / zones, fees), CouponModule (`check()` / `redeem()` / `releaseForOrder()` / `restoreForOrder()` / `updateForOrder()`), ReferralModule (`refereeDiscount()` / `registerFirstOrder()` / `cancelForOrder()` / `approveForOrder()` / `updateForOrder()`), AdminModule (`orders` permission), SettingModule (`max_file_size_mb`, `min_lead_hours`, payment / WhatsApp, hidden order limits), LayoutModule (`student.main` nav links / active states / `title_extra` (the order status badge), `choice-cards` (`aside` = pickup fee), `field` (`rows`), `custom.js` toast / confirm / `data-no-spaces`, `custom.css` "Orders" section + `.btn-whatsapp`). Every order status display uses `ordermodule::partials.status-badge` (admin too). The admin student page includes `ordermodule::admin.orders.partials.table` with `admin.orders.data?student_id=`; the order page links to `admin.students.show` (the searched orders list without `students`). The FKs from `students` / `referral_rewards` / `coupon_usages` to `orders` live in OrderModule's migration `2026_12_13_000005`.
- **AppServiceProvider** ↔ all: `Gate::before`, `Str::humanize`, `Str::money` (`messages.ui.money`), `Str::fileSize`, `Str::date` / `dateTime` / `shortDate` (`messages.ui.formats`; student order pages, referral tables).
- **Model classes** ↔ data: `users.userable_type` / `model_has_roles.model_type` hold class names.

---

## Session log

### 2026-12-10 — Admin students screens
(real calendar date; the entries below were dated ahead)
- **Changed:** `StudentAdminModuleController`, `StudentAdminService`, `StudentAdminRequest`, `SetPasswordNotification`, `StudentRepository` admin queries, views `studentmodule::admin.students.*`; `AuthService::sendResetLink()` takes an optional notification; `Student::whatsappNumber()`; the orders table moved to `admin/orders/partials/table`, `student_id` filter on `admin.orders.data`, order page link → student page; sidebar "Students"; lang `students` (en + ar). Tests: `StudentsAdminTest` (9); 157 pass. Checked in headless Chrome at 375 / 768 / 1024 / 1440 on a temporary database; the list / totals queries also ran on the local MySQL
- **Follow-up (same day, user):** student page polish: status badge next to the name (new optional admin section `title_extra`), small outline Delete apart from the other actions, totals as `.order-overview--stats` (Due amber / To refund blue when > 0, muted at 0); `listQuery($studentId)`, so the student's orders table counts only their orders ("of N"); lists without rows hide page length / info / paging; phones: the same 27px above the title on every admin page (was 15 / 30). No new tests; 157 pass. Checked at 375 / 768 / 1024 / 1440
- **Follow-up 2 (same day, user):** darker green badges everywhere (`.badge.bg-light-success` in `custom.css`, the order "Paid" colors); student navbar: "My orders" moved into the account menu under Profile (`OrdersTest` navbar check updated); admin orders list: Student before Delivery time; admin order page: "Mark as paid" solid green (`.btn-green`, was a red outline); text sizes: body .90rem, `p` and admin sidebar links 15px (were 14px), tighter `.status-tabs` so they fit at 1440; admin students list: "No orders" when there is no last order, zero amounts muted, a balance > 0 bold in the accent color
- **Why:** User spec: admin students list, add / edit, student page
- **Affects:** StudentModule, UserModule (`AuthService`), OrderModule (list / show views, filter), LayoutModule (sidebar, CSS), lang, docs/context 01 / 02 / 03
- **Commit:** pending

### 2026-12-17 — Admin orders list polish
- **Changed:** `OrderAdminService` tabs `active` / `today` + counts, `OrderStatusService::activeIds()`, `OrderRepository::whereDeliveryOn()`, `Order::isLate()`; list view, `partials/delivery-time` (new), `when` (one line), `code` (+ placed date); `datatables.js` `data-default-tab`, `data-filters-panel`, `data-row-link`; CSS; lang `orders.admin.active / today / relative` (en + ar). No new tests (UI); the tab counts in `OrdersAdminTest` updated, its 30 tests pass. Checked in headless Chrome at 375 / 768 / 1024 / 1440 on a temporary database
- **Why:** User spec: late and active orders first, faster to open
- **Affects:** OrderModule, LayoutModule (`datatables.js`, `custom.css`), lang, docs/context 02 / 03
- **Commit:** pending

### 2026-12-17 — New logo files
- **Changed:** the user's new `logo.png` + `logo-h.png`; new `layoutmodule::partials.logo` (`height`, `horizontal`, `class`, versioned URL) used by the sidebar, admin login, dashboard and the student layouts; `.brand-logo` / `.brand-logo--h` crop numbers; `AdminScreensTest` expects `logo-h.png` (148 pass). Checked at 375 / 768 / 1024 / 1440
- **Why:** User: horizontal logo for the (admin) login form and the dashboard, default for students
- **Affects:** LayoutModule, AdminModule (dashboard view), docs/context 01 / 03
- **Commit:** pending

### 2026-12-17 — Orders phase B (admin side)
- **Changed:** migrations `2026_12_17_000000` / `000001` (admin notes, discount rule snapshot + backfill, printed / purged columns); `OrderAdminService`, `OrderZipService`, `OrderFilePurgeService`, `OrderPricingService::recalculate()`, 2 admin controllers, 8 requests + `DeliveryTimeInput`, admin views; CouponService `restoreForOrder()` / `updateForOrder()`, ReferralService `updateForOrder()`; PickupPoint / Zone `filterOptions()`; `Str::fileSize()`; sidebar; lang `orders.admin`, `order_files` (en + ar); CSS; icons missing from the local font replaced on the student pages too. Tests: `OrdersAdminTest` (24), `PlacesOrders` trait shared with `OrdersTest`; 142 pass
- **Why:** User spec: orders phase B
- **Affects:** OrderModule, CouponModule, ReferralModule, PickupPointModule, ZoneModule, LayoutModule (sidebar, CSS), `AppServiceProvider`, lang, docs/context 01 / 02 / 03
- **Follow-up (same day, user):** Change status popup preselects the current status. Order page layout: title row = back + Cancel order; top card with Change status + Mark as paid and a summary row ("Delivery date and time", "Delivery address"); "Add note" in the Log header while there are none; "Edit pages" button hidden for now; yellow notes bar; separate Files / Log / Student / Delivery / Totals / Payment cards; shared `layoutmodule::partials.address` (street line, zone, landmark) on the admin order page, student order page and profile, same order in the one-line destination and `specs.txt`; sidebar "Order files" under System; lang `orders.admin.add_note` (`notes_empty` removed). `OrdersAdminTest` +1 (143 pass). Checked at 375 / 768 / 1024 / 1200 / 1440
- **Follow-up 2 (same day, user):** payment vs changed totals: migration `2026_12_17_000002` (`paid_amount` / `paid_at` / `paid_by`, backfill, `payment_status` dropped), `Order::paymentState()` / `isPaid()` / `amountDue()` / `paymentLabel()`, `setPaid()`, page fix note + reward check, badge due / refund, filter options, lang (en + ar); `OrdersAdminTest` +3 (146 pass)
- **Follow-up 3 (same day, user):** "Mark as refunded" (`admin.orders.refund.edit` / `update`, `OrderRefundRequest`, `refund.blade`, `Order::refundAmount()`); `OrdersAdminTest` +1 (147 pass). Cancelled orders: the whole `paid_amount` is the refund (state, badge, list filter), refunded → `paid_amount` null, reopened → unpaid; `OrdersAdminTest` +1 (148 pass)
- **Commit:** pending

### 2026-12-16 — Student order pages tweaks
- **Changed:** `ordermodule.delivery_hours` → `'00:00'`–`'23:30'` + `OrderService::timeSlots()` reads "HH:MM" (the preselected 9:00 AM at night came from the old 9–22 hours); removed the New order recent orders panel (+ `recentFor()` / `recentForStudent()`); order page: `.order-overview` light card replaces the dark strip, Delivery row "Pickup point" / "Address", "Discount" + source, payment box WhatsApp button; `payment-badge` soft amber / green; My orders card: Track / View by `is_final`, Contact us under the badge; New order summary "Discount" + source (`orders.js`); logo 64px; lang `orders.track`, `summary.discount`, `show.pay_whatsapp(_text)`, `show.address` / `pickup_point`, `discount_referral` "Friend's code", no-break space in `ui.formats.date_time` (en + ar); CSS (overview card, pay badges, readable discount green). Tests: `OrdersTest` +1, 3 updated; 117 pass. Pages checked at 375 / 768 / 1024 / 1440 (incl. the phone bottom bar)
- **Why:** User requests after reviewing the polished order pages
- **Affects:** OrderModule (config, service, repository, controller, views, `orders.js`), LayoutModule (`student.main` logo, `custom.css`), lang, docs/context 01 / 02 / 03
- **Follow-up (same day, user):** "Pay on delivery" grey badge for unpaid cash orders (InstaPay / wallet keep "Unpaid" amber, "Paid" green for all); My orders "Contact us" as a small outline green button the badge's height in a 2-row header grid so every card header has the same height; lang `payment_statuses.pay_on_delivery` (en + ar); `OrdersTest` asserts the three badge states
- **Follow-up 3 (same day, user):** "Pay now" next to the Unpaid badge (active unpaid InstaPay / wallet only) → smooth scroll to `#payment` + 2s flash; test covers cash / paid / not collected / cancelled / delivered / active statuses
- **Follow-up 2 (same day, user):** payment instructions hidden for not collected / cancelled orders; WhatsApp button inside the not collected / cancelled message (prefilled per status, en + ar); compact "Send screenshot"; `OrdersTest` +1 (118 pass)
- **Commit:** f738478

### 2026-12-15 — Student order pages polish
- **Changed:** `AppServiceProvider` `Str::date()` / `dateTime()` / `shortDate()` (lang `ui.formats`); lang `orders` (`view`, `contact_us`, `copies_count`, `line_boards` with pluralised parts, `whatsapp_text` "Order :code", `specs.apply_all`, `delivery.free`, `summary.delivery_includes / where / when / payment / not_chosen / missing.*`, `show.placed_on`; removed `track`, `per_page`, `summary.destination_fee / extras_delivery / incomplete / choose_destination`; Arabic plural forms) en + ar; `student.main` (active states, logo, `title_extra`); `choice-cards` `aside`, `field` `rows`; `OrderService::timeSlots()` / `firstSlot()`, `OrderPricingService` `delivery_extras`, `Order::deliveryExtras()`, `OrderFile::iconClass()`, 12 per page, controller (`whatsappNumber()`); views create / show / index / order-card + new `payment-badge`; `orders.js` (segmented color, calc row, picks, Confirm gate, slot / date hint); CSS; referral tables use `Str::date()`. Tests: `OrdersTest` +4 (first slot, delivery extras + point fees, order page plurals / dates / delivery line / badge / WhatsApp, My orders buttons + navbar); 116 pass. Pages checked at 375 / 768 / 1024 / 1440
- **Why:** User spec: student order pages polish
- **Affects:** OrderModule, LayoutModule (`student.main`, `choice-cards`, `field`, `custom.css`), ReferralModule (table dates), `AppServiceProvider`, lang, docs/context 01 / 02 / 03
- **Commit:** f738478

### 2026-12-14 — Order statuses table, owner-only PDFs, order page tweaks
- **Changed:** migrations `2026_12_14_000000_create_order_statuses_table` (+ seeds) / `000001_use_order_status_ids`; `OrderStatus` model, `OrderStatusRepository`, `OrderStatusService`, `OrderStatusesSeeder` / `OrderModuleDatabaseSeeder` (in `DatabaseSeeder`); `Order` (relation, `status` accessor, `withStatus()`, STATUS_* constants removed), `OrderStatusLog` relations; badge partial moved to `ordermodule::partials.status-badge`, tracker redone; `PdfStandardSecurity` + `PdfLightParser` (encryption, string-aware dictionaries) + `PdfPageCounter` (pdfinfo / library rules); `account.orders.files.download`; views create / index / show / order-card; CSS "Orders" (status colors, compact drop zone, specs row, card foot); lang `order_statuses` + `orders.show.download` (en + ar). Follow-ups the same day (user): My orders "Track order" `btn-primary` (lang `orders.track`); order page: `.btn-whatsapp` deep green, small icon-only download button after the file name, Cancel order under the Payment box. Tests: `MakesPdfs` builds real encrypted PDFs; `OrdersTest` +4 (statuses, colors, downloads, pdfinfo); 112 pass. Migrated locally (rollback checked); pages checked at 375 / 768 / 1024
- **Why:** User requests after reviewing the student order pages
- **Affects:** OrderModule, LayoutModule CSS (`custom.css`), `tests/Concerns` (`MakesPdfs`, `makeOrderRows()`), lang, `DatabaseSeeder`, docs/context 01 / 02 / 03
- **Commit:** f738478

### 2026-12-13 — Orders phase A (student side)
- **Changed:** new OrderModule (6 migrations, 5 models, 2 repositories, `PdfPageCounter` + `PdfLightParser`, `OrderUploadService`, `OrderPricingService`, `OrderService`, 3 requests, 2 controllers, `orders:clean-uploads` hourly, views New order / My orders / order page, `public/assets/js/orders.js`, CSS section "Orders"); pdf.js 4.10.38 local copy; `composer require smalot/pdfparser`; setting `min_lead_hours` (+ unit `hours`); `ExtraService::activeExtras()`; lang `orders` (en + ar); timezone default `Africa/Cairo`; student theme `.btn-outline-dark` hover fix (white text on white). Tests: `OrdersTest` (20) + coupon / referral tests use placeholder `orders` rows (`makeOrderRows()`, the new FKs); settings / zones tests send `min_lead_hours`. 108 pass. Migrated locally (rollback checked); pages checked in headless Chrome at 375 / 768 / 1024
- **Why:** User spec: orders phase A, student side only; admin in phase B; production on shared hosting
- **Affects:** new OrderModule, CouponModule / ReferralModule (FKs, docblocks), SettingModule (definition), ExtraModule (service / repo / model comment), LayoutModule CSS, lang, `config/app.php`, composer, tests
- **Commit:** f738478

### 2026-12-12 — Coupons (CouponModule)
- **Changed:** new CouponModule: migrations `2026_12_12_000000_create_coupons_table` / `000001_create_coupon_usages_table`; models, repositories, `CouponService` (`check()` / `redeem()` with the coupon row locked / `releaseForOrder()`, computed status, locked code / type / value after the first use); admin list / popup form (Generate) / coupon page / toggle / soft delete (`can:coupons`, sidebar group "Discounts"); `custom.js` `data-generate-code`; lang `coupons` + `ui.menu.discounts` (en + ar). Follow-ups from the user the same day: generated codes are 5 characters; `custom.js` `input[data-no-spaces]` on the code input (checked in headless Chrome with real key / paste events). Tests: `CouponsTest` (13); 88 pass. Migrated locally (rollback checked); screens checked in headless Chrome at 375 / 768 / 1024
- **Why:** User spec: coupons before the orders module, with hooks for it
- **Affects:** new CouponModule, LayoutModule (sidebar, `custom.js`: `data-generate-code`, `data-no-spaces`), lang, `modules_statuses.json`, docs/context 01 / 02 / 03
- **Commit:** 14ab84e

### 2026-12-11 — Referral program (ReferralModule)
- **Changed:**
  - New ReferralModule: migrations `students.first_order_id`, `referral_payouts`, `referral_rewards`, then `…000003` (old percent settings → type / value, data only) and `…000004` (`referral_rewards.percent` → `rate` + `type`); models, repositories, `ReferralService` (order hooks + payout); admin Code owners list / referrer page / payout popup / Payouts log / Referral settings (`can:referrals`, sidebar group "Referrals"); student "My referrals" + account menu item + link from My profile.
  - Rules added by the user the same day: a cancelled first order doesn't count (`cancelForOrder()` clears `first_order_id` + deletes the pending reward); percent OR fixed amount for both sides (fixed discount ≤ print subtotal); UI wording "New student (signed up with a friend's code)" / "Code owner" (en + ar, keys unchanged).
  - SettingService: `page` / `nullable` / `money` / `unit` / `unit_from` / `options` / `show_if` / `col` per definition, `visibleDefinitions($page)` / `groups($page)`; fields rendered by `settings/partials/groups`.
  - LayoutModule `field`: every number input narrow (`.field-number`) with a unit addon (`money` / `addon`, lang `ui.units`), `wrapperAttrs`, `narrow` selects, `humanize` off by default (select labels shown as written; `filter-options` too).
  - "Forms" rule (01-overview Conventions) applied to every form: rows by meaning (main field alone, pairs / triples together, toggles last), `wrapperClass` col-12 / col-md-6 / col-md-4; extras applies-to hint + lang key removed. Row table per form in `03`.
  - Tests: `ReferralsTest` (14); 75 pass. Migrated locally (rollbacks checked), referral settings seeded off. Forms checked in headless Chrome at 375 / 768 / 1024 (rows as designed, no sideways scroll; temporary local accounts removed). Phone: no duplicates, unique index already existed (no new migration).
- **Why:** User spec: referral rewards / payouts / settings before the orders module, with hooks for it
- **Affects:** new ReferralModule, SettingModule (service, view partial), StudentModule (profile link, `first_order_id` column, forms), LayoutModule (`field`, `filter-options`, sidebar, student menu, `menu-item`, CSS), every form view (Admin, Extra, Paper, PickupPoint, Student), lang
- **Commit:** ada3448
