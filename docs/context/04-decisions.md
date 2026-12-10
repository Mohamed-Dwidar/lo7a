# 04 — Decisions

> Why each module works the way it does, and what depends on what. NOT auto-loaded: read only the section of the module you touch (`grep -n "^##" docs/context/04-decisions.md`).
> Rules for the whole project: `01`. Tables / flows: `02`. Views: `03`. Edit a decision in place when it changes.

---

## Module decisions

### Architecture (cross-cutting)
- Strict layering (user). Repositories have no interfaces yet.

### LayoutModule
- Admin keeps the template shell (`main` + sidebar). Students have their own look (user): top navbar, no sidebar, grid-paper background, sharp corners; the template's `script.js` / `theme.js` are not loaded there.
- i18next / multi-lang.js are not loaded (texts come from the Laravel lang files).
- The logo is always the shared `partials.logo`; a new logo file with other margins needs new crop numbers in `.brand-logo` / `.brand-logo--h`.

### UserModule (shared account code)
- `HasUserAccount` deletes the `users` row only on a force delete; a soft-deleted userable keeps it (login refused, no reset link).
- UserModule imports no userable module (user): no `isAdmin()` / `isStudent()`; callers use `hasUserableType(X::class)`.
- `userable_type` / `userable_id` are not fillable; they are set only through `$userable->user()->create()`.
- The default `0001_01_01_000000` migration keeps only `password_reset_tokens` + `sessions`.

### StudentModule
- Soft deleted (user): the row and its login stay, the mobile number / email stay taken, no login / reset; only a force delete removes the `users` row.
- Split from UserModule (user). No department, no year (user; `academic_year` dropped 2026-12-09).
- Mobile number (was "WhatsApp number", renamed by the user) = `students.phone`, Egyptian mobile `01[0125]` + 8 digits (spaces / dashes dropped), unique: it is the student login (user). The email stays for password reset.
- College must be an active pickup point, on register and on the profile.
- The address zone must be an active zone (`ZoneService::activeZoneIds()`); a deleted zone still shows on an old address (`withTrashed()`).
- Admin side (2026-12-10): every order counts in "Orders" / "Total paid" (cancelled too); Due leaves cancelled orders out, refunds include them. Parts of the student page follow the other permissions: orders table `orders`, referral page link `referrals`, coupon links `coupons`. Delete only on the student page, soft, refused with any order / reward (either side) / payout / coupon use. The friend's code is set only when adding.
- StudentModule reads `orders`, `coupon_usages` and the referral tables through the tables (`StudentRepository`), it never imports those modules; the orders table on the student page is the view `ordermodule::admin.orders.partials.table`.
- One default address per student, enforced in `StudentAddressService`; the student pages edit only the default one. lat / lng are stored but not on the form yet (maps later).
- My profile (user): on desktop Personal details | Invite friends side by side at the same height, then Default address | Balance (phones: details, address, invite, balance); Edit profile / Edit address buttons inside their panels; the address is a written block, not rows; saving the address returns to My profile; no Address link in the account menu.
- Admin list: zero amounts muted, a balance > 0 bold accent (`moneyHtml()` in the controller); amber is kept for Due.

### AdminModule
- The Admins / Roles screens are super-admin only (user), so the `admins` permission isn't used yet. Permissions added: `pickup_points`, `zones` (2026-12-10).
- My account (user, 2026-12-11): any admin; the alert switches are only on this page, not in the header bar or the account menu. Preferences are per admin (default on), what the browser allows stays in the browser.

### PickupPointModule
- Admin-managed (user). No type, no spot details (user): every active point is offered to students (`activePoints()`). `notes` are admin-only for now.
- Sort order is not on the form or list (user): set by dragging rows (`admin.pickup_points.reorder`, the dragged rows swap their own sort orders); a new point goes last; no hint text above the list (user).
- Soft deleted (user). A point used by a student who isn't deleted can't be deleted (422, "deactivate it instead"); the check reads `students` through the table so the module doesn't import StudentModule. Students still see a deleted college (`withTrashed()`).

### PaperModule (`can:pricing`)
- An empty price = that option is not available (user); a cell with both empty has no row. Every pair of the matrix is saved on submit (a missing pair is emptied); deleted / unknown ids are ignored.
- The matrix shows inactive types / sizes (badge), not deleted ones.
- Types / sizes soft deleted; one used in `paper_prices` can't be deleted (422, "deactivate it instead"). Sort order set by dragging (same as pickup points).

### ExtraModule (`can:pricing` + super-admin)
- `file`: price × boards of that file (pages × copies, every page is a board; 2026-12-13); `order`: price once per order. `delivery_fee` is added to the order's delivery fee ONCE if any line uses the extra (user).
- Super-admin only (user): create, delete, edit name / applies_to / delivery_fee (routes `role:super-admin` for create / store / destroy). `pricing`: list + price / is_active only, enforced in `ExtraRequest` (rules limited to `ExtraService::editableFields()`) and `ExtraService::update()` (drops the other keys); the form shows the other fields as text.
- Soft deleted, no delete guard yet (no orders).
- The list shows the price with its unit ("40.00 EGP per file" / "per order", `extras.price_per.*`) and the header "Delivery fee (per order)" (user). The Applies to column is still there (asked the user whether to drop it, no answer yet).

### ZoneModule (`can:zones`)
- `delivery_fee` is hidden from every screen and JSON, also for super-admin (user). A new zone gets the setting `zone_delivery_fee`; changing that setting updates ALL zones (soft-deleted too) through `SettingService::set()` → `ZoneService::syncDeliveryFee()`. The zone forms never take it.
- Soft deleted. A zone used by an address of a student who isn't deleted can't be deleted (422); the guard reads `student_addresses` + `students` through the tables (no StudentModule import).
- Seeder (user, 2026-12-10): 51 Alexandria areas with the setting fee (`ZonesSeeder`, skips existing names); the list order = the seeder order (user placed Janaklis between Louran and Gleem; the user spells it "Janaklis").

### SettingModule (super-admin)
- The keys, types, groups, defaults and validation live in `SettingService::DEFINITIONS`; the page and `SettingRequest` are built from the visible ones.
- Hidden features: see "Current status" (gated by `config('settingmodule.features.order_limits')`).
- Pages (2026-12-11): a definition's `page` (`site` default / `referrals`) picks its screen; the referral keys live in `DEFINITIONS` but are edited on the Referral settings page (`can:referrals`), never on the site page. `nullable` definitions store empty as null (no cap / no minimum). The fields of both pages come from `settingmodule::admin.settings.partials.groups`.
- **Hidden features (code + DB only, 2026-12-10):** settings `min_order_enabled`, `min_order_amount`, `free_delivery_enabled`, `free_delivery_threshold`. Never shown, saved from the screen or applied while `config('settingmodule.features.order_limits')` is false (`SettingService::minOrderAmount()` / `freeDeliveryThreshold()` return null). Free delivery, once enabled, removes ALL delivery fees of the order (zone / pickup point fee + extras' delivery fees), not the extras' prices.

### ReferralModule (`can:referrals`)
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

### CouponModule (`can:coupons`)
- Base = print + extras subtotal (no delivery). Percent capped by `max_discount` (null = no cap, saved null for fixed); fixed never more than the base.
- Valid: active, not deleted, today within starts_at .. expires_at (whole days, end of the last day), total uses < `usage_limit`, the student's uses < `per_student_limit` (null = unlimited), `first_order_only` → `students.first_order_id` null (or equal to the order being redeemed, so the call order with `registerFirstOrder()` doesn't matter), base ≥ `min_order_amount`. Each refusal has its own message; the first failing check wins (not found, inactive, not started, expired, used up, already used, first order only, min order).
- A use counts when the order is created (`redeem()`); a cancelled order deletes its usage row (frees the use).
- Coupon + referral discount never together: the coupon wins (ReferralService already returns 0 with `hasCoupon`).
- Once a coupon has uses, code / type / value are locked: left out of `CouponRequest` rules and dropped by `CouponService::update()`; the form shows them as text with a hint. Dates, limits, min order, max discount, notes, flags stay editable.
- Codes (user, 2026-12-12): Generate makes 5 characters without look-alikes (`data-length="5"`; `CouponService::newCode()` also 5); the code input takes no spaces (`data-no-spaces`: the space key does nothing, pasted spaces are removed); the server still refuses spaces (`^[A-Z0-9_-]+$`, 3–30 chars for typed codes).
- A deleted coupon's code stays taken (DB unique index, validation counts deleted rows) and isn't found by `check()`.
- The status filter / badge is computed (no column): Off (inactive) > Expired > Used up > Scheduled > Active (`CouponRepository::whereStatus()` = `CouponService::status()`).
- No seeder (coupons are made by the admins).

### OrderModule
- Prices per page: line print = unit × pages × copies; file extras = price × pages × copies (every page is a board, user); order extras once. Discount: coupon (on print + extras) OR referral (on print); delivery = destination fee + each used extra's delivery fee once.
- The summary shows only `account.orders.quote`; `place()` recomputes everything from the stored page counts (the browser count is never trusted unless no server counter could read the file).
- Money records: no soft deletes on any order table; orders are cancelled, never deleted.
- Delivery times: 30-minute slots all day, 24/7 (`ordermodule.delivery_hours` 00:00–23:30, user 2026-12-16), ≥ now + `min_lead_hours`, ≤ 60 days (`max_days_ahead`). The address on an order is a snapshot typed / prefilled from the default address (the default address itself is not changed).
- Student cancel only in `files_received` (read by key); it frees the coupon use and resets the referral first order.
- Statuses are a table (user, 2026-12-14): code compares keys (`OrderStatus::*`), never ids; labels stay in the lang files by key; colors / icons / tracker steps come from the table. Every status display uses the one badge partial.
- The order form is sent by fetch (`orders.js`), so uploaded files are kept on a validation error; errors show at `data-field` (the error key or its parent key).
- Payment (user, 2026-12-17): the state is derived from `paid_amount` and `total`, no stored status; the referral reward needs Delivered AND `paid_amount` ≥ `total` (a refund owed counts as fully paid).
- Ledger (user, 2026-12-10): money moves are rows of `order_payments`, never edited; a mistake ("Mark as unpaid") is a refund row on the day it is undone, so past days never change.
- Admin (2026-12-17): status changes are free in every direction; notes in the log are rows with from = to; a page fix uses the order's snapshots only; an approved reward is never taken back; purge "older than" counts from the last real status change.
- Admin list: the default sort is by position (`[[2, "asc"]]` in `index`); move it with the Delivery time column.
- The orders table of one student: `student_id` is part of the query scope, so `recordsTotal` counts only that student.
- The "Edit pages" button is hidden for now; "Check pages" of unverified files stays (asked the user whether to hide it too, no answer yet).
- smalot/pdfparser is used only up to 30 MB, with a memory guard.

### DashboardModule
- Two charts, not one with two axes: a count and an amount don't share a scale. The numbers are also in a table under them.
- "Due" (user, 2026-12-10) = delivered orders not fully paid (unpaid ones too) + active orders paid in part; "Expected" = active orders without a payment; one rule for the dashboard and the list's Due filter (`OrderRepository::whereDue()`). So a delivered unpaid order is in both the Unpaid and Due filters, and a not collected order is in neither number. The admin student page keeps its own wider Due (every unpaid rest, not cancelled).
- Chart.js is a local copy because the template's assets in the repo have no chart library.

---

## Dependencies map

> Read the line of the module before editing anything it shares.

- **UserModule** ↔ StudentModule + AdminModule:
  - shared `users` table, userable class names, `AuthService` login / reset, `HasUserAccount`, shared `auth` texts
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
- **DashboardModule** ↔ OrderModule (`OrderStatsService`, `status-badge` + admin `delivery-time` partials, `.order-page` / `.status-tabs` CSS), StudentModule (`StudentAdminService::countRegistered()`), ReferralModule (`ReferralService::balancesTotal()`), AdminModule (permissions `orders`, `students`, `referrals`; `Admin`'s home route is `admin.dashboard`), LayoutModule. `OrderStatsRepository::refundTotal()` repeats `Order::refundAmount()` in SQL, like `StudentRepository::orderTotals()`: change them together.
- **New-order alerts:** `admin.main` / `header` / `menu-item` (LayoutModule) ↔ OrderModule (`admin.orders.poll`, partials `alert-{script, card, switch, banner}`) ↔ AdminModule (`admins.alert_*`, `admin.account.alerts`, My account includes `alert-card`) + `order-alerts.js` + `js.new_order.*` + `orders.alerts.*`.
- **AppServiceProvider** ↔ all: `Gate::before`, `Str::humanize`, `Str::money` (`ui.money`), `Str::fileSize`, `Str::date` / `dateTime` / `shortDate` (`ui.formats`; student order pages, referral tables).
- **Model classes** ↔ data: `users.userable_type` / `model_has_roles.model_type` hold class names.
