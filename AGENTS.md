# Gender Names

A small web app in framework-free PHP: look up the gender of a first name
through genderize.io, store the clear results in MySQL, browse them and export
them as CSV. A public portfolio project.

> Source of truth for AI coding agents on this repo. `CLAUDE.md` only imports
> this file. The shared working rules are not copied here because the repo is
> public; local sessions load them from the machine.

## Documentation map

| File | What it holds |
|---|---|
| `docs/STATUS.md` | Where things stand and which round is next — read first |
| `docs/plans/` | What's being built, slice by slice |
| `README.md` | What the app does, installation, check commands |

## Stack

PHP 8.5 on Apache, MySQL 8.4, jQuery and Bootstrap from a CDN, Docker Compose.
Composer is used only for autoloading, `phpdotenv` and the quality tools.
No framework, by design: don't add one.

| Path | Role |
|---|---|
| `index.php`, `404.php`, `resources/` | The pages and their HTML parts |
| `Api/` | AJAX endpoints (`api.php` search, `database.php` list and process) and the CSV export |
| `Classes/` | The logic: `Api` (genderize.io), `Database` (PDO), `NameProcessor`, `Validator`, `ExportCSV`; `HttpException` for failures the visitor may read, `JsonError` answers them |
| `public/` | JavaScript, styles, images |
| `_mysql/` | The dump imported on the first run; `migrations/` holds changes for existing databases, run by hand and included in the dump |

## Requirements

| Needs | Pin | Check | If missing |
|---|---|---|---|
| Docker with Compose v2 | — | `docker compose version` | Install Docker Engine or Docker Desktop |
| `.env` | — | `test -f .env` | `cp .env.example .env` |
| Git hooks active | — | `git config core.hooksPath` prints `.githooks` | `git config core.hooksPath .githooks` |

PHP, its extensions and Composer come from the `Dockerfile`.

## Commands

```bash
docker compose up -d --build   # start the stack on http://localhost:8008
ops/gate.sh                    # local gate, all green before any handover; CI runs the same script
ops/backup.sh                  # save the database to backups/ (not in git)
ops/restore.sh                 # newest backup into a separate database, to check it
```

## Gotchas

- **The app container holds a copy of the code, not a mount.** Rebuild to see a
  change in the browser. `docker compose exec … composer test` checks the
  copied code, which may be old; `ops/gate.sh` always builds the current tree.
- **The integration tests call the live genderize.io API** and use up its small
  daily quota. The gate leaves them out; run them on purpose.
- **The database tests need a database whose name ends in `_test`** and skip
  themselves without one, so they can't empty the dev database. The gate starts
  a throwaway MySQL from `_mysql/` for them.
- **The document root is the repo root.** A new internal folder or file type
  must be refused in `.htaccess`; check it with `curl` after adding one.
- **The name column is latin1**, so `Validator` accepts only the letters that
  latin1 can store.
