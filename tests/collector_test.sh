#!/usr/bin/env bash

set -euo pipefail
export LC_ALL=C
umask 077

SOURCE=$(cd "$(dirname "$0")/.." && pwd)

TESTDIR=$(mktemp -d /tmp/collector-test.XXXXXXXX)

trap 'rm -rf -- "$TESTDIR"' EXIT

cp "$SOURCE"/*.php "$TESTDIR/"

mkdir "$TESTDIR/cache" "$TESTDIR/data"

cd "$TESTDIR"

PASSED=0

pass() {
    PASSED=$((PASSED + 1))
    echo "PASS: $1"
}

echo "=== COLLECTOR LOCKING TEST ==="

test -f collector.php
pass "Collector source available"

exec 9>data/collector.lock

flock -n 9
pass "Initial collector lock acquired"

OUTPUT=$(timeout 5s \
    /usr/bin/php collector.php 9>&- 2>&1)

pass "Second collector exits successfully"

echo "$OUTPUT"

grep -Fq \
    "Collection already running; skipping" \
    <<< "$OUTPUT"

pass "Concurrent collection correctly rejected"

test ! -e data/snapshot.json
pass "No snapshot created by blocked collector"

test ! -e data/monitor.sqlite
pass "No history database created"

test -z "$(find cache -type f -print)"
pass "No repeater cache files created"

flock -u 9
exec 9>&-

flock -n data/collector.lock true
pass "Collector lock can be reacquired"

test -z "$(find data -type f \
    ! -name collector.lock -print)"

pass "No unexpected runtime files created"

echo
echo "TOTAL: $PASSED collector locking checks passed"
