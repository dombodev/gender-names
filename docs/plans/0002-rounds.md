# 0002 — Rounds

The backlog as ordered rounds. One round is one branch and one PR.

## How a round runs

1. Branch from `main`, or from the previous round's branch if that PR isn't
   merged yet. Either way the PR targets `main`: PRs that targeted each other's
   branches were once merged without reaching it.
2. Write a failing test where the change can be tested, then the change.
3. Rebuild the app and try the round's "done when" in the running app.
4. `ops/gate.sh` green, `docs/STATUS.md` rewritten, PR opened.
5. Start the next round.

Stop and ask when a step needs an answer this plan doesn't give, when it would
change existing data, or when the same failure survives three attempts.

## Round 1 — Sample data

Replace the names in `people` with generated ones in the dump, and drop the
unused `people_limit_50` table from it.

Done when: a fresh, separate database imports the dump, and processing the
source table stores names from it.

## Round 2 — Failure handling

See `0001-failure-handling.md`.

## Round 3 — Versions

- `Dockerfile`: PHP 8.2 to 8.5; drop the extensions the app doesn't use; remove
  the deprecated `curl_close()`.
- Update the Composer packages, including the major versions of PHPStan and
  PHP_CodeSniffer. README says which PHP version is needed.

Done when: `composer audit` is clean, and search, processing, filter and export
work in the rebuilt app.

## Round 4 — Real database tests

- Replace `DatabaseTest` with tests of the real class: save, find, exists, page,
  count, accents and letter case.
- The gate and CI start a throwaway MySQL 8.4 for them, on a network without
  internet access. The dev database stays out of reach.
- Remove `getLastRecordId()`, `getLastRecord()` and the commented-out block in
  `phpunit.xml`.

Done when: breaking a query in `Database` makes the gate fail.

## Round 5 — No duplicate names

- `ops/backup.sh` and `ops/restore.sh`, with the restore tried on a separate
  database.
- An SQL migration that keeps the newest row of each name, then adds a unique
  index that ignores case but not accents, like `Database::NAME_MATCHES`. The
  same change goes into the dump.
- `save()` treats a duplicate-key error as "already stored".

Done when: the migration works on a copy of the database, and a second insert of
the same name is refused. The migration on the dev database is run by hand.

## Round 6 — 404 for unknown URLs

Unknown URLs get status 404 and a short page in the site's style.

Done when: `/`, `/export` and the assets answer 200 and `/nonsense` answers 404.

## Round 7 — Export follows the filter

The CSV export contains only the gender selected above the table, and the file
name says which.

Done when: the export has the same number of names as the filtered table shows.
