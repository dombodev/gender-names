# 0001 — Failure handling

Round 2 of `0002-rounds.md`: three small bugs in how the app behaves
when something goes wrong. One PR, no schema change.

## 1. Database down

`Database::setConnection()` logs the error and calls `die()`, so the browser
gets no error status and no message.

- Throw a `\RuntimeException` with code 503 and a neutral message; keep the log
  line. The endpoints already turn such exceptions into a JSON answer, but they
  create `Database` outside their `try` blocks, so that has to change.
- `Api/export.php` answers with the status and plain text.

Done when: with MySQL stopped, search and the list show the message, and
`/export` returns 503.

## 2. Export with no stored names

`ExportCSV` takes the header row from the first record, so with no records
`fputcsv()` gets `null` and throws a `TypeError`.

- Use a fixed list of column names.

Done when: an empty table gives a CSV with only the header row.

## 3. Debug mode

`bootstrap.php` compares `APP_ENV` with `DEV`; `.env.example` sets
`development`.

- Compare with `development`, and treat a missing value as production.
- PHP warnings printed into the output would break the JSON endpoints, so they
  must only log errors, never display them.

Done when: the page shows errors only in development, and the endpoints always
return valid JSON.

## Checks

Unit tests for 1 and 2, `ops/gate.sh`, and each "done when" tried in the running
app.
