# Project: Lo7a

@docs/progress.md

## Before you start (every session)

1. `docs/progress.md` is loaded above — treat it as the latest state, decisions, and cross-module dependencies.
2. Run `git log --oneline -15` to see recent changes.
3. If the task touches a module listed under "Dependencies map", check the related files before editing.

## When a task or feature is done

When a task is finished, or when I say "update progress" or run /checkpoint, update `docs/progress.md`:

- Edit the relevant module section (files, how it works, dependencies, decisions, pending) — don't just append.
- Add one entry to the session log; keep only the last 10 entries.
- Update "Current status". Then suggest a commit message.

## About

Lo7a (lo7a.net): Arabic platform where students upload drawings, set print specs per file, and receive printed boards at their college or another address. Three parts: Landing page, Student account, Admin dashboard. No online payment gateway (cash / InstaPay / wallet).

## Stack

- Framework: Laravel 13 / PHP 8.4
- Database: MySQL 8.4
- Frontend: Blade + jQuery (`custom.js`) + DataTables, Arabic RTL
- Auth: custom, single `web` guard (see Accounts)
- Permissions: spatie/laravel-permission (on `User`)
- Key packages: nwidart/laravel-modules, prettus/l5-repository, yajra/laravel-datatables-oracle

## Commands

- Dev server: `php artisan serve`
- Assets: `npm run dev`
- Migrate: `php artisan migrate`
- Tests: `php artisan test`
- Clear caches: `php artisan optimize:clear`

## Project structure

- `Modules/{Name}Module/` — one module per feature: `app/{Http/Controllers/{Account|Admin|Guest|Auth}, Http/Requests, Models, Repositories, Services}`, `database/Migrations`, `resources/views`, `routes/web.php`
- `Modules/LayoutModule/` — layouts (`main`, `admin/*`, `account/*`, `modal`), sidebars, shared partials (`partials/field`, `checkbox`, `filter-options`, `row-menu`, `row-toggle`, `form-actions`, `datatable-*`, `gallery`, `images-input`), `config/config.php` (form / menu class strings)
- `app/Helpers/` — traits: `LocalizedHelper` (name_ar/name_en → `->name`, `orderByLocalized`), `SafeMorphHelper` (morphTo → null for unknown / empty types; uses `app/Models/Relations/SafeMorphTo`), `UploaderHelper`
- `app/Providers/AppServiceProvider.php` — `Str::humanize()` macro, `Gate::before` for super-admin
- `public/assets/css/custom.css` — ALL custom CSS; `public/assets/js/custom.js` — modal, ajax forms, dynamic forms, toggles; `public/assets/js/datatables.js` — DataTables + `window.dataTables` row API
- `database/fixes/` — data fix SQL files (`YYYY-MM-DD-<what>.sql`), written by Claude, tested on the local `lo7a` DB, run by the user on the server

## Accounts (core decision)

- `users` = login only: email, password, `userable_type` / `userable_id` (`morphs('userable')`, unique pair) — same pattern as STRUCTURE (Pivot).
- Userables: `students` (StudentModule), `admins` (AdminModule), each with name, phone, status (+ its own data); they implement `Userable` and use `HasUserAccount`. `userable_type` stores the full class name (`Modules\StudentModule\app\Models\Student`, `Modules\AdminModule\app\Models\Admin`, no morph map) — moving / renaming a userable class needs a new migration updating `users.userable_type` (and `model_has_roles.model_type` for `User`), with `down()`.
- UserModule = shared account code only (`User`, `Userable`, `HasUserAccount`, `AuthService`, `UserService`, users migration). It never imports a userable's module: the owner module passes its class (`$user->hasUserableType(Student::class)`, `AuthService::login(..., Student::class)`). Each userable module owns its auth pages, middleware, views and lang.
- Student-only data (referral_code, referred_by → students.id, balance, pickup_point_id) lives in `students`, not `users`.
- Admin areas: `/admin/*` behind `admin` middleware (AdminModule; userable is an Admin) on the whole route group. Student area: `/account/*` behind `student` middleware (StudentModule).
- Register creates Student + User only; never accept `userable_type` from the request.
- Roles: `super-admin` bypasses all (Gate::before); sub-admins get custom permissions.
- New customer types later = new userable table + model (`Userable` + `HasUserAccount`).

## Conventions

- Route names: `{area}.{module}.{action}` (e.g. `admin.orders.index`, `account.orders.show`)
- Always use named routes — never hardcoded URLs
- Validation: Form Requests
- Business logic: in Services — flow is Controller → Service → Repository → Model (see Project Architecture)
- Reusable UI: `Modules/LayoutModule` partials
- Language / direction: Arabic RTL UI; code, DB and comments in English; UI texts via lang files
- Naming: snake_case DB columns, plural tables, singular models; generic names in code (`User`, `pickup_points`), "طالب" only in UI texts

## Dependencies map (what affects what)

- **UserModule** ↔ StudentModule + AdminModule (shared `users` table, `Userable` / `HasUserAccount`, `AuthService`, `usermodule::auth` shared texts); OrderModule (orders.user_id). UserModule depends on neither userable module's code except the existing `User::isAdmin()` (AdminModule).
- **StudentModule** ↔ UserModule (User, AuthService, UserService), LayoutModule (`account/*` layout + sidebar use `studentmodule::account`), AdminModule (admin screens on students later), ReferralModule (students.referred_by, balance), OrderModule (student area)
- **AdminModule** ↔ every admin screen (permissions names must match seeder)
- **LayoutModule** ↔ all modules' views

## Rules

- Before renaming anything shared (routes, components, config keys, permission names, model classes stored in morph columns), search the whole project for references and update them all.
- Never edit migrations that already ran — create a new migration.
- Ask before deleting files or changing shared layouts.
- Keep changes minimal and scoped to the task.

# Project Architecture

This project follows a layered architecture. Every request must flow through these layers in order:

**Controller → Service → Repository → Model**

- **Controllers** (`Modules/{Name}Module/app/Http/Controllers/...`) handle HTTP concerns only: validate input (via Form Requests), call a Service, and return a response. Controllers must never call Repositories or Models directly.
- **Services** (`Modules/{Name}Module/app/Services`) contain business logic. Services call Repositories for data access and must never query Models directly.
- **Repositories** (`Modules/{Name}Module/app/Repositories`) are the only layer that talks to Eloquent Models. They encapsulate all queries and persistence.
- **Models** (`Modules/{Name}Module/app/Models`) define Eloquent models, relationships, casts, and scopes only — no business logic.

Inject dependencies through constructors (e.g. a Controller receives its Service, a Service receives its Repository) and let Laravel's container resolve them.
