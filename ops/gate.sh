#!/bin/sh
# Local gate: style, static analysis and unit tests on the current tree.
# Builds its own image because the app container holds an older copy of the code.
# The checks run without a network, so they can't reach the dev database or use
# up the genderize.io quota; the integration tests are left out for that reason.
set -eu
cd "$(dirname "$0")/.."

IMAGE=gender_names_gate

run() {
  echo "==> $1"
  shift
  docker run --rm --network none -e APP_ENV=testing "$IMAGE" "$@"
}

echo "==> build"
docker build --quiet --tag "$IMAGE" .

run "code style"      vendor/bin/phpcs
run "static analysis" vendor/bin/phpstan analyse --no-progress --memory-limit=1G
run "unit tests"      vendor/bin/phpunit --do-not-record-test-run-history tests/Unit

echo "Gate passed: code style, static analysis, unit tests. Skipped: integration tests (live API). Database used: none."
