# Project Progress

> Loaded into every session via CLAUDE.md. Keep it short and current; edit module sections in place.
> Rules: `docs/context/01-overview.md`. Tables / flows: `02`. Views / partials / JS: `03`. Don't repeat them here.
> Session log: last 10 entries only (git has the rest).

---

## Current status
- **Working on:** Foundation + student account are done:
  - admin look (DESIGN) and code patterns (STRUCTURE); accounts (UserModule shared + StudentModule + AdminModule), roles / permissions
  - student theme: own layouts `student.main` (top navbar) / `student.auth`, engineering-paper grid, sharp corners
  - PickupPointModule: admin CRUD (`can:pickup_points`), name / address / notes, drag and drop order, 4 seeded colleges
  - students: register (name, mobile, email, college, password, friend's code), **login by mobile number**, My profile (details, default address as a written address, referral, balance), edit profile, password, default address
  - responsive layout, English UI (Arabic ready as a later second locale), context docs, toasts top right

  41 feature tests pass. `students` and `pickup_points` use soft deletes. Local DB rebuilt with `migrate:fresh --seed` on 2026-12-09 (migrations merged per table). Student / pickup pages checked in headless Chrome at 375 / 768 / 1024.
- **Next up:** First business modules on top of the permissions:
  - orders (`can:orders`): upload drawings + print specs per file; student "My orders" / "New order" (the navbar links light up when `account.orders.index` / `account.orders.create` exist)
  - designed together with the order screen (placeholders, no code yet): **coupon field**, **wallet payment**, **order notes**, **referrals page**
  - admin students list (`can:students`)
  - pricing, coupons, referrals, ratings, content
  - landing page (`/` still shows Laravel's welcome view)
- **Known issues:**
  - `app/Helpers/GeneralHelper.php` (unused, from another project) calls `__('messages.january')` etc., keys that don't exist.
  - The password reset email is Laravel's default (needs our own for Arabic later).
  - `UploaderHelper` needs `intervention/image` (not installed).
  - A stale comment that still names the old `Modules\UserModule\app\Models\Student` in the users migration (already ran, left as is).
  - `layoutmodule::account/main` + `account/sidebar` (and the `messages.account.dashboard / welcome / placeholder` keys) are no longer used since the student theme; delete them once confirmed.
  - `2026_12_08_000001_move_student_class_to_student_module` (data only) is a no-op on a fresh DB; kept with its test until the user says to delete it.
  - Migrations were merged / renamed on 2026-12-09: any DB that ran the old files must be rebuilt (`migrate:fresh --seed`), not migrated.

---

## Modules

### Architecture (cross-cutting)
- **Last updated:** 2026-12-08
- **Status:** Modules, layering, the lang layout and the context docs are in place.
- **Decisions:** Strict layering (user). Repositories have no interfaces yet.
- **Pending:** none.

### LayoutModule
- **Last updated:** 2026-12-09
- **Status:** Done:
  - admin / guest (admin login) / popup layouts; student layouts `student.main` (account menu: Profile / Password / Logout) + `student.auth` (own "Student theme")
  - shared partials (new: `choice-cards`)
  - `custom.js` (popup, ajax forms, confirms, toggles, dynamic forms; toasts at the top end) and `datatables.js` (now also drag and drop row order: `data-reorder`, SortableJS 1.15.7 local copy)
  - brand recolour and the responsive layer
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
- **Last updated:** 2026-12-09
- **Status:** Done:
  - register (name, mobile number, email, college cards, password, friend's code / `?ref=`), login by mobile number + password, password reset (by email), logout, `student` middleware
  - `/account` → profile (details, default address, referral code + link with copy, balance), edit profile, change password, default address
  - FK `students.pickup_point_id`, `student_addresses`
- **Decisions:**
  - Soft deleted (user): the row and its login stay, the mobile number / email stay taken, no login / reset; only a force delete removes the `users` row.
  - Split from UserModule (user). No department, no year (user; `academic_year` dropped 2026-12-09).
  - Mobile number (was "WhatsApp number", renamed by the user) = `students.phone`, Egyptian mobile `01[0125]` + 8 digits (spaces / dashes dropped), unique: it is the student login (user). The email stays for password reset.
  - College must be an active pickup point, on register and on the profile.
  - One default address per student, enforced in `StudentAddressService`; the student pages edit only the default one. lat / lng are stored but not on the form yet (maps later).
  - My profile (user): on desktop Personal details | Invite friends side by side at the same height, then Default address | Balance (phones: details, address, invite, balance); Edit profile / Edit address buttons inside their panels; the address is a written block, not rows; saving the address returns to My profile; no Address link in the account menu.
- **Pending:**
  - Our own reset-password email (translatable).
  - Email verification (not requested yet).
  - Admin students list (`can:students`).
  - Several addresses per student (only the default one has a page).

### AdminModule
- **Last updated:** 2026-12-08
- **Status:** Done: admin login, dashboard, Admins + Roles CRUD (super-admin only), permissions + super-admin seeders, `admin` middleware.
- **Decisions:** The Admins / Roles screens are super-admin only (user), so the `admins` permission isn't used yet. New permission `pickup_points`.
- **Pending:**
  - Decide whether the `admins` permission should open the Admins screen for sub-admins.
  - Admin "my profile / change password" page.

### PickupPointModule
- **Last updated:** 2026-12-09
- **Status:** Done: `pickup_points` table (name, address, notes, lat / lng, active, sort), model / repository / service, seeder (Alex Engineering, Arab Academy, Fine Arts, Pharos University), admin screen (list with search / status filters, active row toggle, drag and drop order, popup create / edit, delete with confirm).
- **Decisions:**
  - Admin-managed (user). No type, no spot details (user): every active point is offered to students (`activePoints()`). `notes` are admin-only for now.
  - Sort order is not on the form or list (user): set by dragging rows (`admin.pickup_points.reorder`, the dragged rows swap their own sort orders); a new point goes last; no hint text above the list (user).
  - Soft deleted (user). A point used by a student who isn't deleted can't be deleted (422, "deactivate it instead"); the check reads `students` through the table so the module doesn't import StudentModule. Students still see a deleted college (`withTrashed()`).
- **Pending:** maps (lat / lng are stored), choosing a point at order time, maybe showing `notes` to students.
  - Drag and drop order checked in headless Chrome (mouse at 1280, touch at 375), not on a real device.

## Dependencies map
- **UserModule** ↔ StudentModule + AdminModule:
  - shared `users` table, userable class names, `AuthService` login / reset, `HasUserAccount`, shared `messages.auth` texts
  - later, OrderModule (`orders.user_id`)
  - UserModule imports neither StudentModule nor AdminModule.
- **StudentModule** ↔ UserModule (User, AuthService, UserService), PickupPointModule (`PickupPoint` relation, `PickupPointService::activePoints()` for register / profile), LayoutModule (`student.*` layouts, `choice-cards`), and later ReferralModule (`referred_by`, `balance`), OrderModule (student area, `student_addresses`), admin students screens.
- **PickupPointModule** ↔ StudentModule (`students.pickup_point_id` FK, the delete guard reads `students` incl. `deleted_at`, `Student::pickupPoint()` is `withTrashed()`), AdminModule (`pickup_points` permission + sidebar), later OrderModule (pickup choice).
- **AdminModule** ↔ every admin screen: permission names must match `PermissionsSeeder::PERMISSIONS`.
- **LayoutModule** ↔ all views: partials, `config('layoutmodule.form.*')`, the data attributes and JSON answers of `custom.js` / `datatables.js` (incl. `data-reorder` → a `PATCH {ids}` route answering `{message}`), the responsive rules and the "Student theme" section in `custom.css`. `student.main` links to `account.orders.index` / `account.orders.create` when they exist.
- **AppServiceProvider** ↔ all: `Gate::before`, `Str::humanize`.
- **Model classes** ↔ data: `users.userable_type` / `model_has_roles.model_type` hold class names.

---

## Session log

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

### 2026-12-08 — Drag and drop order of the pickup points
- **Changed:** SortableJS 1.15.7 copied to `public/assets/admin/js/plugins/Sortable.min.js`; generic `data-reorder` + `th[data-reorder-handle]` in `datatables.js` (handle hides while a column order is chosen); `datatable-assets` `reorder` param; "drag and drop" CSS in `custom.css`. PickupPointModule: `PATCH admin.pickup_points.reorder` (`PickupPointReorderRequest`), `PickupPointService::reorder()` (swaps the sent rows' own sort orders, renumbers when they repeat), repository `sortOrders` / `renumberAll` / `setSortOrder`; the list orders by `sort_order` with a yajra `order()` callback when no column order is sent. Lang `js.table.drag`, `pickup_points.reordered`; the list has no hint text above it (user); fixed the stale search placeholder ("area or spot"). New test `test_reorder_by_drag_and_drop` (37 pass). Checked in headless Chrome: mouse drag at 1280, touch drag at 375, no sideways scroll
- **Why:** User: admins set the order by dragging rows up and down. Same day: student phone field label "WhatsApp number" → "Mobile number" (en + ar, hint too)
- **Affects:** LayoutModule (`datatables.js`, `datatable-assets`, `custom.css`; any list can use it), PickupPointModule
- **Commit:** pending

### 2026-12-08 — Pickup points simplified
- **Changed:** new migration `2026_12_08_000006_simplify_pickup_points_table` (`area` → `address`, drop `spot` + `type`, add `notes`); model / request / service / admin list + form / seeder updated; type filter and `typeOptions()` removed; `activeColleges()` / `activeCollegeIds()` → `activePoints()` / `activePointIds()` (StudentModule register / profile); sort order removed from the admin form and list (a new point gets max + 10, edits keep it, the list still orders by it when no column is clicked); lang `pickup_points` keys (en + ar); tests updated (36 pass). Migrated locally (rollback checked)
- **Why:** User: no type, area → address, no spot details, add notes, no sort order on the form or list
- **Affects:** PickupPointModule, StudentModule (college cards, profile, validation)
- **Commit:** pending

### 2026-12-08 — Student theme, PickupPointModule, student profile / password / address
- **Changed:** LayoutModule `student.main` (top navbar: My orders / New order — disabled until the orders routes exist — account dropdown) + `student.auth`, "Student theme" CSS (grid paper, sharp corners), `choice-cards` partial, `[data-copy]` in `custom.js`; all student pages moved to them. New PickupPointModule (table, model / repo / service, seeder, admin CRUD + row toggle + delete guard, `pickup_points` permission + sidebar). StudentModule: migrations (FK `pickup_point_id`, `academic_year`, `student_addresses`), register with WhatsApp / college / year, `account.profile.{show,edit,update}`, `account.password.*`, `account.address.*`, `/account` → profile. Lang `student_ui`, `pickup_points`, new `account` / `auth` keys (en + ar). Tests: new `StudentAccountTest`, `PickupPointsTest`; register tests updated (36 pass). Migrated + seeded locally
- **Why:** User: own student look, admin-managed pickup points, student account pages
- **Affects:** LayoutModule (student pages), StudentModule, PickupPointModule, AdminModule (permission / sidebar), DatabaseSeeder
- **Commit:** pending

### 2026-12-08 — Removed User::isAdmin()
- **Changed:** `User::isAdmin()` and its `Admin` import removed from UserModule; `EnsureAdmin` and `Gate::before` (`AppServiceProvider`) now call `hasUserableType(Admin::class)`; `01-overview.md` Accounts updated. 24 tests pass
- **Why:** User: UserModule must not import AdminModule
- **Affects:** UserModule, AdminModule middleware, AppServiceProvider
- **Commit:** pending
