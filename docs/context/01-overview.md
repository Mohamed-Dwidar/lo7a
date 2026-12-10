# 01 — Overview

> What Lo7a is and the rules the code follows. Tables and flows: `02-database-and-flows.md`. Layouts, partials and JS: `03-layouts-and-views.md`. Module decisions and dependencies: `04-decisions.md`. Current state and the session log: `../progress.md`.

---

## What it is

Lo7a (lo7a.net) is a platform where students upload drawings, set print specs per file, and receive the printed boards at their college or another address. It has three parts: the landing page, the student account and the admin dashboard. There is no online payment gateway; students pay by cash, InstaPay or wallet.

## Stack

- Laravel 13 / PHP 8.4, MySQL 8.4. Timezone `Africa/Cairo` (`APP_TIMEZONE`): delivery times, lead hours and coupon days are local times
- Production is **shared hosting**: no system packages, limited memory / time; anything heavy needs a pure-PHP path and a guard (e.g. the PDF page count), and scheduled commands need the cron `* * * * * php artisan schedule:run`
- Blade + jQuery (`custom.js`) + DataTables 2 (server side) + SortableJS 1.15 (drag and drop rows, local copy) + pdf.js 4.10 (browser page count on New order, local copy) + Chart.js 4.6 (admin dashboard, local copy), Bootstrap 5.3 admin template
- Packages: nwidart/laravel-modules, prettus/l5-repository, yajra/laravel-datatables-oracle, spatie/laravel-permission, smalot/pdfparser (last fallback of the PDF page count)
- Auth: custom, a single `web` guard

## Architecture

Every request goes **Controller → Service → Repository → Model**. Each layer receives the next one through its constructor.

| Layer | Folder | Does | Never |
|---|---|---|---|
| Controller | `app/Http/Controllers/{Admin\|Account\|Auth\|Guest}` | Validates with a Form Request, calls a Service, returns the response | Calls a Repository or Model |
| Service | `app/Services` | Business logic, transactions | Queries Models (but it may call methods on a model it got from a repository, e.g. `$role->syncPermissions()`) |
| Repository | `app/Repositories` (extends prettus `BaseRepository`, no interfaces yet) | All queries and persistence | — |
| Model | `app/Models` | Relations, casts, scopes | Business logic |

**Modules:** `Modules/{Name}Module/` holds `app/…`, `database/{Migrations,Seeders}`, `resources/views`, `routes/web.php`, and `Providers/` (listed in `module.json`).
- Namespaces: `Modules\{Name}Module\app\…`. Seeders use `…\database\Seeders` (lowercase, to match the folder on Linux).
- Controller names: `{Thing}{Area}ModuleController`, e.g. `AdminAdminModuleController`, `StudentAuthModuleController`.

**Current modules:**
- **UserModule** — shared account code
- **StudentModule** — student auth, the student area (profile, password, address) and the admin students screens (`can:students`)
- **AdminModule** — admin auth, admins, roles, permissions, "My account" of the logged-in admin (no permission needed)
- **PickupPointModule** — pickup points (colleges, any spot), admin-managed, with a delivery fee
- **PaperModule** — paper types, paper sizes and the price matrix (`can:pricing`)
- **ExtraModule** — paid extras per file / per order (`can:pricing`; some fields super-admin only)
- **ZoneModule** — delivery zones of student addresses (`can:zones`)
- **SettingModule** — site settings (super-admin); also stores the referral settings (own page)
- **ReferralModule** — referral rewards, payouts, referral settings page, student "My referrals" (`can:referrals`); hooks called by OrderModule
- **CouponModule** — discount coupons and their uses (`can:coupons`); hooks called by OrderModule
- **OrderModule** — orders. Student side: uploads (private disk), PDF page count, pricing, place / cancel, My orders, file downloads. Admin side (`can:orders`): list, order page, status / payment / delivery changes, page fixes, ZIP; file purge (super-admin). Order statuses table
- **DashboardModule** — the admin home (`admin.dashboard`): period / now numbers, charts, short order lists. No tables; reads only through other modules' services
- **LayoutModule** — layouts and shared partials; no pages of its own

**Shared code outside the modules:**
- `app/Helpers/`:
  - `SafeMorphHelper`: a morphTo that returns null for an unknown or empty type
  - `LocalizedHelper`: maps `name_ar` / `name_en` to `->name`
  - `UploaderHelper`: needs `intervention/image`, which is not installed yet
- `app/Providers/AppServiceProvider.php`: the `Str::humanize()`, `Str::money()` (`1,250.50 EGP`, `ui.money`), `Str::fileSize()` (`3.1 MB`; not `Number::fileSize`, which needs the intl extension) and date macros `Str::date()` / `Str::dateTime()` / `Str::shortDate()` (`ui.formats`, Carbon `translatedFormat` in the app locale) and `Gate::before` for super-admin
- `app/Repositories/Concerns/SortOrderQueries` + `app/Services/Concerns/ReordersRows`: drag and drop order of an admin list (a repository uses the first, its service the second and gives `sortRepository()`; `nextSortOrder()` puts a new row last)
- `app/Http/Requests/RowActiveRequest` (row toggle) and `ReorderRequest` (abstract, a subclass sets `$table`)
- `database/fixes/`: data-fix SQL files named `YYYY-MM-DD-<what>.sql`. Claude writes and tests them on the local DB; the user runs them on the server.

## Accounts

- **`users` is the login only:** email, password, `userable_type` / `userable_id`. Name, phone, status and all other data live on the userable.
- **Userables:** `students` (StudentModule) and `admins` (AdminModule). Each implements `Userable` and uses `HasUserAccount`. Student-only data (`referral_code`, `referred_by`, `balance`, `first_order_id`, `pickup_point_id`) lives in `students`; delivery addresses in `student_addresses`.
- **No morph map:** the database stores full class names. Moving or renaming a userable class (or `User`) needs a new migration that updates `users.userable_type` / `model_has_roles.model_type`, with a `down()`.
- **UserModule never imports a userable module.** The owner passes its class: `hasUserableType(Student::class)`, `AuthService::loginFound(…, Student::class)` (students log in with their mobile number; admins with email through `AuthService::login(…, Admin::class)`). Each userable module owns its own auth pages, middleware and views. There are no type helpers like `isAdmin()` / `isStudent()` on `User`; callers use `hasUserableType(Admin::class)` (e.g. `EnsureAdmin`, `Gate::before` in `AppServiceProvider`).
- **Areas:** `/account/*` sits behind `student`; `/admin/*` (all but the login page) sits behind `admin`. Registering creates a Student and its User only, and never takes `userable_type` from the request.
- **Student pages never take an id:** every `account.*` route works on the logged-in student (`$request->user()->userable`), so one student can't reach another's data.
- **Roles (spatie, on `User`):** `super-admin` passes every check (`Gate::before`). Sub-admins get one role made of permissions from `PermissionsSeeder::PERMISSIONS`.
- **A new customer type later** = a new userable table and model (`Userable` + `HasUserAccount`).

## Language

- **One UI language for now:** English (`APP_LOCALE=en`, LTR). Arabic may become a second language later.
- **All UI texts** go in one file per section, `lang/en/<section>.php`, used as `__('<section>.<key>')`. There are no `lang` folders inside modules.
  - Sections: `ui`, `js`, `auth`, `account`, `student_ui`, `pickup_points`, `paper_types`, `paper_sizes`, `paper_prices`, `extras`, `zones`, `students` (admin screens), `settings`, `referrals`, `coupons`, `order_statuses`, `orders` (admin screens in `orders.admin`), `order_files`, `dashboard`, `admins`, `admin_account`, `roles`, `permissions`.
  - `auth.php` also holds Laravel's own `failed` / `password` / `throttle`.
  - A new feature adds its own file. Never name a section like one of Laravel's groups below.
- **JS texts** go in `lang/{locale}/js.php` (printed as `window.lo7a.lang`) and are read with `t('key', {name})`.
- **`lang/ar/`** has the same files and keys. Add or change a key in both files.
- **Other lang files** are Laravel's own groups only (`passwords`, `validation`, `pagination`), present in both languages.
- **Direction** comes from the locale (`config('layoutmodule.rtl_locales')` = `['ar']`); never hard-code `dir`.
- Code, DB and comments are in English.

## Design

- **Template:** "Light Able" (Bootstrap 5, from the DESIGN reference). Behaviour patterns come from the STRUCTURE reference (Pivot).
- **Brand colors:** dark `#15181a`, accent `#c2410c`, white `#ffffff`. **Font:** Cairo. **Text size:** body .90rem (14.4px), `p` and admin sidebar links 15px (`custom.css`; the template's are 14px). **Logo:** `public/assets/images/logo.png` (student pages) and `logo-h.png` (horizontal: admin login, sidebar, dashboard).
- **CSS / JS:** all custom CSS goes in `public/assets/css/custom.css`; all assets are local (no CDN).
- **Two looks:**
  - **Admin** (`/admin/*`, admin login): the template shell with sidebar.
  - **Student** (`/account/*`, student login / register / password pages): its own "Student theme" — top navbar, no sidebar, light engineering-paper grid background, sharp corners, clear dark borders, brand colors. Never use the admin shell for student pages.
- **Reusable UI:** use the LayoutModule partials (see `03`).

## Responsive (very important)

Every page must be fully usable on phones, tablets / iPads and desktops, both portrait and landscape. This covers the landing page, student area, admin, guest pages and popups.
- Use the Bootstrap 5 grid (`col-12 col-md-6 …`); never fixed widths.
- Put tables inside `.table-responsive`. Cells don't wrap, so the table scrolls; use `td.text-wrap` for long text.
- No hover-only actions. Touch targets at least 40px.
- Check every new screen at **375px, 768px and 1024px**.

What is already built for this is listed in `03` §6.

## Conventions

- **Routes:** named `{area}.{module}.{action}` (e.g. `admin.orders.index`, `account.orders.show`). Always use named routes, never hard-coded URLs.
- **Validation:** Form Requests; use `validated()` only.
- **Admin screens:**
  - Add a route with `can:<permission>` and a sidebar item inside `@can`.
  - Permission names must match `PermissionsSeeder::PERMISSIONS`; labels go in `permissions`.
- **Naming:** snake_case columns, plural tables, singular models. Use generic names in code (`User`, `pickup_points`); the word "Student" appears only in UI texts.
- **Soft deletes:** for every new table, decide whether it needs soft deletes. Use them for business records that other rows or history point to (accounts, places, coupons …), not for pivot / log / child rows or money records (orders are cancelled, never deleted). Uniqueness checks and guards must say whether they count soft-deleted rows, and relations that show history use `withTrashed()`. Soft-deleted now: `students`, `pickup_points`, `paper_types`, `paper_sizes`, `extras`, `zones`, `coupons`. Not soft deleted on purpose: `order_statuses` (fixed rows), the order tables (`orders`, `order_files`, `order_extras`, `order_status_logs`, `order_payments`: money records, an order is cancelled, never deleted; `order_uploads`: temporary, deleted by the cleanup), `referral_rewards` (the pending reward of a cancelled first order is deleted) / `referral_payouts` (never edited) / `coupon_usages` (the use of a cancelled order is deleted).
- **Forms (user, 2026-12-11):** every form (admin popups and pages, student and auth pages) follows this layout:
  - Group fields by meaning, not by available space: a row holds fields that belong together, never unrelated fields just because there is room.
    - The identity / main field (name, title, email) has its own row.
    - Related pairs share a row: width + height, B&W + color price, area (zone) + street, building + floor + apartment, password + confirm, min + max, lat + lng.
    - A select that defines the item (type, applies to, method) sits with the field it qualifies (price + applies to, payout method + reference, discount type + value + max).
    - Toggles / checkboxes (Active …) go together at the end, before the buttons.
  - Size rows with the field partial's `wrapperClass`: nothing (= `col-12`) for a single field, `col-md-6` for a pair, `col-md-4` for a triple. Phones always stack (`col-12`). Settings definitions use `'col'`.
  - Compact: no extra headings, dividers, empty columns or spacing between fields, unless the form has clearly separate sections (e.g. settings groups). A hint only when the label isn't enough, one short line.
  - Example (Add paper size): Name; Width + Height; Active.
- **Select labels:** shown exactly as written in the lang files or the DB (sentence case, e.g. "Fixed amount"); never auto-capitalised. A select never shows raw keys.
- **Money:** `decimal(10,2)` columns, `decimal:2` casts, shown with `Str::money()`. No number input (price, amount, discount, percent, size …) is full width (user): the `field` partial makes every `type => number` narrow (`.field-number`, max 220px); give it its unit with `'money' => true` (currency) or `'addon'` (`ui.units.*`). Settings: `'money' => true` / `'unit' => 'percent'` in `DEFINITIONS`. Hand-made inputs: `.field-number` (+ `.input-group` and the addon). A change to `students.balance` happens in the same DB transaction as the reward / payout rows, with the student row locked (`lockForUpdate`).
- **Dates and counts on screens:** never raw `Y-m-d`: human dates through the `Str::date*` macros ("Thu, 10 Dec 2026 · 1:30 PM", a no-break space before the dot); counts through `trans_choice` (1 page / 2 pages; Arabic lines have the 1 / 2 / 3–10 / 11+ forms).
- **Order prices (decided 2026-12-10):** an order line stores a snapshot of its unit price, extras and delivery fee at order time; never read live prices for old orders. The discount rule is a snapshot too (`discount_type` / `discount_rate` / `discount_max`), so an admin page fix recalculates from the order's own numbers. Prices are computed on the server only (`OrderPricingService`); the browser shows what `account.orders.quote` returns.
- **Files from students:** private disk only (`storage/app/private`, never a public URL); uploads are temporary until an order takes them. A super-admin may purge the files of old closed orders: the rows stay (`purged_at`), every screen shows "File removed".
- **Tests:** feature tests in `tests/Feature`. Create students through `StudentService::register`.
