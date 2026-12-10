# Project: Lo7a

@docs/progress.md
@docs/context/01-overview.md

## Project docs

Auto-loaded (above), nothing else is:
- `docs/progress.md`: current status, next up, known issues, pending per module, last 5 log entries.
- `docs/context/01-overview.md`: what it is, stack, architecture, accounts, language, design, responsive rules, conventions.

Read only when needed, and only the section you need:
- `docs/context/02-database-and-flows.md`: tables, relations, migrations, seeders, flows. Before touching the DB, auth or a list / form flow.
- `docs/context/03-layouts-and-views.md`: layouts, shared partials with params, JS data attributes, page templates. Before writing views.
- `docs/context/04-decisions.md`: decisions per module + the dependencies map. Before changing a module: its section and its dependencies line.
- `docs/archive/progress-log.md`: old log entries and old status texts. Only to find out when or why something old changed; search it, never read it whole.

## Before you start (every session)

1. Treat `docs/progress.md` as the latest state and `01-overview.md` as the rules.
2. Run `git log --oneline -15` to see recent changes.
3. If the task touches a module, read its section and its "Dependencies map" line in `04-decisions.md`, and check the related files before editing.

## Keep context small

- Read files partially: search / grep first, then read the lines you need, not whole large files.
- Run only the tests related to the change (`php artisan test --filter=...`), never the full suite unless I ask.
- No browser screenshots unless I ask. The responsive rules in `01` still apply to the code.

## When a task or feature is done

When a task is finished, or when I say "update progress" or run /checkpoint:

1. Always update `docs/progress.md`, and keep it under ~80 lines:
   - Edit status, next up, known issues and pending in place; don't just append.
   - Add one entry to the session log (2 lines). When the log passes 5 entries, move the oldest to the top of the session log in `docs/archive/progress-log.md` (skip it if its full text is already there).
2. Update the `docs/context/` files only for big changes (new table / module, new flow, new rule / convention), not for UI tweaks or small fixes:
   - `01-overview.md`: rules and conventions
   - `02-database-and-flows.md`: tables, relations, migrations per module, seeders, flows
   - `03-layouts-and-views.md`: layouts, shared partials with params, JS data-attribute conventions, page templates
   - `04-decisions.md`: a decision about a module, or a changed dependency

   Skip any file the task didn't affect. Keep each fact in one file only.
3. Don't suggest a commit message (also not on /checkpoint).
4. Tests: write them only when the change touches money, permissions or non-trivial logic; skip them for UI / text tweaks.

## Commands

- Dev server: `php artisan serve`
- Assets: `npm run dev`
- Migrate: `php artisan migrate`
- Tests: `php artisan test --filter=OrdersTest` (full suite, only when asked: `php artisan test`)
- Clear caches: `php artisan optimize:clear`
- Scheduler: `php artisan schedule:run` (production: cron every minute); upload cleanup alone: `php artisan orders:clean-uploads`

## Rules

- Before renaming anything shared (routes, components, config keys, permission names, model classes stored in morph columns), search the whole project for references and update them all.
- Never edit migrations that already ran — create a new migration.
- Ask before deleting files or changing shared layouts.
- Keep changes minimal and scoped to the task.
