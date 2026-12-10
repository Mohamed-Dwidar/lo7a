# Project: Lo7a

@docs/progress.md
@docs/context/01-overview.md

## Project docs

- `docs/progress.md` (loaded above): current status, module status / pending, dependencies map, session log.
- `docs/context/01-overview.md` (loaded above): what it is, stack, architecture, accounts, language, design, responsive rules, conventions.
- `docs/context/02-database-and-flows.md`: tables, relations, migrations per module, seeders, flows (auth, middleware, lists, popup forms, roles). Read it before touching the DB, auth or a list / form flow.
- `docs/context/03-layouts-and-views.md`: layouts, shared partials with params, JS data-attribute conventions, page templates to copy. Read it before writing views.

## Before you start (every session)

1. Treat `docs/progress.md` as the latest state and `01-overview.md` as the rules.
2. Run `git log --oneline -15` to see recent changes.
3. If the task touches a module listed under "Dependencies map" (progress.md), check the related files before editing.

## When a task or feature is done

When a task is finished, or when I say "update progress" or run /checkpoint:

1. Always update `docs/progress.md`, and keep it short:
   - Edit the relevant module section (status, pending) in place; don't just append.
   - Add one entry to the session log, keeping only the last 10.
   - Update "Current status" and, if needed, the dependencies map.
2. Update the `docs/context/` files only for big changes (new table / module, new flow, new rule / convention), not for UI tweaks or small fixes:
   - `01-overview.md`: what it is, stack, architecture, accounts, language, design, responsive rules, conventions
   - `02-database-and-flows.md`: tables, relations, migrations per module, seeders, flows
   - `03-layouts-and-views.md`: layouts, shared partials with params, JS data-attribute conventions, page templates

   Skip any file the task didn't affect. Keep each fact in one file only.
3. Don't suggest a commit message (also not on /checkpoint).
4. Tests: write them only when the change touches money, permissions or non-trivial logic; skip them for UI / text tweaks. Don't re-run the full suite for UI-only changes.

## Commands

- Dev server: `php artisan serve`
- Assets: `npm run dev`
- Migrate: `php artisan migrate`
- Tests: `php artisan test`
- Clear caches: `php artisan optimize:clear`
- Scheduler: `php artisan schedule:run` (production: cron every minute); upload cleanup alone: `php artisan orders:clean-uploads`

## Rules

- Before renaming anything shared (routes, components, config keys, permission names, model classes stored in morph columns), search the whole project for references and update them all.
- Never edit migrations that already ran — create a new migration.
- Ask before deleting files or changing shared layouts.
- Keep changes minimal and scoped to the task.
