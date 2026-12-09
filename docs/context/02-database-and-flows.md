# 02 — Database and flows

> State of the code on 2026-12-08. Rules (accounts, architecture, conventions) are in `01-overview.md`; this file is the data and the flows.

---

## 1. Tables

| Table | Module | Columns (besides `id`, timestamps) | Notes |
|---|---|---|---|
| `users` | UserModule | `email` (unique), `password`, `userable_type`, `userable_id`, `remember_token` | Login only. `unique(userable_type, userable_id)` |
| `students` | StudentModule | `name`, `phone` (30, null, unique; the mobile number = the student login, required on register / profile), `status` (`active` / `inactive`, index), `referral_code` (20, unique), `referred_by` (→ `students.id`, null on delete), `balance` (decimal 10,2, default 0), `pickup_point_id` (→ `pickup_points.id`, null on delete), `deleted_at` (soft deletes) | Student-only data lives here, not in `users`. A soft-deleted student keeps his `users` row (mobile number / email stay taken); he can't log in or get a reset link, and a logged-in session is ended by `student`. Only `forceDelete()` removes the `users` row (`HasUserAccount`) |
| `student_addresses` | StudentModule | `student_id` (→ `students.id`, cascade), `label` (100, null), `area`, `street`, `building` / `floor` / `apartment` (null), `landmark` (null), `lat` / `lng` (decimal 10,7, null), `is_default` | One `is_default` per student (kept by `StudentAddressService`). `student_id` is not fillable |
| `pickup_points` | PickupPointModule | `name`, `address`, `notes` (text, null), `lat` / `lng` (decimal 10,7, null), `is_active` (index), `deleted_at` (soft deletes), `sort_order` (not on the admin form or list, set by drag and drop in the list: a new point gets max + 10, edits keep it; the list orders by it until a column is clicked) | Students only ever see active ones. `Student::pickupPoint()` is `withTrashed()`, so a student still sees a deleted college |
| `admins` | AdminModule | `name`, `phone` (30, null), `status` (`active` / `inactive`, index) | |
| `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions` | AdminModule | spatie/laravel-permission defaults (guard `web`) | Roles attach to `User` |
| `password_reset_tokens`, `sessions` | root (`0001_01_01_000000`) | Laravel defaults | The default `users` table was removed from this migration |
| `cache`, `jobs` | root | Laravel defaults | |

### Relationships
- `User` → `userable` (morphTo through `SafeMorphHelper`: an unknown / empty type reads as `null` instead of failing).
- `Student` / `Admin` → `user()` (morphOne, from `HasUserAccount`). Deleting the userable also deletes its `User`.
- `Student` → referrer (`referred_by` → `students.id`, `withTrashed()`).
- `Student` → `pickupPoint()` (belongsTo `PickupPoint`), `addresses()` (hasMany `StudentAddress`). `PickupPoint` has no relation back (PickupPointModule doesn't import StudentModule).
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
| AdminModule | `2026_12_07_000002_create_admins_table` | `admins` |
| AdminModule | `2026_12_07_000003_create_permission_tables` | spatie tables |
| root | `0001_01_01_000000/1/2` | reset tokens + sessions, cache, jobs |

---

## 3. Seeders

`DatabaseSeeder` → `AdminModuleDatabaseSeeder`, then `PickupPointModuleDatabaseSeeder`:
- **`PermissionsSeeder`**: creates `orders, students, pricing, coupons, referrals, ratings, content, admins, pickup_points` (`PermissionsSeeder::PERMISSIONS`) and the `super-admin` role with no permissions. It is safe to run again. Labels are in `messages.permissions`.
- **`SuperAdminSeeder`**: creates `admin@lo7a.net` / `password` with name "Super Admin" and role `super-admin`. It is skipped if the email already exists. Change the password after the first login.

- **`PickupPointsSeeder`**: the colleges Alex Engineering (Shatby), Arab Academy (Abu Qir), Fine Arts (Gleem), Pharos University (Alexandria), active, sort 10–40. A name that exists is skipped.

Students have no seeders or factories. Tests create students with `StudentService::register` and colleges with `makeCollege()` (`Tests\Concerns\CreatesAccounts`).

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
- `account.address.edit` / `update` (PUT): `StudentAddressService::saveDefault` creates the default address or updates it, then clears `is_default` on every other address of the student (transaction), and goes back to `account.profile.show` with `messages.account.address_saved`.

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

### Roles and admins (super-admin only)
- **Admins CRUD:** the list joins `users` for the email; the form has name / email / phone / role / password / status. The services stop:
  - deleting or deactivating yourself
  - removing your own `super-admin` role
  - leaving no active super-admin
- **Roles CRUD:** a name plus a checkbox list of permissions. The `super-admin` role can't be edited or deleted. A role that is still assigned can't be deleted.
