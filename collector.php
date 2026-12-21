<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__.'/functions.php';
require_once __DIR__.'/history.php';
require_once __DIR__.'/snapshot.php';
require_once __DIR__.'/dsync.php';

umask(0027);

$lock = fopen(__DIR__.'/data/collector.lock', 'c');

if ($lock === false) {
    fwrite(STDERR, "Unable to open collector lock\n");
    exit(1);
}

if (!flock($lock, LOCK_EX | LOCK_NB)) {
    echo "Collection already running; skipping\n";
    fclose($lock);
    exit(0);
}

$exitCode = 0;
$started = time();
$timer = microtime(true);

try {
    $statuses = all_reflectors($REFLECTORS, true);
    $dsync = collect_dsync();

    $snapshot = [
        'schema' => SNAPSHOT_SCHEMA,
        'dsync' => $dsync,
        'started_at' => $started,
        'collected_at' => time(),
        'statuses' => $statuses
    ];

    snapshot_write($snapshot, $REFLECTORS);

    history_record($statuses);

    $online = count(array_filter(
        $statuses,
        fn($s) => $s['online'] === true
    ));

    printf(
        "%s Collection complete: %d repeaters, ".
        "%d online, %d offline, elapsed %.2fs\n",
        gmdate('c'),
        count($statuses),
        $online,
        count($statuses) - $online,
        microtime(true) - $timer
    );

} catch (Throwable $e) {
    fprintf(
        STDERR,
        "%s Collection failed: %s\n",
        gmdate('c'),
        $e->getMessage()
    );

    $exitCode = 1;

} finally {
    flock($lock, LOCK_UN);
    fclose($lock);
}

exit($exitCode);
