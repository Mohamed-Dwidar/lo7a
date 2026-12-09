# Project Progress

> Loaded into every session via CLAUDE.md. Keep it short and current; edit module sections in place.
> Rules: `docs/context/01-overview.md`. Tables / flows: `02`. Views / partials / JS: `03`. Don't repeat them here.
> Session log: last 10 entries only (git has the rest).

---

## Current status
- **Working on:** Foundation, student account, the pricing / settings back office, the referral program and coupons (both without orders) are done:
  - admin look (DESIGN) and code patterns (STRUCTURE); accounts (UserModule shared + StudentModule + AdminModule), roles / permissions
  - student theme: own layouts `student.main` (top navbar) / `student.auth`, engineering-paper grid, sharp corners
  - students: register, **login by mobile number**, My profile, edit profile, password, default address (now with a **zone** select)
  - pricing back office (2026-12-10): PaperModule (types, sizes, price matrix), ExtraModule (paid extras), ZoneModule (delivery zones), SettingModule (super-admin settings), pickup point `delivery_fee`; sidebar group "Pricing & settings"
  - referrals (2026-12-11): ReferralModule (`referral_rewards`, `referral_payouts`, `students.first_order_id`), `ReferralService` order hooks (tested without orders), admin Referrers / referrer page / payout popup / Payouts log / Referral settings (`can:referrals`, sidebar group "Referrals"), student "My referrals" (`account.referrals.index`, in the account menu)
  - coupons (2026-12-12): CouponModule (`coupons`, `coupon_usages`), `CouponService` order hooks `check()` / `redeem()` / `releaseForOrder()` (tested without orders), admin list / coupon page / popup form with Generate (5 characters; the code input takes no spaces) (`can:coupons`, sidebar group "Discounts")
  - responsive layout, English UI (Arabic ready as a later second locale), context docs, toasts top right

  88 feature tests pass. Local DB: the 2 coupon migrations ran on 2026-12-12 (rollback checked); the coupon list / popup / page were checked in headless Chrome at 375 / 768 / 1024 (no sideways scroll; Generate, the percent / fixed switch and the no-spaces code input work; temporary admin + coupons removed). Soft deletes: `students`, `pickup_points`, `paper_types`, `paper_sizes`, `extras`, `zones`, `coupons`. Local DB: the 5 referral migrations ran on 2026-12-11 (rollbacks checked; your percent values were moved to the type / value keys), referral settings seeded off; no duplicate `students.phone` (the unique index already existed since `2026_12_09_000002`, so no new migration). Local DB migrated + seeded on 2026-12-10 (rollback of the 6 new migrations checked); local prices re-seeded, 51 zones seeded (fee 0 until the setting is set). Matrix / settings / address pages checked in headless Chrome (no sideways scroll at 500 / 768 / 1024; headless can't go below 500).
- **Next up:** Orders on top of the pricing data:
  - orders (`can:orders`): upload drawings + print specs per file (paper type / size / B&W or color from the price matrix, extras); student "My orders" / "New order" (the navbar links light up when `account.orders.index` / `account.orders.create` exist)
  - **order snapshot (decided 2026-12-10):** each order line stores a snapshot of its unit price, its extras (name, price, applies_to, delivery_fee) and the order stores its delivery fee at order time; old orders never read live prices
  - delivery fee of an order = the zone's `delivery_fee` (delivery to the student's address) or the pickup point's `delivery_fee`, plus each used extra's `delivery_fee` once
  - **referral hooks (ReferralModule, built 2026-12-11):** order screen → `ReferralService::refereeDiscount($student, $printSubtotal, $hasCoupon)`; after the order is created → `registerFirstOrder($student, $orderId, $printSubtotal)` (every student's first order, it sets `first_order_id`); order Delivered AND Paid → `approveForOrder($orderId)`; order cancelled → `cancelForOrder($orderId)`; then add the FKs `students.first_order_id` / `referral_rewards.order_id` → `orders`
  - **coupon hooks (CouponModule, built 2026-12-12):** base = print + extras subtotal (no delivery). Order screen coupon field → `CouponService::check($student, $code, $base)` (`{coupon, discount, error}`); with a coupon, `refereeDiscount(..., hasCoupon: true)` and show `messages.coupons.referral_removed` if the student had the friend's code discount; after the order is created → `redeem($student, $code, $orderId, $base)` inside the order transaction (throws a `ValidationException` key `coupon` when refused); order cancelled → `releaseForOrder($orderId)`; then add the FK `coupon_usages.order_id` → `orders` (+ store the coupon id / code / discount on the order)
  - **balance usage on orders** (setting `balance_usable_on_orders`, default off; no logic yet; the student page mentions it only when on)
  - designed together with the order screen (placeholders, no code yet): **wallet payment**, **order notes**; use `max_file_size_mb` for uploads and the payment / WhatsApp settings on the order page
  - admin students list (`can:students`); ratings, content; landing page (`/` still shows Laravel's welcome view)
- **Hidden features (code + DB only, 2026-12-10):** settings `min_order_enabled`, `min_order_amount`, `free_delivery_enabled`, `free_delivery_threshold`. Never shown, saved from the screen or applied while `config('settingmodule.features.order_limits')` is false (`SettingService::minOrderAmount()` / `freeDeliveryThreshold()` return null). Free delivery, once enabled, removes ALL delivery fees of the order (zone / pickup point fee + extras' delivery fees), not the extras' prices.
- **Known issues:**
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
- **Last updated:** 2026-12-12
- **Status:** Done:
  - admin / guest (admin login) / popup layouts; student layouts `student.main` (account menu: Profile / Password / Logout) + `student.auth` (own "Student theme")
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
- **Status:** Done: `users` (login only), `User`, `Userable`, `HasUserAccount`, `AuthService` (`login()` by email for admins, `loginFound()` for a user the caller found, e.g. students by phone), `UserService`. No pages.
- **Decisions:**
  - `HasUserAccount` deletes the `users` row only on a force delete; a soft-deleted userable keeps it (login refused, no reset link).
  - UserModule imports no userable module (user): no `isAdmin()` / `isStudent()`; callers use `hasUserableType(X::class)`.
  - `userable_type` / `userable_id` are not fillable; they are set only through `$userable->user()->create()`.
  - The default `0001_01_01_000000` migration keeps only `password_reset_tokens` + `sessions`.
- **Pending:** none.

### StudentModule
- **Last updated:** 2026-12-11
- **Status:** Done:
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
  - One default address per student, enforced in `StudentAddressService`; the student pages edit only the default one. lat / lng are stored but not on the form yet (maps later).
  - My profile (user): on desktop Personal details | Invite friends side by side at the same height, then Default address | Balance (phones: details, address, invite, balance); Edit profile / Edit address buttons inside their panels; the address is a written block, not rows; saving the address returns to My profile; no Address link in the account menu.
- **Pending:**
  - Our own reset-password email (translatable).
  - Email verification (not requested yet).
  - Admin students list (`can:students`).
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
- **Pending:** use it on the order screen (active types / sizes with a price only).

### ExtraModule (`can:pricing` + super-admin)
- **Last updated:** 2026-12-10
- **Status:** Done: `extras` (name, price, delivery_fee, applies_to `file` / `order`, active, sort), admin list (search / applies-to / status filters, row toggle, drag and drop order), popup create / edit, delete. Seeder: "Foam board mounting" (file, price 0).
- **Decisions:**
  - `file`: price × copies of that file; `order`: price once per order. `delivery_fee` is added to the order's delivery fee ONCE if any line uses the extra (user).
  - Super-admin only (user): create, delete, edit name / applies_to / delivery_fee (routes `role:super-admin` for create / store / destroy). `pricing`: list + price / is_active only, enforced in `ExtraRequest` (rules limited to `ExtraService::editableFields()`) and `ExtraService::update()` (drops the other keys); the form shows the other fields as text.
  - Soft deleted, no delete guard yet (no orders).
  - The list shows the price with its unit ("40.00 EGP per file" / "per order", `messages.extras.price_per.*`) and the header "Delivery fee (per order)" (user). The Applies to column is still there (asked the user whether to drop it, no answer yet).
- **Pending:** use it on the order screen; a delete guard once orders point to extras.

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
- **Pending:** use the settings on the order / contact pages.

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
  - Wire the hooks into OrderModule (see "Next up") + FKs to `orders`.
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
  - Wire `check()` / `redeem()` / `releaseForOrder()` + the referral removal message into OrderModule (see "Next up"), FK `coupon_usages.order_id` → `orders`.
  - Later: coupons for one student / one college; a DataTables list of uses if a coupon gets many.

## Dependencies map
- **UserModule** ↔ StudentModule + AdminModule:
  - shared `users` table, userable class names, `AuthService` login / reset, `HasUserAccount`, shared `messages.auth` texts
  - later, OrderModule (`orders.user_id`)
  - UserModule imports neither StudentModule nor AdminModule.
- **StudentModule** ↔ UserModule (User, AuthService, UserService), PickupPointModule (`PickupPoint` relation, `PickupPointService::activePoints()` for register / profile), LayoutModule (`student.*` layouts, `choice-cards`), and later ReferralModule (`referred_by`, `balance`), OrderModule (student area, `student_addresses`), admin students screens.
- **ZoneModule** ↔ StudentModule (`student_addresses.zone_id` FK restrict, `StudentAddress::zone()` `withTrashed()`, `AddressRequest` uses `activeZoneIds()`, the delete guard reads `student_addresses` + `students`), SettingModule (`zone_delivery_fee` → `syncDeliveryFee()`; `ZoneAdminModuleController` reads the setting for a new zone), AdminModule (`zones` permission), later OrderModule (delivery fee snapshot).
- **ReferralModule** ↔ StudentModule (`Student` model, `students.referred_by` / `balance` / `first_order_id`, the referral code + `register?ref=`), SettingModule (referral keys in `DEFINITIONS`, page `referrals`, the `groups` partial), UserModule (`referral_payouts.paid_by` → `users`), AdminModule (`referrals` permission), LayoutModule (sidebar group, student account menu via `Route::has`), later OrderModule (the four hooks, `order_id` / `first_order_id` FKs). StudentModule never imports ReferralModule.
- **CouponModule** ↔ StudentModule (`Student` model, `coupon_usages.student_id` FK restrict, reads `students.first_order_id` through the table), ReferralModule (coupon and friend's code discount never together: `refereeDiscount(..., hasCoupon)`), AdminModule (`coupons` permission), LayoutModule (sidebar group "Discounts", `data-generate-code`), later OrderModule (the three hooks, `order_id` FK).
- **SettingModule** ↔ ZoneModule (above), ReferralModule (above); later OrderModule (upload size, payment details, hidden order limits).
- **PaperModule / ExtraModule** ↔ AdminModule (`pricing` permission, `super-admin` role for extras), later OrderModule (order lines snapshot prices / extras).
- **Shared list code** (`App\Repositories\Concerns\SortOrderQueries`, `App\Services\Concerns\ReordersRows`, `App\Http\Requests\RowActiveRequest` / `ReorderRequest`) ↔ PickupPoint, Paper, Extra, Zone lists.
- **PickupPointModule** ↔ StudentModule (`students.pickup_point_id` FK, the delete guard reads `students` incl. `deleted_at`, `Student::pickupPoint()` is `withTrashed()`), AdminModule (`pickup_points` permission + sidebar), later OrderModule (pickup choice).
- **AdminModule** ↔ every admin screen: permission names must match `PermissionsSeeder::PERMISSIONS`.
- **LayoutModule** ↔ all views: partials, `config('layoutmodule.form.*')`, the data attributes and JSON answers of `custom.js` / `datatables.js` (incl. `data-reorder` → a `PATCH {ids}` route answering `{message}`), the responsive rules and the "Student theme" section in `custom.css`. `student.main` links to `account.orders.index` / `account.orders.create` when they exist.
- **AppServiceProvider** ↔ all: `Gate::before`, `Str::humanize`, `Str::money` (`messages.ui.money`).
- **Model classes** ↔ data: `users.userable_type` / `model_has_roles.model_type` hold class names.

---

## Session log

### 2026-12-12 — Coupons (CouponModule)
- **Changed:** new CouponModule: migrations `2026_12_12_000000_create_coupons_table` / `000001_create_coupon_usages_table`; models, repositories, `CouponService` (`check()` / `redeem()` with the coupon row locked / `releaseForOrder()`, computed status, locked code / type / value after the first use); admin list / popup form (Generate) / coupon page / toggle / soft delete (`can:coupons`, sidebar group "Discounts"); `custom.js` `data-generate-code`; lang `coupons` + `ui.menu.discounts` (en + ar). Follow-ups from the user the same day: generated codes are 5 characters; `custom.js` `input[data-no-spaces]` on the code input (checked in headless Chrome with real key / paste events). Tests: `CouponsTest` (13); 88 pass. Migrated locally (rollback checked); screens checked in headless Chrome at 375 / 768 / 1024
- **Why:** User spec: coupons before the orders module, with hooks for it
- **Affects:** new CouponModule, LayoutModule (sidebar, `custom.js`: `data-generate-code`, `data-no-spaces`), lang, `modules_statuses.json`, docs/context 01 / 02 / 03
- **Commit:** pending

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
- **Commit:** pending

### 2026-12-10 — Pricing UI follow-ups, seeders, empty lists
- **Changed:** price matrix flipped (sizes × types), B&W | Color inputs side by side, small, centred, EGP addon (`messages.ui.currency`); `th[data-fit]` on every Active / status / actions column; tighter row menu items (`.row-menu`); empty lists show "no data" / "no matching results" (`emptyMessage()`, DataTables 2.0.0 bug); `PaperPricesSeeder` (100–500 by size + type place, fills empty cells); `ZonesSeeder` (51 Alexandria areas, Janaklis between Louran and Gleem); extras list price "per file / per order" + header "Delivery fee (per order)". Tests: 61 pass. Local: prices re-seeded, zones seeded and ordered
- **Why:** User requests after reviewing the pricing screens
- **Affects:** LayoutModule (`datatables.js`, `row-menu`, `custom.css`), PaperModule (matrix view, seeder), ZoneModule (seeder), ExtraModule (list), lang (en + ar), DatabaseSeeder
- **Commit:** pending

### 2026-12-10 — Pricing & settings back office
- **Changed:** new modules PaperModule (paper types / sizes CRUD + price matrix, `can:pricing`), ExtraModule (extras; `pricing` edits price / active, super-admin the rest + create / delete), ZoneModule (zones, `can:zones`, fee hidden and synced from the setting), SettingModule (super-admin grouped settings page, cached `SettingService`, hidden order-limit features behind `config('settingmodule.features.order_limits')`). PickupPointModule: `delivery_fee` (migration, form, list). StudentModule: `student_addresses.area` → `zone_id` (migration, address form zone select, profile, tests). Permission `zones`; sidebar group "Pricing & settings"; shared `SortOrderQueries` / `ReordersRows` / `RowActiveRequest` / `ReorderRequest` (PickupPoint repository / service moved to the two traits; its own requests kept), `Str::money()`; lang sections `paper_types`, `paper_sizes`, `paper_prices`, `extras`, `zones`, `settings` (en + ar). Tests: `PaperPricingTest`, `ExtrasTest`, `ZonesTest`, `SettingsTest` + updated pickup / address tests (59 pass). Migrated + seeded locally (rollback checked)
- **Why:** User spec: pricing data, delivery fees and settings before the orders module; order lines will store a snapshot of prices
- **Affects:** new Paper / Extra / Zone / Setting modules, PickupPointModule, StudentModule (address), AdminModule (permission), LayoutModule (sidebar, CSS), DatabaseSeeder
- **Commit:** pending

### 2026-12-09 — Soft deletes for students and pickup points
- **Changed:** new migrations `2026_12_09_000003_add_soft_deletes_to_students` / `_to_pickup_points`; `SoftDeletes` on `Student` / `PickupPoint`; `HasUserAccount` deletes the `users` row only on force delete; `AuthService::sendResetLink` skips a deleted userable; `Student::pickupPoint()` / `referrer()` `withTrashed()`; the pickup point delete guard ignores deleted students. Rule added to `01-overview` Conventions: decide soft deletes for every new table. Tests: 3 new + the delete-user test now force deletes (41 pass). Migrated locally
- **Why:** User: students and pickup points soft deleted; check the need for every later table
- **Affects:** StudentModule, PickupPointModule, UserModule (`HasUserAccount`, `AuthService`)
- **Commit:** pending

### 2026-12-09 — Toasts top right, profile page tweaks
- **Changed:** `toast()` in `custom.js` → SweetAlert `top-end` (right in English, left in Arabic; admin + student pages); My profile: address shown as a written block (`.st-address`, `account.address_line.*`), Edit profile button moved into the Personal details panel, saving the address returns to My profile, Address link removed from the student account menu (`student.main`, lang `student_ui.address` deleted). Profile grid: on desktop the Invite friends panel sits beside Personal details at the same height (address | balance below); phones keep details, address, invite, balance. 38 tests pass. Checkpoint: progress.md refreshed (current status, module dates / decisions, known issues)
- **Why:** User requests (toast position, profile layout)
- **Affects:** LayoutModule (`custom.js`, `student.main`, `custom.css`), StudentModule (profile, address controller)
- **Commit:** pending

### 2026-12-09 — Default address on the profile page
- **Changed:** `account.profile.show` has a "Default address" panel under the personal details, shown as one written address, not rows (user): label tag, "street, Building x, Floor y, Apt. z", area, landmark (`.st-address` in custom.css, `account.address_line.*` lang); Edit address button; empty state with Add address; saving the address goes back to My profile, and the account menu has no Address link any more (user); the Edit profile button moved from the page header into the Personal details panel header (user); `StudentAccountModuleController::show` gets it from `StudentAddressService::defaultFor`; lang `account.default_address` / `no_address` / `add_address` / `edit_address` (en + ar). New test `test_profile_shows_the_default_address` (38 pass). Checked in headless Chrome at 375 / 768 / 1024 (no sideways scroll)
- **Why:** User: show the default address on My profile in its own section
- **Affects:** StudentModule (profile page)
- **Commit:** pending

### 2026-12-09 — Student login by mobile number
- **Changed:** new migration `2026_12_09_000002_add_unique_phone_to_students`; `AuthService::loginFound()` (login a user the caller found, same type / active checks as `login()`, dummy hash check when not found); `StudentRepository::findByPhone`, `StudentService::findUserByPhone`; `LoginStudentRequest` (phone, normalized), login view (mobile field), controller; phone unique on register / profile (`StudentProfileRules::profileRules(?$studentId)`, `messages.account.phone_taken`), phone hint says it is the login (en + ar). Admin login unchanged (email). Tests: phone login, not by email, inactive, admin number refused, unique number on profile / register; `makeStudent()` gives each student its own number (37 pass). Migrated locally
- **Why:** User: students log in with their mobile number
- **Affects:** StudentModule (login, register, profile), UserModule `AuthService`
- **Commit:** pending

### 2026-12-09 — Migrations merged per table
- **Changed:** PickupPointModule: one migration `2026_12_07_000000_create_pickup_points_table` (final columns; runs before `students`). StudentModule: `create_students_table` now has the `pickup_point_id` FK and no year; removed `2026_12_08_000003` (FK), `000004` / `2026_12_09_000001` (year added / dropped), PickupPointModule `2026_12_08_000002` / `000006`. `move_student_class` (data only) and `create_student_addresses_table` kept. Local DB: `migrate:fresh --seed`, full rollback checked (super admin now has the English seeder name). 37 tests pass
- **Why:** User: one migration file for PickupPointModule, StudentModule migrations merged by table
- **Affects:** PickupPointModule, StudentModule migrations; any DB that ran the old files must be rebuilt
- **Commit:** pending

### 2026-12-09 — No year on the student forms
- **Changed:** new migration `2026_12_09_000001_drop_academic_year_from_students`; year removed from register / profile edit / profile page, `StudentProfileRules`, `StudentService` (`yearOptions()` gone), `Student` (`YEARS`, fillable, cast), both controllers; partial `college-year` → `college`; lang `auth.attributes.academic_year` + `account.years` removed (en + ar); tests updated (37 pass). Migrated locally (rollback checked)
- **Why:** User: no need for the year
- **Affects:** StudentModule (register, profile)
- **Commit:** pending
