# Project Progress

> Loaded into every session via CLAUDE.md — keep it short and current.
> Edit module sections in place. Session log: last 10 entries only (git has the rest).

---

## Current status
- **Working on:** Foundation done: admin look (DESIGN), code patterns (STRUCTURE), accounts (UserModule shared + StudentModule + AdminModule), roles / permissions. Fully responsive (phones / tablets / desktop) is a hard rule. UI is English / LTR (Arabic kept ready as a later second locale). 24 feature tests pass.
- **Next up:** First business modules on top of the permissions: students list (`can:students`), orders (`can:orders`), pricing, coupons, referrals, ratings, content. Landing page (`/` still shows Laravel's welcome view).
- **Known issues:** `app/Helpers/GeneralHelper.php` (unused, from another project) calls `__('messages.january')` etc., keys that don't exist in our `messages.php`. Password reset email is Laravel's default notification (fine in English, needs our own for Arabic later). `UploaderHelper` needs `intervention/image` (not installed). The local DB's seeded super admin is still named "المدير العام" (seeder now says "Super Admin"; rename it or re-seed). The users migration comment still names the old `Modules\UserModule\app\Models\Student` (migration already ran, left as is).

---

## Modules

### Architecture (cross-cutting)
- **Last updated:** 2026-12-08
- **Files:** `CLAUDE.md` (Project Architecture), `lang/{en,ar}/`, `composer.json` (`"Modules\\": "Modules/"`), `modules_statuses.json`, `config/modules.php`
- **How it works:** Every request goes Controller → Service → Repository → Model inside `Modules/{Name}Module/app/`. Each layer gets the next one through its constructor. Namespaces follow STRUCTURE (Pivot): `Modules\{Name}Module\app\{Models,Services,...}`, providers in `Modules/{Name}Module/Providers` (listed in `module.json`), migrations `database/Migrations`, seeders `database/Seeders` (namespace `...\database\Seeders`, lowercase to match the folder on Linux). Repositories extend prettus `BaseRepository`.
- **Depends on:** nwidart/laravel-modules, prettus/l5-repository
- **Decisions:**
  - Controllers call only Services; Services call only Repositories; only Repositories query Models — the user wants strict layering. Services may call methods on a model instance they got from a repository (`$role->syncPermissions()`), like STRUCTURE does.
  - Controller names follow STRUCTURE: `{Thing}{Area}ModuleController` in `Http/Controllers/{Admin|Account|Auth}`.
  - Repositories have no interfaces (yet).
  - Texts (user, 2026-12-08): no `lang` folders in modules. All app texts in `lang/{en,ar}/messages.php`, one section per area (`ui`, `js`, `auth`, `account`, `admins`, `roles`, `permissions`; new feature → new section). Other lang files are only Laravel's (`auth`, `passwords`, `validation`, `pagination`), present in both languages. `ar` keeps the same `messages` keys as `en`.
- **Pending:** none.

### LayoutModule
- **Last updated:** 2026-12-08
- **Files:** `resources/views/main.blade.php` (shell, `$dir` from the locale: sidebar, header, page title + `actions`, flash, card, `#app-modal`), `admin/{main,sidebar}`, `account/{main,sidebar}`, `auth/main` (guest pages), `header`, `sidebar`, `footer`, `flash`, `modal`, `partials/{field,checkbox,checkbox-list,row-menu,row-toggle,form-actions,datatable-assets,datatable-clear,filter-options,status-badge,menu-item,head-assets,body-scripts}`; `config/config.php` (Bootstrap form / menu classes, `rtl_locales`); `messages.ui` / `messages.js` in `lang/{en,ar}/messages.php`; `public/assets/css/custom.css`, `public/assets/js/custom.js`, `public/assets/js/datatables.js`; template assets in `public/assets/admin/` (CSS, fonts, JS plugins from DESIGN); `public/assets/vendor/jquery`; `public/assets/images/{logo.png,favicon.png}`
- **How it works:** Markup and classes from DESIGN (HighPoint, "Light Able" Bootstrap 5 template, `dir` / `data-pc-direction` from the locale, Cairo font for both directions declared in `custom.css`). Behavior from STRUCTURE (Pivot), ported to Bootstrap: `a[data-modal]` loads a page into the popup (views use `@extends(request()->ajax() ? 'layoutmodule::modal' : 'layoutmodule::admin.main')`), `form[data-ajax]` posts by fetch and reads JSON (`row` / `reload` / `redirect` / 422 errors under `[data-field]`), `data-confirm*` → SweetAlert2, `table[data-datatable]` → server-side DataTables 2.0 with `window.dataTables` row API. Logo is cropped in CSS (`.brand-logo`) because `logo.png` has wide white margins.
- **Depends on:** every module's views; `messages.roles.select_all`, `messages.account.dashboard` texts
- **Decisions:**
  - Admin and student areas share one shell (`main`), each with its own sidebar / logout route.
  - Responsive (user, 2026-12-08, very important): every screen must work on phones, tablets / iPads and desktops (rule in CLAUDE.md Conventions). Template handles the sidebar (slide-in below 1025px) and page padding; `custom.css` "Responsive" section adds: list cells `nowrap` + sideways scroll (`td.text-wrap` opt-out), phones: 16px inputs (no iOS zoom), page actions / filters / form buttons full width, DataTables footer stacked; popup is `modal-fullscreen-sm-down`; row "⋮" menu uses Popper `strategy: fixed` so `.table-responsive` doesn't clip it; viewport allows pinch zoom (`viewport-fit=cover`).
  - All assets are local (no CDN); DataTables + SweetAlert2 come from the template's `js/plugins`.
  - HighPoint menus/pages dropped; i18next / multi-lang.js not loaded (texts in Laravel lang files).
  - Language (user, 2026-12-08): English only for now, maybe English + Arabic later. Layouts read the locale: `<html lang dir>` + `data-pc-direction` (`rtl` for locales in `config('layoutmodule.rtl_locales')` = `['ar']`), template `custom_rtl.css` loaded only for RTL. JS texts live in `messages.js` (`lang/{locale}/messages.php`), printed as `window.lo7a.lang` by `partials/body-scripts`, read with `t('key', {name})` (`custom.js`, also used by `datatables.js`). `lang/ar/messages.php` kept in step with `lang/en/messages.php` (same keys). No language switcher / locale middleware yet — add one when Arabic is turned on.
  - Brand colors (2026-12-08): dark `#15181a`, accent `#c2410c`, white `#ffffff`. The template's blue `#04a9f5` and its tints / shades were replaced in place with the same tints / shades of `#c2410c` in our copies of `public/assets/admin/css/style.css` + `style-preset.css` (257 values); text / heading / sidebar colors = `#15181a` via variables at the top of `custom.css` (`--lo7a-*`). Re-copying the template CSS from DESIGN would undo the recolor.
- **Pending:** language switcher + locale middleware (when Arabic is wanted); fill the ~100 missing rules of `lang/ar/validation.php`; `partials/gallery` and `partials/images-input` (listed in CLAUDE.md) not ported yet — port with the first upload screen. Dark mode / sidebar settings of the template not wired.

### UserModule (shared account code)
- **Last updated:** 2026-12-08
- **Files:** `database/Migrations/2026_12_07_000001_create_users_table.php`; `app/Models/User.php`, `app/Models/Concerns/HasUserAccount.php`, `app/Contracts/Userable.php`; `app/Repositories/UserRepository.php`; `app/Services/{UserService,AuthService}`; shared texts in `messages.auth` (`login`, `remember`, `inactive`); `routes/web.php` (empty — no pages)
- **How it works:** `users` is the single login table (guard `web`): email, password, `morphs('userable')` (`userable_type` / `userable_id`, unique pair) — the STRUCTURE (Pivot) pattern. Name / phone / status live on the userable (`students` in StudentModule, `admins` in AdminModule), which uses `HasUserAccount` (`user()` morphOne, `isActive()`; deleting it deletes its User) and implements `Userable` (`homeRoute()`, `isActive()`, `STATUSES`). `User::isActive()` / `displayName()` read the userable; `User::hasUserableType($class)` checks the owner type. `AuthService::login(..., $userableType)` only lets the given userable class in and refuses an inactive one; `AuthService::sendResetLink($email, $userableType)` sends the link only to that type. `UserService::createFor($userable, ...)` creates the login.
- **Depends on:** AdminModule (`User::isAdmin()` imports Admin — kept, used by `Gate::before` / `EnsureAdmin`), `app/Helpers/SafeMorphHelper` (User::userable), spatie `HasRoles` on User
- **Decisions:**
  - `users` holds only the login (user, 2026-12-08); `userable_type` / `userable_id` are not fillable, they are set only by `$userable->user()->create()`.
  - No morph map (user, 2026-12-08): `users.userable_type` stores the full class name (`Modules\StudentModule\app\Models\Student`, `Modules\AdminModule\app\Models\Admin`), spatie's `model_has_roles.model_type` stores `Modules\UserModule\app\Models\User`. Moving a userable class = a new migration updating the column (see StudentModule). `SafeMorphHelper` makes an unknown stored class read as null instead of failing.
  - UserModule must not depend on StudentModule (user, 2026-12-08): no `isStudent()`; callers pass the class (`hasUserableType(Student::class)`).
  - Default `0001_01_01_000000_create_users_table` migration now creates only `password_reset_tokens` + `sessions`.
- **Pending:** none (student items moved to StudentModule).

### StudentModule
- **Last updated:** 2026-12-08
- **Files:** `database/Migrations/2026_12_07_000002_create_students_table.php` (moved from UserModule, same filename — already ran, not re-run), `2026_12_08_000001_move_student_class_to_student_module.php` (data: `users.userable_type` `Modules\UserModule\app\Models\Student` → `Modules\StudentModule\app\Models\Student`, with `down()`); `app/Models/Student.php`; `app/Repositories/StudentRepository.php`; `app/Services/StudentService.php` (`register`, `newReferralCode`, `normalizeReferralCode`); `app/Http/Controllers/Auth/StudentAuthModuleController.php`, `Account/StudentAccountModuleController.php`; `app/Http/Requests/{LoginStudentRequest,RegisterStudentRequest,ForgotPasswordRequest,ResetPasswordRequest}`; `app/Http/Middleware/EnsureStudent.php` (alias `student`, registered in `StudentModuleServiceProvider`); `routes/web.php`; views `auth/{login,register,forgot-password,reset-password}`, `account/dashboard`; texts in `messages.auth` / `messages.account`
- **How it works:** Register (`StudentService::register`) creates Student + User (via `UserService::createFor`) in a transaction, generates an 8-char `referral_code`, and links `referred_by` from the input or `?ref=`. Login at `/login` calls `AuthService::login(..., Student::class)`. Password reset uses Laravel's broker; links go to students only (`sendResetLink($email, Student::class)`). `student` middleware: guest → `login`, inactive → logged out with `messages.auth.inactive`, other userable → 403. Routes (unchanged names / URLs): `login`, `login.store`, `register`, `register.store`, `password.{request,email,reset,update}`, `account.dashboard`, `account.logout`. No seeders / factories (tests use `StudentService::register`).
- **Depends on:** UserModule (User, Userable, HasUserAccount, AuthService, UserService, `messages.auth.inactive`), LayoutModule (`auth.main`, `account.main` / sidebar)
- **Decisions:**
  - Split from UserModule (user, 2026-12-08): everything student-specific lives here; UserModule keeps only shared account code.
  - `pickup_point_id` has no FK yet (no `pickup_points` table). Register uses `validated()` only (tested).
- **Pending:** own reset-password email (translatable); student profile / change-password page; email verification (not requested); admin students list (`can:students`).

### AdminModule
- **Last updated:** 2026-12-08
- **Files:** `database/Migrations/2026_12_07_000002_create_admins_table.php`, `..._000003_create_permission_tables.php` (spatie, moved here); `database/Seeders/{AdminModuleDatabaseSeeder,PermissionsSeeder,SuperAdminSeeder}`; `app/Models/Admin.php`; `app/Repositories/{AdminRepository,RoleRepository,PermissionRepository}`; `app/Services/{AdminService,RoleService}`; `app/Http/Controllers/Auth/AdminAuthModuleController.php`, `Admin/{DashboardAdminModuleController,AdminAdminModuleController,RoleAdminModuleController}`; `app/Http/Requests/{LoginAdminRequest,AdminRequest,RoleRequest}`; `app/Http/Middleware/EnsureAdmin.php` (alias `admin`); `routes/web.php`; views `auth/login`, `dashboard`, `admin/admins/*`, `admin/roles/*`; texts in `messages.admins` / `messages.roles` / `messages.permissions`
- **How it works:** `/admin/login` (guest) and everything else under `/admin` behind `admin` (userable is an Admin, active; students get 403, guests → `admin.login`). Admins and Roles CRUD are `role:super-admin` only, listed with DataTables, create / edit in the popup. `admins` holds name / phone / status, its User the email / password; the list joins `users` for the email. An admin has exactly one role (spatie, on User). `Gate::before` returns true for super-admin, so it holds no permissions itself. Guards: can't delete / deactivate yourself, can't drop your own super-admin role, at least one active super-admin stays; the `super-admin` role can't be edited / deleted; a role in use can't be deleted.
- **Depends on:** UserModule (User, UserService, AuthService, `messages.auth.login/remember` on its login page), LayoutModule, spatie/laravel-permission (`role` / `permission` aliases in `bootstrap/app.php`)
- **Decisions:**
  - Permissions (guard `web`): `orders, students, pricing, coupons, referrals, ratings, content, admins` — `PermissionsSeeder::PERMISSIONS`, labels in `messages.permissions`. New admin screens: route `can:<permission>` + sidebar item in `@can`.
  - Admins / Roles screens are super-admin only (as requested), so the `admins` permission is not used yet.
  - Seeded super-admin: `admin@lo7a.net` / `password` (change it after the first login).
- **Pending:** decide whether the `admins` permission should open the Admins screen for sub-admins; admin "my profile / change password" page.

## Dependencies map
- **UserModule** ↔ StudentModule + AdminModule: shared `users` table, userable class names, `AuthService` login / reset, `HasUserAccount`, shared `messages.auth` texts. UserModule never imports StudentModule.
- **StudentModule** ↔ LayoutModule (`account/*` layout), future Referral / Order / admin students screens.
- **AdminModule** ↔ every future admin screen: permission names must match `PermissionsSeeder::PERMISSIONS`.
- **LayoutModule** ↔ all views: partials, `config('layoutmodule.form.*')`, `custom.js` / `datatables.js` data attributes and JSON answers.
- **AppServiceProvider** ↔ all: `Gate::before`, `Str::humanize`.
- **Model classes** ↔ data: `users.userable_type` / `model_has_roles.model_type` hold class names — moving a model = a new migration updating them (with `down()`), like StudentModule's.

---

## Session log

### 2026-12-08 — Fully responsive (phones / tablets)
- **Changed:** viewport meta (pinch zoom allowed) in `main` + `auth/main`; popup `modal-fullscreen-sm-down`; row-menu dropdown `strategy: fixed`; `flex-wrap` on checkbox-list header / form actions; page header `g-2`; `custom.css` "Responsive" section (table nowrap + scroll, phone rules for inputs, actions, filters, DataTables footer, form buttons, popup header); CLAUDE.md responsive rule. 24 tests pass; not checked in a real browser / device yet
- **Why:** User: the project must be fully responsive on mobile, iPads and tablets (very important)
- **Affects:** LayoutModule (all pages), every future screen
- **Commit:** pending

### 2026-12-08 — English UI (Arabic later) + all texts in lang/{en,ar}/messages.php
- **Changed:** `APP_LOCALE=en`, `APP_NAME=Lo7a`, faker `en_US` (`.env`, `.env.example`). Layouts take `lang` / `dir` / `data-pc-direction` from the locale (`layoutmodule.rtl_locales` = `['ar']`), `custom_rtl.css` only for RTL, Cairo `@font-face` moved into `custom.css`. Module `lang/` folders removed: all app texts in `lang/{en,ar}/messages.php` (sections `ui`, `js`, `auth`, `account`, `admins`, `roles`, `permissions`), calls `__('messages.<section>.<key>')` (159 replaced); `lang/ar/auth.php` = Laravel's lines only; `lang/en/{auth,passwords,validation,pagination}.php` copied from the framework. JS texts moved out of `custom.js` / `datatables.js` into `messages.js` (`window.lo7a.lang`, `t()`). Header welcome + roles separator via lang; super-admin seeder name, partial comments, test data in English; new test `test_direction_follows_the_locale` (24 tests pass); every used key checked in en + ar; CLAUDE.md language rule + project structure
- **Why:** User: English only for now, maybe English + Arabic later; all texts in one lang file per language named `messages`
- **Affects:** LayoutModule (all pages), every module's views / controllers / requests, JS, tests
- **Commit:** pending

### 2026-12-08 — StudentModule split from UserModule
- **Changed:** new `Modules/StudentModule` (Student model / repo / service, student auth + account controllers, Form Requests, `student` middleware, routes, views, `studentmodule::auth` / `account` lang, students migration moved with the same filename); UserModule keeps User, Userable, HasUserAccount, AuthService, UserService, users migration. `User::isStudent()` → `hasUserableType($class)`; `AuthService::sendResetLink($email, $userableType)`. Data migration `2026_12_08_000001_move_student_class_to_student_module` (ran locally; local DB had no students). Controllers renamed `StudentAuthModuleController` / `StudentAccountModuleController`, `LoginUserRequest` → `LoginStudentRequest`. Tests, account sidebar, `modules_statuses.json`, CLAUDE.md updated; new test for the data migration (23 tests pass).
- **Why:** User wants student code in its own module, UserModule shared only
- **Affects:** UserModule, StudentModule, AdminModule login texts, LayoutModule account sidebar, tests
- **Commit:** `0d71433` (AdminModule, UserModule, StudentModule)

### 2026-12-08 — userable_type = class name
- **Changed:** removed `Relation::enforceMorphMap` (AppServiceProvider); `users.userable_type` now stores `Modules\...\Admin` / `Modules\...\Student`; login / list / `User::isAdmin()` compare with `Admin::class` / `Student::class`; tests, CLAUDE.md "Accounts", migrations comments updated; local DB re-seeded
- **Why:** User wants the full class name in userable_type
- **Affects:** UserModule, AdminModule, any future morph column
- **Commit:** `0d71433` (AdminModule, UserModule, StudentModule)

### 2026-12-08 — users = login only (userable morph)
- **Changed:** `users` now has only email, password, `userable_type` / `userable_id` (was name / phone / status + `profile` morph); name / phone / status moved to `students` and `admins`; `Profile` contract → `Userable`; services, admin list / form, layouts, tests, CLAUDE.md "Accounts" updated. The (uncommitted, local-only) migrations were edited and re-run with `migrate:fresh --seed`.
- **Why:** User asked for the same users table as their other projects (userable_type / userable_id)
- **Affects:** UserModule, AdminModule, layouts (header name)
- **Commit:** `0d71433` (AdminModule, UserModule, StudentModule)

### 2026-12-08 — Brand colors
- **Changed:** template CSS copies recolored (blue → `#c2410c`), `custom.css` brand variables (`#15181a` text, white backgrounds), confirm buttons use the brand color (`custom.js`), DataTables "loading" text in Arabic (`datatables.js`)
- **Why:** User gave the project palette (#15181a, #c2410c, #ffffff)
- **Affects:** All pages (LayoutModule)
- **Commit:** `0d71433` (AdminModule, UserModule, StudentModule)

### 2026-12-07 — Foundation: layout, accounts, admins & roles
- **Changed:** LayoutModule (DESIGN look, RTL, Lo7a logo, ported custom.js / datatables.js), UserModule (users + students, student auth, `student` middleware, /account), AdminModule (admins, admin login, `admin` middleware, Admins + Roles CRUD, seeders), spatie/laravel-permission, Arabic lang files, 22 feature tests
- **Why:** User asked for the base build from the DESIGN and STRUCTURE references
- **Affects:** Every future module
- **Commit:** `0d71433` (AdminModule, UserModule, StudentModule)

### 2026-12-07 — Add layered architecture rule
- **Changed:** `CLAUDE.md`: added the "Project Architecture" section; `docs/progress.md`: filled in from the template
- **Why:** User asked for the layering rule
- **Affects:** All future modules
- **Commit:** `0d71433` (AdminModule, UserModule, StudentModule)
