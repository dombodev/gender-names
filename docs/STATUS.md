# Status

> Snapshot, not a log — overwritten after every delivered step, kept under
> ~100 lines. History lives in git, merged PRs, and `docs/plans/`. Each PR
> writes it as it will read **after that PR merges**. Last updated: 2026-12-23.

## Now

- The app works: search, processing the source table, filtering, CSV export.
- Work goes in rounds: one backlog item, one branch, one PR.
- Open, on GitHub: protect `main` (Settings → Branches).
- Open, on each existing database: `ops/backup.sh`, then
  `_mysql/migrations/2026-12-23_unique_names.sql`. Until then the app works, but
  only its own check prevents duplicates.

## Done

- Round 6: unknown URLs answer 404 with a page in the site's style.
- Round 5: each name is stored once, enforced by a unique index; backup and
  restore scripts.
- Round 4: `Database` is tested against a real MySQL, in the gate and in CI.
- Round 3: PHP 8.5 and current Composer packages, no known advisories.
- Agent docs, backlog, local gate, CI, pre-push hook and deny rules.
- README links and screenshots refreshed.

## Next

- **Step:** Round 7, export follows the filter
- **Read:** `docs/plans/0002-rounds.md`
- **Model:** sonnet / medium
- **Opening line:** "Read AGENTS.md, docs/STATUS.md and
  docs/plans/0002-rounds.md, then run the rounds from the first open one."

## Rounds

| # | Round | State |
|---|---|---|
| 1 | Sample data | done |
| 2 | Failure handling: database down, empty export, debug mode | done |
| 3 | Versions: PHP 8.5, Composer packages | done |
| 4 | Real database tests | done |
| 5 | No duplicate names (migration) | done, to run on existing databases |
| 6 | 404 for unknown URLs | done |
| 7 | Export follows the gender filter | open |

## Parked

- Search within the stored names, and looking up several names at once: ideas,
  not needed for a finished app.
- Limit on searches per visitor, to protect the genderize.io quota: only matters
  once the app is hosted publicly.
