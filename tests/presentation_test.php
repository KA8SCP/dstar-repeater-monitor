<?php
declare(strict_types=1);

$passed = 0;

function check(bool $condition, string $message): void
{
    global $passed;

    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }

    $passed++;
    echo "PASS: $message\n";
}

$source = dirname(__DIR__);

$dir = sys_get_temp_dir() .
    '/presentation-test-' . bin2hex(random_bytes(8));

if (!mkdir($dir, 0700)) {
    throw new RuntimeException(
        'Unable to create temporary directory'
    );
}

try {
    foreach (glob($source . '/*.php') as $file) {
        if (!copy($file, $dir . '/' . basename($file))) {
            throw new RuntimeException('Copy failed');
        }
    }

    mkdir($dir . '/cache', 0700);
    mkdir($dir . '/data', 0700);

    require_once $dir . '/presentation.php';

    $total = count($REFLECTORS);

    check(
        $total >= 2,
        'Configured repeater inventory available'
    );

    $statuses = array_values(array_map(
        static function (array $r): array {
            return blank_status($r);
        },
        $REFLECTORS
    ));

    $statuses[0]['online'] = true;

    $now = time();

    $snapshot = [
        'schema' => SNAPSHOT_SCHEMA,
        'started_at' => $now,
        'collected_at' => $now,
        'statuses' => $statuses,
    ];

    echo "\n=== FRESH SNAPSHOT ===\n";

    snapshot_write($snapshot, $REFLECTORS);

    $payload = monitor_payload($REFLECTORS);

    check(
        $payload['ok'] === true,
        'Presentation response successful'
    );

    check(
        $payload['data_available'] === true,
        'Snapshot available'
    );

    check(
        $payload['data_stale'] === false,
        'Fresh snapshot recognized'
    );

    check(
        $payload['summary']['total'] === $total,
        'Complete repeater inventory preserved'
    );

    check(
        $payload['summary']['online'] === 1,
        'Fresh online count correct'
    );

    check(
        $payload['summary']['offline'] === $total - 1,
        'Fresh offline count correct'
    );

    check(
        $payload['summary']['unknown'] === 0,
        'No unknown repeaters in fresh snapshot'
    );

    check(
        $payload['reflectors'][0]['current_status']
            === 'online',
        'Online state presented correctly'
    );

    check(
        $payload['reflectors'][1]['current_status']
            === 'offline',
        'Offline state presented correctly'
    );

    check(
        $payload['updated'] === gmdate('c', $now),
        'Actual collection timestamp preserved'
    );

    echo "\n=== EXPIRED SNAPSHOT ===\n";

    $stale = $snapshot;

    $stale['started_at'] =
        time() - SNAPSHOT_STALE_SECONDS - 1;

    snapshot_write($stale, $REFLECTORS);

    $payload = monitor_payload($REFLECTORS);

    check(
        $payload['data_available'] === true,
        'Expired snapshot remains available'
    );

    check(
        $payload['data_stale'] === true,
        'Expired snapshot recognized'
    );

    check(
        $payload['summary']['unknown'] === $total,
        'All expired observations become unknown'
    );

    check(
        $payload['summary']['online'] === 0 &&
        $payload['summary']['offline'] === 0,
        'No false current availability counts'
    );

    check(
        $payload['reflectors'][0]['online'] === true &&
        $payload['reflectors'][1]['online'] === false,
        'Last observed availability retained'
    );

    check(
        count(array_filter(
            $payload['reflectors'],
            static fn(array $r): bool =>
                $r['current_status'] === 'unknown'
        )) === $total,
        'Every expired card marked unknown'
    );

    check(
        $payload['updated'] === gmdate('c', $now),
        'Expired collection timestamp retained'
    );

    echo "\n=== MISSING SNAPSHOT ===\n";

    unlink(snapshot_path());

    $payload = monitor_payload($REFLECTORS);

    check(
        $payload['data_available'] === false,
        'Missing snapshot recognized'
    );

    check(
        $payload['data_stale'] === true,
        'Missing snapshot marked stale'
    );

    check(
        $payload['summary']['unknown'] === $total,
        'Missing snapshot produces unknown states'
    );

    check(
        $payload['summary']['online'] === 0 &&
        $payload['summary']['offline'] === 0,
        'Missing snapshot produces no false outages'
    );

    check(
        $payload['updated'] === null &&
        $payload['snapshot_age_seconds'] === null,
        'No fabricated collection timestamp or age'
    );

    check(
        $payload['last_heard'] === [],
        'No fabricated last-heard activity'
    );

    echo "\n=== MALFORMED SNAPSHOT ===\n";

    file_put_contents(
        snapshot_path(),
        '{invalid json'
    );

    $payload = monitor_payload($REFLECTORS);

    check(
        $payload['data_available'] === false,
        'Malformed snapshot handled safely'
    );

    check(
        $payload['summary']['unknown'] === $total,
        'Malformed snapshot produces unknown states'
    );

    echo "\n=== COLLECTION RECOVERY ===\n";

    snapshot_write($snapshot, $REFLECTORS);

    $payload = monitor_payload($REFLECTORS);

    check(
        $payload['data_available'] === true &&
        $payload['data_stale'] === false,
        'Valid collection restores fresh presentation'
    );

    check(
        $payload['summary']['online'] === 1 &&
        $payload['summary']['offline'] === $total - 1 &&
        $payload['summary']['unknown'] === 0,
        'Current availability counters restored'
    );

    echo "\nTOTAL: $passed presentation checks passed\n";

} finally {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $dir,
            FilesystemIterator::SKIP_DOTS
        ),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($files as $file) {
        if ($file->isDir() && !$file->isLink()) {
            rmdir($file->getPathname());
        } else {
            unlink($file->getPathname());
        }
    }

    rmdir($dir);
}
