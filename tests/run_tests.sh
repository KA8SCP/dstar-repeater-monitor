#!/usr/bin/env bash

set -euo pipefail
export LC_ALL=C
umask 077

if [ "$(id -u)" -eq 0 ]; then
    echo "ERROR: Run tests as an unprivileged user."
    exit 1
fi

SOURCE=$(cd "$(dirname "$0")/.." && pwd)

TESTDIR=$(mktemp -d /tmp/repeater-regression.XXXXXXXX)

trap 'rm -rf -- "$TESTDIR"' EXIT

echo "=== D-STAR REPEATER MONITOR REGRESSION SUITE ==="
date

echo
echo "=== EXECUTION ENVIRONMENT ==="

id
php --version | head -n 1
node --version

echo
echo "=== PREPARE DISPOSABLE APPLICATION COPY ==="

cp "$SOURCE"/*.php "$TESTDIR/"
cp -R "$SOURCE/tests" "$TESTDIR/"

mkdir "$TESTDIR/cache" "$TESTDIR/data"

cd "$TESTDIR"

echo "PASS: Disposable application prepared"

echo
echo "=== PHP SYNTAX VALIDATION ==="

while IFS= read -r -d '' file; do
    php -l "$file"
done < <(
    find . -type f -name '*.php' -print0
)

echo
echo "=== JAVASCRIPT SYNTAX VALIDATION ==="

for file in tests/*.cjs; do
    node --check "$file"
    echo "PASS: $file"
done

echo
echo "=== SHELL SYNTAX VALIDATION ==="

for file in tests/*.sh; do
    bash -n "$file"
    echo "PASS: $file"
done

PASSED=0

run_test() {
    echo
    echo "=== RUNNING: $* ==="

    timeout 120s "$@"

    PASSED=$((PASSED + 1))

    echo "PASS: Test file completed"
}

echo
echo "=== ORIGINAL APPLICATION REGRESSION TESTS ==="

run_test php tests/digital_repeaters_test.php

run_test php tests/dsync_test.php

run_test php tests/brandmeister_heard_test.php

run_test php tests/v103_test.php

run_test node tests/frontend_test.cjs

echo
echo "=== BACKGROUND COLLECTOR REGRESSION TESTS ==="

run_test php tests/snapshot_test.php

run_test php tests/cache_test.php

run_test php tests/presentation_test.php

run_test php tests/history_test.php

run_test bash tests/collector_test.sh

run_test node tests/frontend_collector_test.cjs

echo
echo "=== REGRESSION SUITE SUMMARY ==="

echo "Test files passed: $PASSED"
echo "Test files expected: 11"

test "$PASSED" -eq 11

echo "RESULT: ALL REGRESSION TEST FILES PASSED"

date
