# 02 — Database and flows

> State of the code on 2026-12-17. Rules (accounts, architecture, conventions) are in `01-overview.md`; this file is the data and the flows.

---

## 1. Tables

| Table | Module | Columns (besides `id`, timestamps) | Notes |
|---|---|---|---|
| `users` | UserModule | `email` (unique), `password`, `userable_type`, `userable_id`, `remember_token` | Login only. `unique(userable_type, userable_id)` |
| `students` | StudentModule | `name`, `phone` (30, null, unique; the mobile number = the student login, required on register / profile), `status` (`active` / `inactive`, index), `referral_code` (20, unique), `referred_by` (→ `students.id`, null on delete), `balance` (decimal 10,2, default 0; the referral running total: + reward on approve, 0 on payout), `first_order_id` (null, unique, → `orders.id` null on delete since `2026_12_13_000005`; set by `ReferralService::registerFirstOrder()`, cleared when that order is cancelled), `pickup_point_id` (→ `pickup_points.id`, null on delete), `deleted_at` (soft deletes) | Student-only data lives here, not in `users`. A soft-deleted student keeps his `users` row (mobile number / email stay taken); he can't log in or get a reset link, and a logged-in session is ended by `student`. Only `forceDelete()` removes the `users` row (`HasUserAccount`) |
| `student_addresses` | StudentModule | `student_id` (→ `students.id`, cascade), `label` (100, null), `zone_id` (→ `zones.id`, null in the DB, required on the form, restrict on delete; replaced the free-text `area` on 2026-12-10), `street`, `building` / `floor` / `apartment` (null), `landmark` (null), `lat` / `lng` (decimal 10,7, null), `is_default` | One `is_default` per student (kept by `StudentAddressService`). `student_id` is not fillable |
| `pickup_points` | PickupPointModule | `name`, `address`, `notes` (text, null), `lat` / `lng` (decimal 10,7, null), `delivery_fee` (decimal 10,2, default 0, on the admin form), `is_active` (index), `deleted_at` (soft deletes), `sort_order` (not on the admin form or list, set by drag and drop in the list: a new point gets max + 10, edits keep it; the list orders by it until a column is clicked) | Students only ever see active ones. `Student::pickupPoint()` is `withTrashed()`, so a student still sees a deleted college |
| `paper_types` | PaperModule | `name`, `is_active` (index), `sort_order` (drag and drop), `deleted_at` | Name unique among non-deleted |
| `paper_sizes` | PaperModule | `name` (50), `width_mm` / `height_mm` (null), `is_active` (index), `sort_order`, `deleted_at` | Name unique among non-deleted |
| `paper_prices` | PaperModule | `paper_type_id` / `paper_size_id` (restrict on delete), `price_bw` / `price_color` (decimal 10,2, null) | `unique(paper_type_id, paper_size_id)`. Null price = that option is not available; no row = neither |
| `extras` | ExtraModule | `name`, `price`, `delivery_fee` (decimal 10,2, default 0), `applies_to` (`file` / `order`), `is_active` (index), `sort_order`, `deleted_at` | `file`: price × boards of the file (pages × copies); `order`: once per order; `delivery_fee` added once per order if any line uses it |
| `zones` | ZoneModule | `name`, `delivery_fee` (decimal 10,2, hidden from every screen), `is_active` (index), `sort_order`, `deleted_at` | `delivery_fee` = the setting `zone_delivery_fee` (set on create, synced to all zones when the setting changes) |
| `settings` | SettingModule | `key` (100, unique), `value` (text, null), `type` (`string` / `number` / `boolean`) | Keys listed in `SettingService::DEFINITIONS` |
| `referral_payouts` | ReferralModule | `student_id` (→ `students.id`, restrict), `amount` (decimal 10,2), `method` (`cash` / `instapay` / `wallet`), `reference` (null), `notes` (text, null), `paid_by` (→ `users.id`, null on delete), `paid_at` (index) | Money log: no soft deletes, never edited. `amount` = the student's whole balance at payout time |
| `referral_rewards` | ReferralModule | `referrer_id` / `referee_id` (→ `students.id`, restrict; `referee_id` unique = one reward per referee), `order_id` (null, unique, → `orders.id` restrict), `base_amount` (first order print subtotal before the referee discount, no delivery), `type` (`percent` / `fixed`), `rate` (10,2: the percent, or the fixed amount; was `percent` until `2026_12_11_000004`), `amount`, `status` (`pending` / `approved` / `paid`; `cancelled` exists but is not set by the code), `payout_id` (→ `referral_payouts.id`, null on delete) | No soft deletes; the pending reward of a cancelled first order is deleted. `index(referrer_id, status)` |
| `coupons` | CouponModule | `code` (30, unique also among deleted rows, stored upper-case), `notes` (text, null, admin only), `type` (`percent` / `fixed`), `value` (10,2), `max_discount` (null = no cap; percent only, null for fixed), `min_order_amount` (null = any), `first_order_only`, `usage_limit` (null = unlimited, total), `per_student_limit` (null = unlimited, default 1), `starts_at` / `expires_at` (date, null; whole days), `is_active` (index), `deleted_at` | Status is computed, not stored (Off / Expired / Used up / Scheduled / Active) |
| `coupon_usages` | CouponModule | `coupon_id` (→ `coupons.id`, restrict), `student_id` (→ `students.id`, restrict), `order_id` (null, unique, → `orders.id` restrict), `base_amount` (print + extras, no delivery), `discount` | One row per order that used a coupon. No soft deletes; deleted when the order is cancelled. `index(coupon_id, student_id)` |
| `orders` | OrderModule | `code` (20, unique, `LO-` + (1000 + id), set right after the insert), `student_id` (restrict), `order_status_id` (→ `order_statuses`, restrict; was the string `status` until `2026_12_14_000001`), `payment_method` (`cash` / `instapay` / `wallet`), `destination_type` (`pickup_point` / `address`), `pickup_point_id` + `pickup_point_name`, address snapshot `zone_id` + `zone_name`, `street`, `building`, `floor`, `apartment`, `landmark`, `label`, `recipient_name`, `recipient_phone`, `delivery_at` (index), `notes`, `print_subtotal`, `extras_subtotal`, `base_amount`, `discount_source` (`coupon` / `referral` / null), `discount_type` (`percent` / `fixed`) + `discount_rate` + `discount_max` (null; the rule at order time), `coupon_id` + `coupon_code`, `discount_amount`, `destination_fee`, `extras_delivery_fee`, `delivery_total`, `total`, `paid_amount` (payments − refunds of `order_payments`; null = nothing paid) + `paid_at` + `paid_by` (→ `users`, null on delete; the payment state is derived, see "Payment state"), `needs_page_review` (index), `cancelled_by` (→ `users`, null on delete), `admin_notes` (text, null; internal, `$hidden`, never on a student page), `files_purged_at` (null) | Money record: no soft deletes, never deleted. Every name / price / address is a snapshot. `index(student_id, created_at)` |
| `order_files` | OrderModule | `order_id` (cascade), `original_name`, `path` (private disk `orders/{order_id}/{uuid}.{ext}`), `mime`, `size_bytes`, `pages`, `pages_verified`, `paper_type_id` / `paper_size_id` (null on delete) + `paper_type_name` / `paper_size_name`, `color_mode` (`bw` / `color`), `copies`, `unit_price` (per page), `print_total`, `extras_total`, `line_total`, `printed_at` + `printed_by` (→ `users`, null on delete), `purged_at` (null; the file was removed from the disk, the row stays) | Boards = pages × copies |
| `order_extras` | OrderModule | `order_id` (cascade), `order_file_id` (null = the whole order; cascade), `extra_id` (null on delete), `name`, `price`, `applies_to`, `delivery_fee`, `quantity` (file: pages × copies; order: 1), `total` | Snapshot of the extra |
| `order_statuses` | OrderModule | `key` (30, unique: `files_received` / `printing` / `out_for_delivery` / `delivered` / `not_collected` / `cancelled`), `sort_order`, `color` (hex), `icon` (tabler name without `ti-`), `student_step` (1–4 / null), `is_final` | Fixed rows (seeded by their migration + `OrderStatusesSeeder`). Code uses keys only (`OrderStatus::FILES_RECEIVED` …), never ids; labels `order_statuses.<key>`. No soft deletes |
| `order_status_logs` | OrderModule | `order_id` (cascade), `from_status_id` (null for the first), `to_status_id` (→ `order_statuses`, restrict), `user_id` (null on delete), `note`, `created_at` | Never edited. A row with from = to is a note (payment, delivery, page fix, purge; `OrderStatusLog::isNote()`), not a status change |
| `order_payments` | OrderModule | `order_id` (restrict), `type` (`payment` / `refund`), `amount` (10,2, always positive), `method` (the order's, at that moment), `note` (null), `user_id` (null on delete), `created_at` (index) | Money ledger: no soft deletes, never edited |
| `order_uploads` | OrderModule | `student_id` (cascade), `uuid` (unique), `original_name`, `path` (`order_uploads/{student_id}/…`, then the order's path), `mime`, `size_bytes`, `pages`, `pages_verified`, `order_id` (null = unused; null on delete), `created_at` (index) | Temporary: unused rows older than 24h are deleted with their file (`orders:clean-uploads`, hourly) |
| `admins` | AdminModule | `name`, `phone` (30, null), `status` (`active` / `inactive`, index), `alert_sound`, `alert_desktop` (bool, default true) | `alert_*` = the new-order alerts this admin wants, in every browser |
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
- `Order` → `orderStatus()` (always eager loaded, `$with`; `$order->status` = its key, read only; scope `withStatus(...keys)`), `student()` (`withTrashed()`), `files()`, `extras()`, `orderExtras()` (order level only), `statusLogs()`, `payments()` (`OrderPayment`, the ledger). `OrderStatusLog` → `fromStatus()` / `toStatus()`. `OrderFile` → `extras()`. No other model has a relation to orders (the modules don't import OrderModule).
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
| OrderModule | `2026_12_13_000000` … `000004` | `orders`, `order_files`, `order_extras`, `order_status_logs`, `order_uploads` |
| OrderModule | `2026_12_13_000005_add_order_foreign_keys` | FKs `students.first_order_id` (null on delete), `referral_rewards.order_id` / `coupon_usages.order_id` (restrict) → `orders` |
| OrderModule | `2026_12_14_000000_create_order_statuses_table` | `order_statuses` + its 6 rows (runs `OrderStatusesSeeder`) |
| OrderModule | `2026_12_14_000001_use_order_status_ids` | `orders.status` → `order_status_id`, logs `from_status` / `to_status` → `from_status_id` / `to_status_id` (rows converted by key, an unknown key stops it; `down()` converts back) |
| OrderModule | `2026_12_17_000000_add_admin_columns_to_orders` | `admin_notes`, `discount_type` / `discount_rate` / `discount_max`, `files_purged_at`. Backfills the discount rule from the coupon, or from the referral settings (the reward row holds the code owner's reward, not this discount), only when the rule gives exactly the stored discount; else left null |
| OrderModule | `2026_12_17_000001_add_print_and_purge_columns_to_order_files` | `printed_at`, `printed_by`, `purged_at` |
| OrderModule | `2026_12_17_000002_add_paid_amount_to_orders` | `paid_amount`, `paid_at`, `paid_by`; orders already paid get `paid_amount` = `total` (`paid_at` / `paid_by` null: not known); drops `payment_status` (`down()` puts it back) |
| OrderModule | `2026_12_17_000003_create_order_payments_table` | the ledger + one `payment` row per paid order (`paid_amount`, at `paid_at` or else `updated_at`) |
| AdminModule | `2026_12_07_000002_create_admins_table` | `admins` |
| AdminModule | `2026_12_07_000003_create_permission_tables` | spatie tables |
| AdminModule | `2026_12_17_000004_add_alert_preferences_to_admins` | `alert_sound`, `alert_desktop` |
| root | `0001_01_01_000000/1/2` | reset tokens + sessions, cache, jobs |

---

## 3. Seeders

`DatabaseSeeder` → `AdminModuleDatabaseSeeder`, `PickupPointModuleDatabaseSeeder`, `SettingModuleDatabaseSeeder`, `ZoneModuleDatabaseSeeder` (after the settings), `PaperModuleDatabaseSeeder` (types / sizes, then prices), `ExtraModuleDatabaseSeeder` (all safe to run again):
- **`PermissionsSeeder`**: creates `orders, students, pricing, coupons, referrals, ratings, content, admins, pickup_points, zones` (`PermissionsSeeder::PERMISSIONS`) and the `super-admin` role with no permissions. It is safe to run again. Labels are in `permissions`.
- **`SuperAdminSeeder`**: creates `admin@lo7a.net` / `password` with name "Super Admin" and role `super-admin`. It is skipped if the email already exists. Change the password after the first login.

- **`PickupPointsSeeder`**: the colleges Alex Engineering (Shatby), Arab Academy (Abu Qir), Fine Arts (Gleem), Pharos University (Alexandria), active, sort 10–40. A name that exists is skipped.

- **`SettingModuleDatabaseSeeder`**: `SettingService::seedDefaults()` writes each missing key with its default (zone fee 0, lead time 3 hours, max file 50 MB, empty contact / payment, hidden features off, referral program off with 0% / no cap / no minimum); saved values are kept.
- **`PaperSeeder`**: types Plain, Semi-glossy, Glossy; sizes A0–A4 with their mm sizes. An existing name is skipped.
- **`PaperPricesSeeder`** (after `PaperSeeder`): starting prices 100–500 EGP. B&W = size base (A4 100, A3 140, A2 200, A1 280, A0 360) + 20 per place in the type order; color = B&W + 25% rounded to 5; both capped at 500. Sizes not named A0–A4 are skipped; a cell that already has a row is kept.
- **`ExtrasSeeder`**: "Foam board mounting" (`file`, price 0, delivery fee 0).
- **`OrderStatusesSeeder`** (`OrderModuleDatabaseSeeder`; also run by the migration that creates the table): files_received blue `#2563eb` step 1, printing orange `#c2410c` step 2, out_for_delivery purple `#7c3aed` step 3, delivered green `#16a34a` step 4 final, not_collected amber `#d97706` final, cancelled red `#dc2626` final. Adds missing keys only (a changed color is kept).
- **`ZonesSeeder`**: 51 Alexandria areas (west → east, then inland / outskirts), active, each with the current `zone_delivery_fee`. An existing name is skipped.

Students and orders have no seeders or factories (order statuses do, above). Tests create students with `StudentService::register`, colleges with `makeCollege()`, zones with `makeZone()` / `zoneId('name')`, bare `orders` rows for hook tests with `makeOrderRows([ids])` (`Tests\Concerns\CreatesAccounts`), and PDFs with `Tests\Concerns\MakesPdfs` (`pdfContent($pages, xrefStream, encrypted)`: `encrypted` = `owner` / `user` (RC4 R3), `owner-aes128` (R4), `owner-aes256` / `user-aes256` (R6), with real keys; `pdfFile()`). Order tests use `Tests\Concerns\PlacesOrders` (the priced paper / extras / college setup and helpers that upload and place a real order).

---

## 4. Middleware and redirects

| Alias | Where | Behaviour |
|---|---|---|
| `student` | `/account/*` (StudentModule) | Guest → `login`; inactive → logged out and sent to `login` with `auth.inactive`; other userable → 403 |
| `admin` | All of `/admin/*` except the login page (AdminModule) | Guest → `admin.login`; not an Admin → 403; inactive → logged out and sent to `admin.login` with `admins.inactive` |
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

Validation shared with the profile form (`Concerns\StudentProfileRules`): `phone` = Egyptian mobile `^01[0125]\d{8}$` after dropping spaces / dashes, unique in `students` (the profile ignores the student's own row; `account.phone_taken`); `pickup_point_id` must be in `activePointIds()` (an inactive point is rejected).

Then the student is logged in and sent to `account.profile.show` with `auth.registered`. `userable_type` is never read from the request.

### Student account (`/account/*`, `student` middleware, normal POST forms + redirect + `success` flash)
- `account.dashboard` (`/account`) → redirect to `account.profile.show` (until the orders module).
- `account.profile.show` panels: personal details, default address (`StudentAddressService::defaultFor`, shown as one written address: label tag, street + building / floor / apartment line, area, landmark; Edit / Add → `account.address.edit`), referral code + link, balance.
- `account.profile.show` / `edit` / `update` (PUT): name, email (unique in `users` except the student's own login), mobile number, college → `StudentService::updateProfile` (student + `UserService::update` email, one transaction). Balance, referral code and status are never taken from the form.
- `account.password.edit` / `update` (PUT): `current_password:web`, new password min 8 + confirmed → `StudentService::changePassword`; the session is regenerated.
- `account.address.edit` / `update` (PUT): the zone is a select of `ZoneService::activeZones()` and must be one of them (`account.zone_invalid`); `StudentAddressService::saveDefault` creates the default address or updates it, then clears `is_default` on every other address of the student (transaction), and goes back to `account.profile.show` with `account.address_saved`.

### Login
- **Student (mobile number + password):** `POST login.store` (`LoginStudentRequest`, spaces / dashes dropped) → `StudentService::findUserByPhone()` → `AuthService::loginFound($request, $user, $password, $remember, Student::class)`. A missing number still costs one hash check. Errors go under `phone`. The email is only for password reset.
- **Admin (email + password):** `POST admin.login.store` → `AuthService::login($request, $credentials, $remember, Admin::class)`.
- Both are throttled to 10/min.
- `login()` / `loginFound()` return `null` on success; otherwise an error message, and the user is logged out again:
  - wrong password, wrong userable type or missing userable → `auth.failed`
  - inactive → `auth.inactive`
- On success the session is regenerated and the user goes to the intended page (default: `account.dashboard` / `admin.dashboard`).

### Password reset (students only)
1. `password.request` shows the form; `POST password.email` (throttle 5/min).
2. `AuthService::sendResetLink($email, Student::class)` sends the link only if the email belongs to a Student that is not soft-deleted. The answer is the same whether the email exists or not.
3. `password.reset/{token}` shows the reset form; `POST password.update` → `AuthService::resetPassword` (new password + new remember token, `PasswordReset` event).
4. The user goes to `login` with the success status.

The email is Laravel's default notification. Admins have no reset page.

`sendResetLink()` takes an optional third argument (token → notification). A student added by an admin gets `SetPasswordNotification` ("Set your password") through it: same broker, token, page and 60 minutes; only the email text differs.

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
- Delete (soft): `deleteOne()` returns `pickup_points.in_use` (422) when a student who is not deleted has the point.

### Paper types / sizes and the price matrix (`can:pricing`)
- Types and sizes: same list / popup pattern as pickup points (search by name, status filter, row toggle `PATCH …active`, drag and drop `PATCH …reorder`). Delete (soft) → 422 `paper_{types,sizes}.in_use` when a `paper_prices` row uses it.
- `GET admin.paper_prices.edit`: rows = non-deleted sizes, columns = non-deleted types, each type a B&W | Color pair of small inputs side by side (inactive ones get a badge), inputs `prices[typeId][sizeId][bw|color]`. `PUT admin.paper_prices.update` (`data-ajax`) → `PaperPriceService::saveMatrix`: in one transaction, every (type, size) pair of the matrix is saved; both empty → the row is deleted, else `updateOrCreate`; unknown / deleted ids are ignored. Answers `{message}`. Validation errors name the cell ("Plain A1 (B&W)") and show at the top of the form.

### Extras (`can:pricing`, parts super-admin)
- List / toggle / reorder / edit: `can:pricing`. `create` / `store` / `destroy`: also `role:super-admin`.
- `ExtraService::editableFields($user)`: super-admin → name, applies_to, delivery_fee, price, is_active; else price, is_active. `ExtraRequest` validates only those (so `validated()` holds nothing else) and `ExtraService::update()` drops any other key again. The edit form shows the locked fields as text.

### Zones (`can:zones`)
- Same list / popup pattern (name, active; search, status filter, toggle, drag and drop). `delivery_fee` is never on a form, in the list JSON or on a page.
- `store` → `ZoneService::create($data, SettingService::get('zone_delivery_fee'))`. Delete (soft) → 422 `zones.in_use` when an address of a non-deleted student has the zone.

### Settings (super-admin)
- `GET admin.settings.edit`: one form, a section per group of `SettingService::groups()` (fields built from `DEFINITIONS`: number / tel / text / checkbox). `PUT admin.settings.update` (`data-ajax`, `SettingRequest` = the rules of the visible keys) → `SettingService::set()`: upserts the keys in a transaction, clears the cache; if `zone_delivery_fee` changed → `ZoneService::syncDeliveryFee()` on every zone (soft-deleted too). Answers `{message}`.
- Pages: a definition's `page` (`site` by default, `referrals`) says which screen edits it; `visibleDefinitions($page)` / `groups($page)` filter by it, so each screen validates and saves only its own keys. The fields are rendered by `settingmodule::admin.settings.partials.groups`. `nullable` definitions store an empty value as `null` and `get()` returns `null` (e.g. `referee_discount_max`: null = no cap). Screen hints in a definition: `options` (a select, labels `settings.options.*`), `money` / `unit` (the addon), `unit_from` (the addon is % or EGP following that percent | fixed select), `show_if` (a `data-show-if` condition on the field box).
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
- **Order hooks** (`ReferralService`; all called by OrderModule):
  - `refereeDiscount($student, $printSubtotal, $hasCoupon)`: 0 when off, coupon used, `first_order_id` already set, or no referrer (null or soft-deleted); percent: of the print subtotal, capped by `referee_discount_max`; fixed: the value. Never more than the print subtotal.
  - `registerFirstOrder($referee, $orderId, $printSubtotal)`: in a transaction, locks the student; only when `first_order_id` is null: sets it (whatever else happens), then creates a `pending` reward if the program is on, the referrer is active, the subtotal reaches the minimum and the amount > 0. Amount = percent of the subtotal or the fixed value; the row keeps `type` + `rate`.
  - `approveForOrder($orderId)`: the caller checks the order is Delivered AND Paid; `pending` → `approved` + `students.balance += amount` (one transaction; a second call does nothing).
  - `updateForOrder($orderId, $printSubtotal)`: after a page fix, recalculates a `pending` reward from its own `type` + `rate`; an approved / paid one is never touched, none is created and the minimum order is not checked again.
  - `cancelForOrder($orderId)` → bool: if it is a student's first order, `first_order_id` → null and its pending reward is deleted, so the next order is the first one again (discount + new reward). If the order's reward is approved / paid nothing is touched (`first_order_id` kept).
  - `payout($student, $method, $reference, $notes, $admin)`: locks the student; null when the balance is 0; else a `referral_payouts` row with the whole balance, the student's `approved` rewards → `paid` (+ `payout_id`), balance → 0 (one transaction).
- **Admin:** `admin.referrals.index` (referrers = students with at least one referee, deleted referees and referrers counted; columns: referrals count, approved total (approved + paid), paid total (sum of payouts), balance; filter `balance=yes`); `admin.referrals.show` (referees, rewards, payouts); `admin.referrals.payout.create` (popup, amount read-only) → `POST payout.store` (`ReferralPayoutRequest`: method / reference / notes; the amount is never sent; `data-confirm`) → `{message, reload, redirect}` or 422 `referrals.nothing_to_pay`; `admin.referrals.payouts.index` (DataTables log, method filter).
- **Student:** `account.referrals.index` (own data only): code + link (copy, WhatsApp share `wa.me/?text=`), "how it works" built from the settings, referees (first name, registration date, status `registered` / `ordered` (`first_order_id` set) / `rewarded` (reward approved or paid)), rewards, payouts, balance.

### Coupons (`can:coupons`; super-admin passes it)
- **Order hooks** (`CouponService`, called by OrderModule: `check()` in the quote, `redeem()` in `place()`, `releaseForOrder()` on cancel). Base = the order's print + extras subtotal (no delivery):
  - `check($student, $code, $base, ?$orderId)` → `['coupon', 'discount', 'error']`. The code is trimmed + upper-cased. Checks in this order, the first failure is the `error` (`coupons.errors.*`): not found (also deleted), inactive, not started (`starts_at` after today), expired (after the end of `expires_at`), used up (`usage_limit` reached), already used (the student reached `per_student_limit`), first order only (`students.first_order_id` set and not this order), min order (base < `min_order_amount`, the message names the amount).
  - Discount: percent = value % of the base, capped by `max_discount`; fixed = value; never more than the base (2 decimals).
  - `redeem($student, $code, $orderId, $base)` → the discount: in a transaction, reads the coupon row `lockForUpdate`, runs the same checks (so two orders can't take the last use), stores the `coupon_usages` row. Refused → `ValidationException` (key `coupon`), which rolls back the caller's transaction. Called again for the same order and coupon → the stored discount, nothing new.
  - `releaseForOrder($orderId)` → bool: deletes the order's usage row (the use no longer counts).
  - `restoreForOrder()`: a cancelled order is reopened → its usage row again, from the order's amounts, without any check (limits, dates, deleted coupon).
  - `updateForOrder()`: a page fix → the usage's `base_amount` / `discount`.
  - With a coupon the referral discount is 0 (`ReferralService::refereeDiscount(..., hasCoupon: true)`); the order screen shows `coupons.referral_removed` when the student had it.
- **Admin:** `admin.coupons.index` (DataTables; search code / notes, filters `status` (`CouponRepository::whereStatus()`: off = inactive; expired; used_up; scheduled; active = the rest, in that priority) and `type`; columns code (link to the page, "First order" badge), discount, uses, valid dates, status badge, active toggle `PATCH …active`), `create` / `edit` (popup lg, `CouponRequest`: code upper-cased, `^[A-Z0-9_-]+$`, unique counting deleted coupons; percent value ≤ 100; `max_discount` only for percent; `expires_at` ≥ `starts_at`) → `{message, reload}` / `{message, row, redirect: show}`; `admin.coupons.show` (summary + settings + uses table); `DELETE` (soft) → `{message, row: null, redirect}`.
- **Locked fields:** once the coupon has a usage, `CouponService::lockedFields()` = code, type, value: `CouponRequest` leaves their rules out (so `validated()` never holds them), `update()` drops them again, and the form shows them as text.

### Students, admin side (`/admin/students/*`, `admin` + `can:students`)
- **List** `admin.students.index` / `data`: newest first; email (from `users`), college, orders count, total paid (sum of `paid_amount`), last order date as sub-selects (`StudentRepository::adminListQuery()`). Filters (`applyAdminFilters()`): search (name, phone, email), college, status, orders (yes / no), balance, registered from / to. Deleted students are not listed. Row ids are `row-student-{id}` (the student page also holds order rows, `row-{id}`).
- **Add** `StudentAdminService::create()`: `StudentService::register()` with a random password, then the set-password link after the commit. A mail failure keeps the student and says so in the answer.
- **Edit** `updateProfile()` with the student's own rules (`StudentProfileRules`: active college, unique mobile; unique email; deleted students count).
- **Active switch** → `students.status`; an inactive student can't log in and is logged out on the next page.
- **Password link** `admin.students.password_link`: the normal reset email (once a minute, broker throttle → 422).
- **Delete** (soft, student row locked): 422 when `StudentRepository::hasRecords()` finds an order (cancelled too), a reward as either side, a payout or a coupon use; the page hides the button and shows the hint.
- **Page** `admin.students.show`: totals from `orderTotals()` (due = unpaid rest of not cancelled orders; refund = paid over the total, all of it when cancelled), orders table from `admin.orders.data?student_id=` (needs `orders`).

### Orders, student side (`/account/orders/*`, `student` middleware)
- **Upload** `POST account.orders.uploads.store` (ajax, throttle 60/min, `OrderUploadRequest`: `file` mimes + mimetypes pdf / jpg / png, max = `max_file_size_mb`; `pages` = the browser's pdf.js count, optional) → `OrderUploadService::store()`: images = 1 page verified; PDF → `PdfPageCounter::count()` on the temp file:
  1. no `%PDF-` in the first 1 KB → refused (`orders.upload.broken`)
  2. counters in `config('ordermodule.pdf.counters')` order, first success wins: `pdfinfo` (only if `exec` is allowed and the binary is found: `ordermodule.pdf.pdfinfo_path` or the usual paths), `parser` (`PdfLightParser`: startxref → xref tables / xref streams (Flate + PNG predictors) following `/Prev` / `/XRefStm` → `/Root` → `/Pages` → `/Count`, objects in object streams too; reads parts with fseek, one stream ≤ 8 MB), `library` (smalot/pdfparser, only ≤ `library_max_mb` 30 and when `memory_limit` leaves 10× the file size; `set_time_limit(20)`)
  3. encrypted files: `PdfStandardSecurity` (standard handler R2–R6: RC4, AES-128, AES-256) tries the empty user password; it opens (owner / permissions password only) → counted normally (object streams decrypted; pdfinfo's "Encrypted: yes" with Pages is accepted; smalot runs with ignore-encryption only after the light parser found the file opens); a password is needed (or another handler) → refused (`encrypted`); all fail → the browser count (≥ 1) with `pages_verified = false`, or refused (`pages_unknown`) without one; > 2000 pages refused
  Then stored as `order_uploads/{student_id}/{uuid}.{ext}` → JSON `{uuid, name, size, pages, pages_verified}`. `DELETE account.orders.uploads.destroy/{uuid}`: only an unused upload of the student (else 404).
- **Quote** `POST account.orders.quote` (throttle 180/min, `OrderQuoteRequest`, all optional) → `OrderPricingService::quote()` → the breakdown JSON: `lines[key]` (pages, copies, boards, unit_price, print_total, extras, line_total, complete), `order_extras`, `boards`, `print_subtotal`, `extras_subtotal`, `base_amount`, `discount_source`, `discount_amount`, `coupon {code, applied, error}`, `destination {type, name, fee}`, `destination_fee`, `extras_delivery_fee`, `delivery_total`, `delivery_extras` (`[{name, fee}]`: the used extras whose delivery fee is in `extras_delivery_fee`, empty when it is 0; the "includes … handling" line), `total`, `complete`, `messages`. Only the student's unused uploads count.
- **Pricing** (`OrderPricingService::calculate()`): options = active types / sizes that have a price + active extras (`file` / `order`). Line print = `price_bw` / `price_color` × pages × copies; file extra = price × pages × copies; order extra = price once; base = print + extras. Discount: a valid coupon (`CouponService::check()` on the base) else the referral discount (`refereeDiscount()` on the print subtotal); a coupon that removes a referral discount adds `coupons.referral_removed`. Delivery = the active pickup point's or zone's `delivery_fee` + each used extra's `delivery_fee` once. Total = base − discount + delivery. Hidden features apply only while `order_limits` is on (minimum order error; free delivery = all delivery fees 0).
- **Place** `POST account.orders.store` (throttle 20/min, `OrderRequest`: shape only; phone normalized to `01…`; `delivery_date` + `delivery_time` → `delivery_at`) → `OrderService::place()` in one transaction: `delivery_at` ≥ now + `min_lead_hours` (and ≤ 60 days) else `delivery_date` error; the uploads read `lockForUpdate` (own + unused); `calculate(strict)` (errors keyed like the form: `files.{key}.paper_size_id`, `files.{key}.extras`, `order_extras`, `pickup_point_id`, `address.zone_id`, `destination_type`, `coupon_code`, `files.{key}.uuid`); order row + code; each upload moved to `orders/{id}/` (moved back if anything fails) + `order_files` / `order_extras`; `needs_page_review` = any unverified file; coupon → `redeem()` (refused → `coupon_code` error, all rolled back); `registerFirstOrder()` (every order; only the first counts); log `null → files_received` by the student's user. Answers `{message, redirect}` (JSON) or a redirect to `account.orders.show`.
- **Cancel** `POST account.orders.cancel/{id}` (confirm dialog) → `OrderService::cancel()`: the student's own order (else 404), only `files_received` (else `order` error); status `cancelled`, `cancelled_by`, log, `releaseForOrder()`, `cancelForOrder()`.
- **Pages:** `account.orders.index` (own orders, 12 per page), `create`, `show/{id}` (own only, else 404).
- **Delivery slots:** the service is 24/7 (user, 2026-12-16): `OrderService::timeSlots()` = every 30 minutes in `ordermodule.delivery_hours` (`'00:00'`–`'23:30'`, 48 slots) and `firstSlot()` (now + `min_lead_hours` rounded up to the next slot, at night too; after 23:30 → the next day's 00:00), preselected on New order (the date input's `min` is that day). `Order::deliveryExtras()` gives the same `[name => fee]` list from an order's snapshot rows (`order_extras.delivery_fee`).
- **File download** `GET account.orders.files.download/{id}/{file}` → `OrderService::downloadFile()`: the file must belong to that order of the logged-in student (`OrderRepository::findFileForStudent()`), else 404; missing on disk → 404; streamed from the private disk with the original name.
- **Statuses:** set through `OrderStatusService` (singleton, rows read once per request: `find($key)`, `idFor($key)`, `trackerSteps()`); `place()` writes `files_received`, `cancel()` `cancelled` (allowed only while the key is `files_received`). Logs store the status ids.
- **Cleanup:** `orders:clean-uploads` (hourly, `OrderModuleServiceProvider`) deletes uploads with `order_id` null older than `ordermodule.upload_ttl_hours` (24), file + row.

### Orders, admin side (`/admin/orders/*`, `admin` + `can:orders`)
`OrderAdminService` holds the changes. They run in a transaction with the order row locked; status, payment, delivery and page changes are logged with the admin (printed switches and notes are not).
- **List** `admin.orders.index` / `data` (`student_id` scopes the query to one student, the total count too; used by the student page): soonest delivery first. Tabs with counts (`statusCounts()`: they follow the other filters, sent as `counts`): `active` (default, every status that is not final), `today` (delivery today, not final), all (empty value), each status. Late = `Order::isLate()` (delivery time passed, status not final): red row. Search code / student name / mobile (`?search=` opens the list filtered on the All tab, used by "All orders of this student"); filters placed from–to, delivery from–to, pickup point, zone, paper type, paper size, payment method, payment status, needs page review, late (`1` / `0`), next 12 hours (`next12h=1`). Any of them can be in the address (`data-url-filters`).
- **Status** `status.edit` (popup) / `status.update`: any status → any other, optional note. The select starts on the current status; saving it unchanged is refused (422). Not collected → out for delivery needs a new delivery date and time. Reaching Cancelled does what Cancel does.
- **Cancel** `cancel.edit` / `cancel.update`: from any status, reason required (kept in the log, not shown to the student) → `releaseForOrder()` + `cancelForOrder()`.
- **Reopen** (Cancelled → any other status): `restoreForOrder()`, then `registerFirstOrder()` only if the student has no first order now.
- **Payment state** (`Order::paymentState()`, never stored; `PAYMENT_STATES`): `unpaid` (no `paid_amount`), `paid` (= total), `due` (< total: "Paid X · Due Y"), `refund` (> total: "Paid X · Refund Y"; a cancelled order costs nothing, so all that was paid is the refund: "Paid X · Refund X"). `isPaid()` = fully paid (paid or refund), `amountDue()` = what is left to pay, `paymentLabel()` = the badge text. The list's payment status filter compares the two columns (`applyAdminFilters()`), except Due = `whereDue()` (see Dashboard). `paid_amount` changes only through `OrderAdminService::setPaidAmount()`, which writes the difference as one `order_payments` row in the same transaction; a page fix never touches it.
- **Payment** `payment` (confirm): Mark as paid (unpaid or due) → a `payment` row of total − `paid_amount`, `paid_at` / `paid_by` set; Mark as unpaid → a `refund` row of the whole `paid_amount` (note "Marked unpaid"), the three columns cleared. Logged as a note (after a rest to pay: also "Paid amount: X → Y"). The order page's Payment card lists the rows.
- **Refund** `refund.edit` (popup, only in the `refund` state, else 404) / `refund.update`: `markRefunded()` → a `refund` row (with the optional note) and `paid_amount` = the total, or null (with `paid_at` / `paid_by`) for a cancelled order, so reopening it starts unpaid (reopened before the refund: still paid); log "Refunded X" + the optional note. The popup sends the amount it showed: refused (422) when it changed meanwhile.
- **Reward:** after a status change, a payment or a page fix, Delivered AND fully paid (`isPaid()`, in any order) → `approveForOrder()`. Leaving that state never takes back an approved reward.
- **Delivery** `delivery.edit` / `delivery.update`: date, time, recipient name and mobile; no minimum lead time. Logged old → new.
- **Notes** `notes.edit` / `notes.update`: `admin_notes`.
- **Printed** `files.printed` (PATCH, switch): `printed_at` / `printed_by`, answers the "3 / 5 printed" counter. It does not change the status.
- **Pages** `files.pages.edit` / `update`: saves the count, marks the file verified → `OrderPricingService::recalculate()` from the snapshots only (unit price, extras, discount rule, delivery fees). An order without a stored rule keeps its discount amount (never above its base). Then `updateForOrder()` of the coupon and the referral, `needs_page_review` cleared when no unverified file is left, and a note "pages 3 → 9, total 4,825 → 6,655" (+ "Payment: Paid X · Due / Refund Y" when the order was paid and the total changed). The student's page reads the same columns.
- **Downloads** `files.download`, `zip` (`OrderZipService`, needs PHP's `zip` extension): `01-<name>`, `02-<name>` … + `specs.txt`, built in `order_zips/` on the private disk, deleted once sent (leftovers after a day). Purged files are left out.

### Admin "My account" (`admin.account`, every admin, always the logged-in one)
- `admin.account.profile` (PUT): name, phone, email (unique in `users`); a changed email needs the current password (`email_password`). Status and role are never taken.
- `admin.account.password` (PUT): `current_password:web`, new password min 8 + confirmed; the session is regenerated. Both are throttled (10/min).
- `admin.account.alerts` (PATCH, `can:orders`): `alert_sound` and / or `alert_desktop`, sent by `order-alerts.js`.

### New-order alerts (`admin.orders.poll`, `can:orders`)
`GET admin/orders/poll?after=<last order id>` → `{latest: [{id, code, student, total, url}] (newest first, at most 20), files_received_count, last_id}` (`OrderStatsService::poll()`). Without `after`: no orders, only `last_id` (a browser's starting point). Asked every 15s by `order-alerts.js` on every admin page (see `03` §4).

### Admin dashboard (`admin.dashboard`, every admin)
`DashboardService::data()`; `?period=today|week|days30|month` (default today, whole days, today included). Sections: `orders` (cards, charts, lists), `students` (new students), `referrals` (balances); none of them = a welcome text.
- **Period:** placed = orders by `created_at` (cancelled ones too); collected = payments − refunds of `order_payments` by `created_at` (a later refund lowers its own day, never a past one; a day can be negative); new students = not deleted ones.
- **Now** (first on the page; rows Operations and Money): active = not final; late = `Order::isLate()`; next 12 hours = delivery between now and now + 12h, not final (`OrderRepository::whereNext12Hours()`; an order is never in both); expected = totals of active orders without a payment; due = `OrderRepository::whereDue()`: what is left of delivered orders (never paid ones too) + of active orders paid in part; refund = `Order::refundAmount()`; referral balances = all `students.balance`, deleted students too.
- **Lists** (10 each): late (longest waiting first), next 12 hours by time, needs page review (active only; hidden when empty), latest.
- **Links:** each card and "View all" opens the list with exactly what it counts (`?status=active&late=1`, `?status=active&next12h=1`, `?status=&payment_status=due` …; `admin.referrals.index?balance=yes`; placed / new students: the period's dates). Collected has no link (no list of payments).
- **Charts:** not for `today`.

### Order files purge (`/admin/order-files`, super-admin)
- `admin.order_files.index?days=30`: size of all kept files (sum of `size_bytes`), and what a purge of closed orders (`OrderStatus::CLOSED`: delivered, not collected, cancelled) would free. "Older than" = the last real status change (notes don't count); an order without one counts from its placing.
- `destroy` (confirm) → `OrderFilePurgeService::purge()`: one transaction per order, read again locked. Deletes the files, sets `order_files.purged_at` and `orders.files_purged_at`, adds a note. A file already missing from the disk counts as removed; one that can't be deleted is kept for the next run. Order rows are never deleted.
- A purged file: the admin and student pages show "File removed"; its download link goes back with that message.
