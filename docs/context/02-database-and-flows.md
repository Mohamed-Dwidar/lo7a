# 02 — Database and flows

> State of the code on 2026-12-10. Rules (accounts, architecture, conventions) are in `01-overview.md`; this file is the data and the flows.

---

## 1. Tables

| Table | Module | Columns (besides `id`, timestamps) | Notes |
|---|---|---|---|
| `users` | UserModule | `email` (unique), `password`, `userable_type`, `userable_id`, `remember_token` | Login only. `unique(userable_type, userable_id)` |
| `students` | StudentModule | `name`, `phone` (30, null, unique; the mobile number = the student login, required on register / profile), `status` (`active` / `inactive`, index), `referral_code` (20, unique), `referred_by` (→ `students.id`, null on delete), `balance` (decimal 10,2, default 0; the referral running total: + reward on approve, 0 on payout), `first_order_id` (null, unique, no FK until `orders` exists; set once by `ReferralService::registerFirstOrder()`), `pickup_point_id` (→ `pickup_points.id`, null on delete), `deleted_at` (soft deletes) | Student-only data lives here, not in `users`. A soft-deleted student keeps his `users` row (mobile number / email stay taken); he can't log in or get a reset link, and a logged-in session is ended by `student`. Only `forceDelete()` removes the `users` row (`HasUserAccount`) |
| `student_addresses` | StudentModule | `student_id` (→ `students.id`, cascade), `label` (100, null), `zone_id` (→ `zones.id`, null in the DB, required on the form, restrict on delete; replaced the free-text `area` on 2026-12-10), `street`, `building` / `floor` / `apartment` (null), `landmark` (null), `lat` / `lng` (decimal 10,7, null), `is_default` | One `is_default` per student (kept by `StudentAddressService`). `student_id` is not fillable |
| `pickup_points` | PickupPointModule | `name`, `address`, `notes` (text, null), `lat` / `lng` (decimal 10,7, null), `delivery_fee` (decimal 10,2, default 0, on the admin form), `is_active` (index), `deleted_at` (soft deletes), `sort_order` (not on the admin form or list, set by drag and drop in the list: a new point gets max + 10, edits keep it; the list orders by it until a column is clicked) | Students only ever see active ones. `Student::pickupPoint()` is `withTrashed()`, so a student still sees a deleted college |
| `paper_types` | PaperModule | `name`, `is_active` (index), `sort_order` (drag and drop), `deleted_at` | Name unique among non-deleted |
| `paper_sizes` | PaperModule | `name` (50), `width_mm` / `height_mm` (null), `is_active` (index), `sort_order`, `deleted_at` | Name unique among non-deleted |
| `paper_prices` | PaperModule | `paper_type_id` / `paper_size_id` (restrict on delete), `price_bw` / `price_color` (decimal 10,2, null) | `unique(paper_type_id, paper_size_id)`. Null price = that option is not available; no row = neither |
| `extras` | ExtraModule | `name`, `price`, `delivery_fee` (decimal 10,2, default 0), `applies_to` (`file` / `order`), `is_active` (index), `sort_order`, `deleted_at` | `file`: price × copies of the file; `order`: once per order; `delivery_fee` added once per order if any line uses it |
| `zones` | ZoneModule | `name`, `delivery_fee` (decimal 10,2, hidden from every screen), `is_active` (index), `sort_order`, `deleted_at` | `delivery_fee` = the setting `zone_delivery_fee` (set on create, synced to all zones when the setting changes) |
| `settings` | SettingModule | `key` (100, unique), `value` (text, null), `type` (`string` / `number` / `boolean`) | Keys listed in `SettingService::DEFINITIONS` |
| `referral_payouts` | ReferralModule | `student_id` (→ `students.id`, restrict), `amount` (decimal 10,2), `method` (`cash` / `instapay` / `wallet`), `reference` (null), `notes` (text, null), `paid_by` (→ `users.id`, null on delete), `paid_at` (index) | Money log: no soft deletes, never edited. `amount` = the student's whole balance at payout time |
| `referral_rewards` | ReferralModule | `referrer_id` / `referee_id` (→ `students.id`, restrict; `referee_id` unique = one reward per referee), `order_id` (null, unique, no FK yet), `base_amount` (first order print subtotal before the referee discount, no delivery), `type` (`percent` / `fixed`), `rate` (10,2: the percent, or the fixed amount; was `percent` until `2026_12_11_000004`), `amount`, `status` (`pending` / `approved` / `paid`; `cancelled` exists but is not set by the code), `payout_id` (→ `referral_payouts.id`, null on delete) | No soft deletes; the pending reward of a cancelled first order is deleted. `index(referrer_id, status)` |
| `coupons` | CouponModule | `code` (30, unique also among deleted rows, stored upper-case), `notes` (text, null, admin only), `type` (`percent` / `fixed`), `value` (10,2), `max_discount` (null = no cap; percent only, null for fixed), `min_order_amount` (null = any), `first_order_only`, `usage_limit` (null = unlimited, total), `per_student_limit` (null = unlimited, default 1), `starts_at` / `expires_at` (date, null; whole days), `is_active` (index), `deleted_at` | Status is computed, not stored (Off / Expired / Used up / Scheduled / Active) |
| `coupon_usages` | CouponModule | `coupon_id` (→ `coupons.id`, restrict), `student_id` (→ `students.id`, restrict), `order_id` (null, unique, no FK yet), `base_amount` (print + extras, no delivery), `discount` | One row per order that used a coupon. No soft deletes; deleted when the order is cancelled. `index(coupon_id, student_id)` |
| `admins` | AdminModule | `name`, `phone` (30, null), `status` (`active` / `inactive`, index) | |
| `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions` | AdminModule | spatie/laravel-permission defaults (guard `web`) | Roles attach to `User` |
| `password_reset_tokens`, `sessions` | root (`0001_01_01_000000`) | Laravel defaults | The default `users` table was removed from this migration |
| `cache`, `jobs` | root | Laravel defaults | |

### Relationships
- `User` → `userable` (morphTo through `SafeMorphHelper`: an unknown / empty type reads as `null` instead of failing).
- `Student` / `Admin` → `user()` (morphOne, from `HasUserAccount`). Deleting the userable also deletes its `User`.
- `Student` → referrer (`referred_by` → `students.id`, `withTrashed()`).
- `Student` → `pickupPoint()` (belongsTo `PickupPoint`), `addresses()` (hasMany `StudentAddress`). `PickupPoint` has no relation back (PickupPointModule doesn't import StudentModule).
- `StudentAddress` → `zone()` (belongsTo `Zone`, `withTrashed()`). `Zone` has no relation back.
- `ReferralReward` → `referrer()` / `referee()` (`Student`, `withTrashed()`), `payout()`. `ReferralPayout` → `student()` (`withTrashed()`), `paidBy()` (`User`), `rewards()`. `Student` has no relation to them (StudentModule doesn't import ReferralModule).
- `PaperPrice` → `paperType()` / `paperSize()` (`withTrashed()`).
- `Coupon` → `usages()`. `CouponUsage` → `coupon()` / `student()` (`withTrashed()`). `Student` has no relation to them (StudentModule doesn't import CouponModule).
- `User` → roles / permissions (spatie `HasRoles`). An admin has exactly one role.

### Stored class names
- `users.userable_type` = `Modules\StudentModule\app\Models\Student` or `Modules\AdminModule\app\Models\Admin`.
- `model_has_roles.model_type` = `Modules\UserModule\app\Models\User`.
- Example of a class-move migration: `2026_12_08_000001_move_student_class_to_student_module`.

---

## 2. Migrations per module

One file per table (merged on 2026-12-09, before any deploy, with `migrate:fresh --seed`). From now on a change to a table that already ran is a new migration.

| Module | File | What |
|---|---|---|
| PickupPointModule | `2026_12_07_000000_create_pickup_points_table` | `pickup_points` (the module's only migration; runs first because `students` has a FK to it) |
| UserModule | `2026_12_07_000001_create_users_table` | `users` |
| StudentModule | `2026_12_07_000002_create_students_table` | `students`, with the FK `pickup_point_id` (null on delete) |
| StudentModule | `2026_12_08_000001_move_student_class_to_student_module` | Data only: rewrites `users.userable_type` from the old UserModule class to the StudentModule class (and back in `down()`) |
| StudentModule | `2026_12_08_000005_create_student_addresses_table` | `student_addresses` |
| StudentModule | `2026_12_09_000002_add_unique_phone_to_students` | `unique(phone)` (students log in with it) |
| StudentModule | `2026_12_09_000003_add_soft_deletes_to_students` | `students.deleted_at` |
| PickupPointModule | `2026_12_09_000003_add_soft_deletes_to_pickup_points` | `pickup_points.deleted_at` |
| SettingModule | `2026_12_10_000000_create_settings_table` | `settings` |
| ZoneModule | `2026_12_10_000001_create_zones_table` | `zones` (before the address change) |
| PaperModule | `2026_12_10_000002_create_paper_tables` | `paper_types`, `paper_sizes`, `paper_prices` |
| ExtraModule | `2026_12_10_000003_create_extras_table` | `extras` |
| StudentModule | `2026_12_10_000004_replace_area_with_zone_on_student_addresses` | adds `zone_id` (FK restrict), drops `area` (existing rows get `null`) |
| PickupPointModule | `2026_12_10_000005_add_delivery_fee_to_pickup_points` | `pickup_points.delivery_fee` |
| ReferralModule | `2026_12_11_000000_add_first_order_id_to_students` | `students.first_order_id` (null, unique) |
| ReferralModule | `2026_12_11_000001_create_referral_payouts_table` | `referral_payouts` |
| ReferralModule | `2026_12_11_000002_create_referral_rewards_table` | `referral_rewards` (after payouts: FK `payout_id`) |
| ReferralModule | `2026_12_11_000003_move_referral_percent_settings_to_type_value` | Data only: `referee_discount_percent` / `referrer_reward_percent` → `*_type = percent` + `*_value`, old keys deleted (`down()` puts them back; a fixed amount becomes 0) |
| ReferralModule | `2026_12_11_000004_add_type_and_rate_to_referral_rewards` | `percent` → `rate` (decimal 10,2) + `type` (default `percent`) |
| CouponModule | `2026_12_12_000000_create_coupons_table` | `coupons` |
| CouponModule | `2026_12_12_000001_create_coupon_usages_table` | `coupon_usages` (FKs to `coupons` / `students`) |
| AdminModule | `2026_12_07_000002_create_admins_table` | `admins` |
| AdminModule | `2026_12_07_000003_create_permission_tables` | spatie tables |
| root | `0001_01_01_000000/1/2` | reset tokens + sessions, cache, jobs |

---

## 3. Seeders

`DatabaseSeeder` → `AdminModuleDatabaseSeeder`, `PickupPointModuleDatabaseSeeder`, `SettingModuleDatabaseSeeder`, `ZoneModuleDatabaseSeeder` (after the settings), `PaperModuleDatabaseSeeder` (types / sizes, then prices), `ExtraModuleDatabaseSeeder` (all safe to run again):
- **`PermissionsSeeder`**: creates `orders, students, pricing, coupons, referrals, ratings, content, admins, pickup_points, zones` (`PermissionsSeeder::PERMISSIONS`) and the `super-admin` role with no permissions. It is safe to run again. Labels are in `messages.permissions`.
- **`SuperAdminSeeder`**: creates `admin@lo7a.net` / `password` with name "Super Admin" and role `super-admin`. It is skipped if the email already exists. Change the password after the first login.

- **`PickupPointsSeeder`**: the colleges Alex Engineering (Shatby), Arab Academy (Abu Qir), Fine Arts (Gleem), Pharos University (Alexandria), active, sort 10–40. A name that exists is skipped.

- **`SettingModuleDatabaseSeeder`**: `SettingService::seedDefaults()` writes each missing key with its default (zone fee 0, max file 50 MB, empty contact / payment, hidden features off, referral program off with 0% / no cap / no minimum); saved values are kept.
- **`PaperSeeder`**: types Plain, Semi-glossy, Glossy; sizes A0–A4 with their mm sizes. An existing name is skipped.
- **`PaperPricesSeeder`** (after `PaperSeeder`): starting prices 100–500 EGP. B&W = size base (A4 100, A3 140, A2 200, A1 280, A0 360) + 20 per place in the type order; color = B&W + 25% rounded to 5; both capped at 500. Sizes not named A0–A4 are skipped; a cell that already has a row is kept.
- **`ExtrasSeeder`**: "Foam board mounting" (`file`, price 0, delivery fee 0).
- **`ZonesSeeder`**: 51 Alexandria areas (west → east, then inland / outskirts), active, each with the current `zone_delivery_fee`. An existing name is skipped.

Students have no seeders or factories. Tests create students with `StudentService::register`, colleges with `makeCollege()` and zones with `makeZone()` / `zoneId('name')` (`Tests\Concerns\CreatesAccounts`).

---

## 4. Middleware and redirects

| Alias | Where | Behaviour |
|---|---|---|
| `student` | `/account/*` (StudentModule) | Guest → `login`; inactive → logged out and sent to `login` with `messages.auth.inactive`; other userable → 403 |
| `admin` | All of `/admin/*` except the login page (AdminModule) | Guest → `admin.login`; not an Admin → 403; inactive → logged out and sent to `admin.login` with `messages.admins.inactive` |
| `role` / `permission` | spatie (registered in `bootstrap/app.php`) | Admins / Roles screens: `role:super-admin`. New screens: `can:<permission>` |
| `guest` | Login / register / password pages | A logged-in user goes to their own home (`$userable->homeRoute()`) |

`Gate::before` (`AppServiceProvider`) returns true for `super-admin`. Guests are redirected by path: `/admin*` → `admin.login`, anything else → `login`.

---

## 5. Flows

### Register (student)
`GET register` (`?ref=CODE` fills the referral code, upper-cased; college cards from `PickupPointService::activePoints()`) → `POST register.store` (throttle 10/min, `RegisterStudentRequest`, only `validated()` is used) → `StudentService::register`, in one transaction:
1. Look up the referrer by code.
2. Create the `Student` (active, new 8-char code without look-alike characters, `referred_by`, `pickup_point_id`, `phone`).
3. Create its login with `UserService::createFor($student, email, password)`.

Validation shared with the profile form (`Concerns\StudentProfileRules`): `phone` = Egyptian mobile `^01[0125]\d{8}$` after dropping spaces / dashes, unique in `students` (the profile ignores the student's own row; `messages.account.phone_taken`); `pickup_point_id` must be in `activePointIds()` (an inactive point is rejected).

Then the student is logged in and sent to `account.profile.show` with `messages.auth.registered`. `userable_type` is never read from the request.

### Student account (`/account/*`, `student` middleware, normal POST forms + redirect + `success` flash)
- `account.dashboard` (`/account`) → redirect to `account.profile.show` (until the orders module).
- `account.profile.show` panels: personal details, default address (`StudentAddressService::defaultFor`, shown as one written address: label tag, street + building / floor / apartment line, area, landmark; Edit / Add → `account.address.edit`), referral code + link, balance.
- `account.profile.show` / `edit` / `update` (PUT): name, email (unique in `users` except the student's own login), mobile number, college → `StudentService::updateProfile` (student + `UserService::update` email, one transaction). Balance, referral code and status are never taken from the form.
- `account.password.edit` / `update` (PUT): `current_password:web`, new password min 8 + confirmed → `StudentService::changePassword`; the session is regenerated.
- `account.address.edit` / `update` (PUT): the zone is a select of `ZoneService::activeZones()` and must be one of them (`messages.account.zone_invalid`); `StudentAddressService::saveDefault` creates the default address or updates it, then clears `is_default` on every other address of the student (transaction), and goes back to `account.profile.show` with `messages.account.address_saved`.

### Login
- **Student (mobile number + password):** `POST login.store` (`LoginStudentRequest`, spaces / dashes dropped) → `StudentService::findUserByPhone()` → `AuthService::loginFound($request, $user, $password, $remember, Student::class)`. A missing number still costs one hash check. Errors go under `phone`. The email is only for password reset.
- **Admin (email + password):** `POST admin.login.store` → `AuthService::login($request, $credentials, $remember, Admin::class)`.
- Both are throttled to 10/min.
- `login()` / `loginFound()` return `null` on success; otherwise an error message, and the user is logged out again:
  - wrong password, wrong userable type or missing userable → `auth.failed`
  - inactive → `messages.auth.inactive`
- On success the session is regenerated and the user goes to the intended page (default: `account.dashboard` / `admin.dashboard`).

### Password reset (students only)
1. `password.request` shows the form; `POST password.email` (throttle 5/min).
2. `AuthService::sendResetLink($email, Student::class)` sends the link only if the email belongs to a Student that is not soft-deleted. The answer is the same whether the email exists or not.
3. `password.reset/{token}` shows the reset form; `POST password.update` → `AuthService::resetPassword` (new password + new remember token, `PasswordReset` event).
4. The user goes to `login` with the success status.

The email is Laravel's default notification. Admins have no reset page.

### Logout
`POST account.logout` → `login`. `POST admin.logout` → `admin.login`. Both use `AuthService::logout`, which logs out, invalidates the session and regenerates the token.

### DataTables lists (admin)
- **Page:** `GET …index` renders the list page. The `<table data-datatable data-url=…data>` loads rows from `GET …data`.
- **Controller:** `data()` → private `table($filters, $id = null)`, built from `Service::listQuery()` with yajra `DataTables::eloquent`. It applies:
  - search over a few columns, plus the extra filters (e.g. `status`)
  - `setRowId('row-{id}')` and `orderColumn` for joined columns
  - HTML columns (`status_html`, `actions`) from partials, listed in `rawColumns`, and everything else escaped
  - `only([...])` to limit what is returned
- **One row after a change:** `row($request, $id)` reuses `table()` with the list's current filters (`list[...]`). It returns `null` when the record no longer matches them.

### Popup + ajax forms (create / edit / delete)
1. A link with `data-modal` loads `create` / `edit` by ajax. The view uses `@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')`, so the same URL also works as a full page.
2. The `form[data-ajax]` (with an optional `data-confirm*` prompt) is sent by fetch. The controller answers JSON:
   - store: `{message, reload: true, redirect}`
   - update: `{message, row, redirect}`
   - delete: `{message, row: null, redirect}`
   - a business rule is broken: `{message}` with status 422
3. Form Request errors (422) appear under the matching `[data-field]`.

### Pickup points (`can:pickup_points`)
- Same list / popup pattern as Admins. Filters: search (name / address / notes), `status` (`active` / `inactive` → `is_active`).
- `PATCH admin.pickup_points.active` (row toggle) → `PickupPointService::setActive`, answers `{message, row}`.
- `PATCH admin.pickup_points.reorder` (drag and drop, `ids[]`) → `PickupPointService::reorder`: the sent points swap the `sort_order`s they already had (so points on other pages / filtered out keep their place); if those values repeat, every point is first renumbered 10, 20, 30 … in its current order. Answers `{message}`.
- Delete (soft): `deleteOne()` returns `messages.pickup_points.in_use` (422) when a student who is not deleted has the point.

### Paper types / sizes and the price matrix (`can:pricing`)
- Types and sizes: same list / popup pattern as pickup points (search by name, status filter, row toggle `PATCH …active`, drag and drop `PATCH …reorder`). Delete (soft) → 422 `messages.paper_{types,sizes}.in_use` when a `paper_prices` row uses it.
- `GET admin.paper_prices.edit`: rows = non-deleted sizes, columns = non-deleted types, each type a B&W | Color pair of small inputs side by side (inactive ones get a badge), inputs `prices[typeId][sizeId][bw|color]`. `PUT admin.paper_prices.update` (`data-ajax`) → `PaperPriceService::saveMatrix`: in one transaction, every (type, size) pair of the matrix is saved; both empty → the row is deleted, else `updateOrCreate`; unknown / deleted ids are ignored. Answers `{message}`. Validation errors name the cell ("Plain A1 (B&W)") and show at the top of the form.

### Extras (`can:pricing`, parts super-admin)
- List / toggle / reorder / edit: `can:pricing`. `create` / `store` / `destroy`: also `role:super-admin`.
- `ExtraService::editableFields($user)`: super-admin → name, applies_to, delivery_fee, price, is_active; else price, is_active. `ExtraRequest` validates only those (so `validated()` holds nothing else) and `ExtraService::update()` drops any other key again. The edit form shows the locked fields as text.

### Zones (`can:zones`)
- Same list / popup pattern (name, active; search, status filter, toggle, drag and drop). `delivery_fee` is never on a form, in the list JSON or on a page.
- `store` → `ZoneService::create($data, SettingService::get('zone_delivery_fee'))`. Delete (soft) → 422 `messages.zones.in_use` when an address of a non-deleted student has the zone.

### Settings (super-admin)
- `GET admin.settings.edit`: one form, a section per group of `SettingService::groups()` (fields built from `DEFINITIONS`: number / tel / text / checkbox). `PUT admin.settings.update` (`data-ajax`, `SettingRequest` = the rules of the visible keys) → `SettingService::set()`: upserts the keys in a transaction, clears the cache; if `zone_delivery_fee` changed → `ZoneService::syncDeliveryFee()` on every zone (soft-deleted too). Answers `{message}`.
- Pages: a definition's `page` (`site` by default, `referrals`) says which screen edits it; `visibleDefinitions($page)` / `groups($page)` filter by it, so each screen validates and saves only its own keys. The fields are rendered by `settingmodule::admin.settings.partials.groups`. `nullable` definitions store an empty value as `null` and `get()` returns `null` (e.g. `referee_discount_max`: null = no cap). Screen hints in a definition: `options` (a select, labels `messages.settings.options.*`), `money` / `unit` (the addon), `unit_from` (the addon is % or EGP following that percent | fixed select), `show_if` (a `data-show-if` condition on the field box).
- `get($key)` reads the cached `[key => value]` (`settingmodule.settings`, forever until a save) and casts by type; a missing key gives its default.
- Hidden features (`feature => 'order_limits'`): left out of `visibleDefinitions()` (so not rendered, not validated, not saved from the screen) while `config('settingmodule.features.order_limits')` is false; `minOrderAmount()` / `freeDeliveryThreshold()` return null then. Free delivery, when on, removes all delivery fees of the order (base + extras), not the extras' prices.

### Roles and admins (super-admin only)
- **Admins CRUD:** the list joins `users` for the email; the form has name / email / phone / role / password / status. The services stop:
  - deleting or deactivating yourself
  - removing your own `super-admin` role
  - leaving no active super-admin
- **Roles CRUD:** a name plus a checkbox list of permissions. The `super-admin` role can't be edited or deleted. A role that is still assigned can't be deleted.

### Referrals (`can:referrals`; super-admin passes it)
- **Settings** (`SettingService`, page `referrals`, `GET / PUT admin.referrals.settings.*`, `ReferralSettingRequest`): `referrals_enabled`, `referee_discount_type` / `referee_discount_value`, `referee_discount_max` (null = no cap; percent only, the form shows it only while the type is percent), `referrer_reward_type` / `referrer_reward_value`, `referrer_min_order_amount` (null = any; for both types), `balance_usable_on_orders` (no logic yet). A `*_type` is `percent` or `fixed`; a percent value is at most 100 (`ReferralSettingRequest`). The old `referee_discount_percent` / `referrer_reward_percent` keys were moved to type `percent` + value by `2026_12_11_000003` and removed.
- **Order hooks** (`ReferralService`, called by nothing yet; the order phase wires them):
  - `refereeDiscount($student, $printSubtotal, $hasCoupon)`: 0 when off, coupon used, `first_order_id` already set, or no referrer (null or soft-deleted); percent: of the print subtotal, capped by `referee_discount_max`; fixed: the value. Never more than the print subtotal.
  - `registerFirstOrder($referee, $orderId, $printSubtotal)`: in a transaction, locks the student; only when `first_order_id` is null: sets it (whatever else happens), then creates a `pending` reward if the program is on, the referrer is active, the subtotal reaches the minimum and the amount > 0. Amount = percent of the subtotal or the fixed value; the row keeps `type` + `rate`.
  - `approveForOrder($orderId)`: the caller checks the order is Delivered AND Paid; `pending` → `approved` + `students.balance += amount` (one transaction).
  - `cancelForOrder($orderId)` → bool: if it is a student's first order, `first_order_id` → null and its pending reward is deleted, so the next order is the first one again (discount + new reward). If the order's reward is approved / paid nothing is touched (`first_order_id` kept).
  - `payout($student, $method, $reference, $notes, $admin)`: locks the student; null when the balance is 0; else a `referral_payouts` row with the whole balance, the student's `approved` rewards → `paid` (+ `payout_id`), balance → 0 (one transaction).
- **Admin:** `admin.referrals.index` (referrers = students with at least one referee, deleted referees and referrers counted; columns: referrals count, approved total (approved + paid), paid total (sum of payouts), balance; filter `balance=yes`); `admin.referrals.show` (referees, rewards, payouts); `admin.referrals.payout.create` (popup, amount read-only) → `POST payout.store` (`ReferralPayoutRequest`: method / reference / notes; the amount is never sent; `data-confirm`) → `{message, reload, redirect}` or 422 `messages.referrals.nothing_to_pay`; `admin.referrals.payouts.index` (DataTables log, method filter).
- **Student:** `account.referrals.index` (own data only): code + link (copy, WhatsApp share `wa.me/?text=`), "how it works" built from the settings, referees (first name, registration date, status `registered` / `ordered` (`first_order_id` set) / `rewarded` (reward approved or paid)), rewards, payouts, balance.

### Coupons (`can:coupons`; super-admin passes it)
- **Order hooks** (`CouponService`, called by nothing yet; the order phase wires them). Base = the order's print + extras subtotal (no delivery):
  - `check($student, $code, $base, ?$orderId)` → `['coupon', 'discount', 'error']`. The code is trimmed + upper-cased. Checks in this order, the first failure is the `error` (`messages.coupons.errors.*`): not found (also deleted), inactive, not started (`starts_at` after today), expired (after the end of `expires_at`), used up (`usage_limit` reached), already used (the student reached `per_student_limit`), first order only (`students.first_order_id` set and not this order), min order (base < `min_order_amount`, the message names the amount).
  - Discount: percent = value % of the base, capped by `max_discount`; fixed = value; never more than the base (2 decimals).
  - `redeem($student, $code, $orderId, $base)` → the discount: in a transaction, reads the coupon row `lockForUpdate`, runs the same checks (so two orders can't take the last use), stores the `coupon_usages` row. Refused → `ValidationException` (key `coupon`), which rolls back the caller's transaction. Called again for the same order and coupon → the stored discount, nothing new.
  - `releaseForOrder($orderId)` → bool: deletes the order's usage row (the use no longer counts).
  - With a coupon the referral discount is 0 (`ReferralService::refereeDiscount(..., hasCoupon: true)`); the order screen shows `messages.coupons.referral_removed` when the student had it.
- **Admin:** `admin.coupons.index` (DataTables; search code / notes, filters `status` (`CouponRepository::whereStatus()`: off = inactive; expired; used_up; scheduled; active = the rest, in that priority) and `type`; columns code (link to the page, "First order" badge), discount, uses, valid dates, status badge, active toggle `PATCH …active`), `create` / `edit` (popup lg, `CouponRequest`: code upper-cased, `^[A-Z0-9_-]+$`, unique counting deleted coupons; percent value ≤ 100; `max_discount` only for percent; `expires_at` ≥ `starts_at`) → `{message, reload}` / `{message, row, redirect: show}`; `admin.coupons.show` (summary + settings + uses table); `DELETE` (soft) → `{message, row: null, redirect}`.
- **Locked fields:** once the coupon has a usage, `CouponService::lockedFields()` = code, type, value: `CouponRequest` leaves their rules out (so `validated()` never holds them), `update()` drops them again, and the form shows them as text.

