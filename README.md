# Fun Alter-Ego-Gram

A constrained anagram generator. Give it a name and it rewrites every letter into
amusing alter egos that still read like names:

- David McNair → *Vicar Dan Dim*, *Dr Adam Vinci*, *Ivan Dim-Card*
- Neil McGovern → *Vince Mongrel*
- Catherine Garnier → *Harriet Car-Engine*

It works by matching the name's letter **Signature** against curated word lists for
each kind of name part (**Token**: title, forename, surname, prefix, suffix…), then
filling name-shaped **Patterns** such as `{title}{forename}{surname:2}` to produce
**AlterEgos**. The domain terms are defined in [GLOSSARY.md](GLOSSARY.md). Use them in
code, UI copy and commits.

## Stack

Laravel 12 on PHP 8.4, SQLite, Blade views styled with plain CSS, Alpine.js bundled by
Vite, and PHPUnit 11. It runs locally under [Laravel Herd](https://herd.laravel.com).

## Setup

```powershell
composer setup
```

`composer setup` installs the PHP and npm dependencies, creates `.env` and an app key
if they're missing, and creates and seeds `database/database.sqlite` if it doesn't exist
yet. It also runs any pending migrations, switches on the pre-push hook and the
`git blame` ignore list, and builds the front end. It's safe to re-run: it never wipes
existing data.

For a clean database, run `php artisan app:rebuild-env`. It clears caches, runs
`migrate:fresh` and seeds tokens, words and patterns from `resources/`. **It wipes the
local database.**

With Herd, the site is served at `http://fun-alter-ego-gram.test`. Without Herd, run
`composer dev`. It starts the server, a queue worker, log tailing and Vite together.

The Target show page loads its JS (Alpine) and CSS through Vite. After changing
anything in `resources/js` or `resources/css`, either run `npm run build` again, or
keep `npm run dev` running for hot reload. `public/build` is git-ignored.

## Background search

Target search runs **inline** by default (`SEARCH_QUEUE` empty). To run it on a queue
instead, set `SEARCH_QUEUE=search` in `.env` and start a worker:

```powershell
php artisan queue:work --queue=search
```

The Target pages warn when no worker heartbeat has been seen within
`QUEUE_HEARTBEAT_FRESH_SECONDS`.

## Where the data lives

| Path | What |
| --- | --- |
| `resources/token_words/<token>/{fun,ok,boring}.txt` | Word catalog source of truth. Seeded into the DB. |
| `resources/patterns/patterns.json` | Pattern catalog, seeded into the DB. |
| `database/database.sqlite` | Local DB (git-ignored). |

Words added in the UI live only in the database until you **commit** them from the
Words page (`/words`). Committing writes them back into `resources/token_words` and
first takes a zip backup of that folder.

## Useful commands

| Command | Purpose |
| --- | --- |
| `php artisan app:rebuild-env` | Fresh DB + seed (`--no-seed`) |
| `php artisan patterns:generate --dry-run` | Regenerate the Pattern catalog |
| `php artisan patterns:list --like=surname` | Browse stored Patterns |
| `php artisan words:import <dir>` | Import plain-text token word lists |
| `php artisan token_words:build --save` | Rebuild `resources/token_words` from sources |
| `php artisan targets:recompute-signatures --dry-run` | Recheck Target Signatures |
| `php artisan alter-egos:backfill-ordering-keys` | Group AlterEgos made before Reorderings existed (safe to re-run) |

## Tests and style

```powershell
composer test
```

```powershell
vendor/bin/pint
```

Tests use in-memory SQLite (see `phpunit.xml`), but `php artisan test` still expects a
`.env` file to exist.

The pre-push hook in `.githooks/pre-push` (enabled by the `core.hooksPath` setup step)
blocks a push if the tests fail or if any PHP file changed in the pushed commits isn't
Pint-formatted. Most older files predate Pint, so format whichever files you touch.
`git push --no-verify` skips the hook.

## Project docs

- [GLOSSARY.md](GLOSSARY.md): domain glossary
- [CLAUDE.md](CLAUDE.md): orientation for AI coding assistants (useful for humans too)
- [docs/brief.txt](docs/brief.txt): the original idea
- `docs/archive/`: early specs and plans, kept for history. They no longer match the code.
