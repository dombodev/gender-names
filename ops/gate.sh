#!/bin/sh
# Local gate: style, static analysis, unit and database tests on the current tree.
# Builds its own images because the app container holds an older copy of the code.
# Everything runs on a network without internet access, next to a throwaway MySQL,
# so it can't reach the dev database or use up the genderize.io quota; the
# integration tests are left out for that reason.
set -eu
cd "$(dirname "$0")/.."

NAME="gender_names_gate_$$"
LOGS=$(mktemp -d)

cleanup() {
  docker rm --force --volumes "$NAME" >/dev/null 2>&1 || true
  docker network rm "$NAME" >/dev/null 2>&1 || true
  rm -r "$LOGS"
}
trap cleanup EXIT
trap 'exit 1' INT TERM

app() {
  docker run --rm --network "$NAME" -e APP_ENV=testing -e DB_CONNECTION_DRIVER=mysql -e DB_HOST="$NAME" \
    -e DB_PORT=3306 -e DB_DATABASE=names_test -e DB_USER=test -e DB_PASSWORD=test gender_names_gate "$@"
}

database_tests() {
  tries=0
  # Over TCP: the server that runs only during the import doesn't listen there
  until docker exec "$NAME" mysqladmin ping --host=127.0.0.1 --silent >/dev/null 2>&1; do
    tries=$((tries + 1))
    if [ "$tries" -ge 90 ]; then
      echo "MySQL did not start:"
      docker logs --tail 20 "$NAME"
      return 1
    fi
    sleep 1
  done
  app vendor/bin/phpunit --do-not-record-test-run-history --fail-on-skipped tests/Database
}

echo "==> build"
docker build --quiet --tag gender_names_gate_mysql _mysql
docker build --quiet --tag gender_names_gate .

docker network create --internal "$NAME" >/dev/null
docker run --detach --name "$NAME" --network "$NAME" --tmpfs /var/lib/mysql -e MYSQL_RANDOM_ROOT_PASSWORD=yes \
  -e MYSQL_DATABASE=names_test -e MYSQL_USER=test -e MYSQL_PASSWORD=test gender_names_gate_mysql >/dev/null

# The checks don't depend on each other, so they run side by side and report in order
app vendor/bin/phpcs >"$LOGS/style" 2>&1 & style=$!
app vendor/bin/phpstan analyse --no-progress --memory-limit=1G >"$LOGS/static" 2>&1 & static=$!
app vendor/bin/phpunit --do-not-record-test-run-history tests/Unit >"$LOGS/unit" 2>&1 & unit=$!
database_tests >"$LOGS/database" 2>&1 & database=$!

failed=""
report() {
  echo "==> $1"
  wait "$2" || failed="$failed $1;"
  cat "$LOGS/$3"
}
report "code style" "$style" style
report "static analysis" "$static" static
report "unit tests" "$unit" unit
report "database tests" "$database" database

if [ -n "$failed" ]; then
  echo "Gate FAILED:$failed"
  exit 1
fi
echo "Gate passed: code style, static analysis, unit tests, database tests. Skipped: integration tests (live API). Database used: throwaway MySQL."
