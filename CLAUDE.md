# CLAUDE.md

Fun Alter-Ego-Gram: a constrained anagram generator (Laravel 12, PHP 8.4, SQLite).
See [README.md](README.md) for setup and commands.

## Read first

- **[GLOSSARY.md](GLOSSARY.md) is the domain glossary.** Use its terms (Target, Signature,
  Remainder, Pin, Token, Pattern, AlterEgo, Target search, Target progress, Word
  catalog, Representative, Pattern catalog) in code, UI copy and commit messages, and
  respect its *Avoid* lists. If a new concept appears, add it there.
- Work in progress is specced under `.scratch/<feature>/` (a `map.md` plus numbered
  decision tickets in `issues/`). Read the relevant map before touching that feature.
- `docs/archive/` is historical and does **not** describe the current code.

## Commands

- Tests: `composer test`. Narrow with `php artisan test --filter=TargetSearchTest`.
- Style: `vendor/bin/pint` (check only: `vendor/bin/pint --test`)
- Fresh local DB: `php artisan app:rebuild-env` (destructive: `migrate:fresh` + seed)
- PHP comes from Herd (`php.bat`). Run it from PowerShell. It may not be on the Git Bash PATH.

## Architecture

HTTP controllers are being thinned. Domain behaviour belongs behind these service
seams in `app/Services`, which return DTOs from `app/Dtos`:

| Seam | Owns |
| --- | --- |
| `TargetSearch` | Creating a Target, matching Token words, filling Patterns, resuming search |
| `TargetProgress` | Target list/progress queries and starring AlterEgos |
| `WordCatalog` | Token word CRUD, fun/ok/boring curation, deferral |
| `WordCommitService` | Writing uncommitted DB words back to `resources/token_words` |
| `PatternCatalog` | Pattern list/CRUD, ranking, export, CLI listing |

Search pipeline: `TargetSearch` → `FillPatternSignaturesJob` /
`FillPatternSignaturesService` (DFS over Token signatures) →
`ExpandSignaturedPatternsJob` / `ExpandSignaturedPatternService` (formats AlterEgos
via `PhraseDto`). Jobs go through `App\Traits\ScalesJobs::scaledDispatch`, which runs
them inline unless `config('search.queue')` is set.

HTTP layer:
- `routes/web.php`: Blade pages and the HTML forms they submit. These have session
  and CSRF, and redirect with `->with('status', ...)` or validation errors.
- `routes/api.php`: JSON only, under `/api`, named `api.*`, called from page scripts.
  Success responses include `"ok": true`. Every failure (validation, 404, exceptions)
  is rendered once in `bootstrap/app.php` as `{"ok": false, "error": "...", "errors"?: {...}}`,
  so controllers never build error JSON or catch exceptions themselves.
- Validation lives in Form Requests (`app/Http/Requests`), not in controllers.
  Controllers read `$request->validated()` and delegate to a service seam.

Target show page: the markup is in `resources/views/targets/show.blade.php`, with
section partials in `resources/views/targets/show/`. Its Alpine component is
`resources/js/target-show.js` and its styles are `resources/css/target-show.css`, both
bundled by Vite (Alpine comes from npm, not a CDN). The server passes initial data as
one `Js::from($initial)` argument to `x-data="targetApp(...)"`. After editing JS or CSS,
run `npm run build`. Tests call `withoutVite()`, so they don't need a build.

Other pages (Targets list, Patterns, Words) extend `resources/views/layouts/app.blade.php`.
It provides the head, CSRF meta, base CSS (`resources/css/app.css`) and the site nav
partial `layouts/_nav.blade.php`, which Target show includes too. Pages set
`@section('title')` / `@section('content')`, and put page-specific CSS and JS in
`@push('styles')` / `@push('scripts')`. Site-nav styles target `.site-nav`, not bare `nav`,
because Laravel's pagination is also a `<nav>`. Pagination uses Laravel's plain
`pagination::default` view (set in `AppServiceProvider`), styled by `.pagination`.

Herd gotcha: Herd starts `npm run dev` on its own and writes `public/hot`, so pages load
assets from the Vite dev server at `[::1]:5173`. Claude's in-app browser can't reach
that address, so pages look unstyled there while it runs. Don't delete `public/hot`
(Vite removes it on exit). Check pages again once Herd's dev server has stopped.

## Data

- `resources/token_words/<token>/{fun,ok,boring}.txt` and
  `resources/patterns/patterns.json` are the source of truth. Seeders load them.
- Never commit database files or backups (`*.sqlite`, `*.bup`). Both are git-ignored.

## Conventions

- Put domain logic in the service seams, not in controllers or Blade.
- Add tests for new behaviour. Anything that touches the database or HTTP goes in
  `tests/Feature` (in-memory SQLite with `RefreshDatabase`). Only pure logic with no DB
  or HTTP goes in `tests/Unit`; run it alone with `php artisan test --testsuite=Unit`.
- Prefer idempotent writes (`upsert`/`firstOrCreate`) for bulk and repeatable operations.
- Commit messages: one sentence saying what moved or changed and why, in domain terms
  (see `git log`).
- Laravel Boost is installed (`php artisan boost:mcp`). Its generic Laravel
  guidelines are in `.junie/guidelines.md`.

## Git workflow

Solo project: no pull requests, no reviews.

- Small fixes and chores: commit straight to `master`.
- Features: a short-lived branch named for the feature (e.g. `remainder-explorer`),
  then merge it into `master` locally (fast-forward when possible) once tests pass.
- One commit per coherent change. Message: one sentence in domain terms saying what
  changed and why.
- Don't push unless asked.
- `.githooks/pre-push` runs the tests, plus `pint --test` on the PHP files changed in the
  pushed commits. Before committing PHP changes, run `php vendor/bin/pint <files>` on the
  files you touched. Never use `--no-verify` unless the user asks.

## Backlog

- `BACKLOG.md` (gitignored) holds ideas the user captures mid-task.
- When the user says "later: …" (or "backlog: …"), append a one-line item under `## Open` in `BACKLOG.md` with today's date, acknowledge briefly, and carry on with the current task. Don't start it.
- After a commit, or when asked "what's on the backlog?", triage the open items: independent of current work → offer a parallel session in its own worktree; touches the same files or depends on unmerged work → next, after merge; tiny → do here.
- When an item is finished, move it to `## Done`.
