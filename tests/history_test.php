<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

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
    '/history-test-' . bin2hex(random_bytes(8));

if (!mkdir($dir, 0700)) {
    throw new RuntimeException(
        'Unable to create temporary test directory'
    );
}

$db = null;

try {
    foreach (glob($source . '/*.php') as $file) {
        if (!copy($file, $dir . '/' . basename($file))) {
            throw new RuntimeException('Copy failed');
        }
    }

    mkdir($dir . '/data', 0700);

    /*
     * Run the actual history implementation in a
     * test namespace with deterministic time and
     * retention-cleanup controls.
     */
    $path = $dir . '/history.php';
    $code = file_get_contents($path);

    $marker = 'declare(strict_types=1);';

    if (substr_count($code, $marker) !== 1) {
        throw new RuntimeException(
            'Unexpected history source structure'
        );
    }

    $code = str_replace(
        $marker,
        $marker . "\n" .
        'namespace HistoryRegression;' . "\n" .
        'use \PDO;' . "\n" .
        'use \Throwable;' . "\n" .
        'use \RuntimeException;' . "\n" .
        'function time(): int {' .
        ' return $GLOBALS["history_test_now"]; }' . "\n" .
        'function random_int(int $min, int $max): int {' .
        ' return $GLOBALS["history_test_cleanup"] ? 1 : $max; }',
        $code
    );

    if (file_put_contents($path, $code) === false) {
        throw new RuntimeException(
            'Unable to prepare test implementation'
        );
    }

    $GLOBALS['history_test_now'] = 0;
    $GLOBALS['history_test_cleanup'] = false;

    require $path;

    $db = \HistoryRegression\history_db();

    check($db instanceof PDO, 'SQLite database initialized');

    check(
        strtolower((string)$db->query(
            'PRAGMA journal_mode'
        )->fetchColumn()) === 'wal',
        'SQLite WAL mode enabled'
    );

    $base = intdiv(\time(), 60) * 60 - 600;

    $statuses = [
        [
            'name' => 'TEST-A',
            'type' => 'DPLUS_GATEWAY',
            'online' => true,
            'response_ms' => 125,
            'users' => [['callsign' => 'TEST']],
            'modules' => [],
            'peers' => [],
        ],
        [
            'name' => 'TEST-B',
            'type' => 'DPLUS_GATEWAY',
            'online' => true,
            'response_ms' => 250,
            'users' => [],
            'modules' => [],
            'peers' => [],
        ],
    ];

    $record = static function (
        int $offset,
        array $rows
    ) use ($base): void {
        $GLOBALS['history_test_now'] = $base + $offset;
        \HistoryRegression\history_record($rows);
    };

    $count = static function (
        string $table
    ) use ($db): int {
        return (int)$db->query(
            'SELECT COUNT(*) FROM ' . $table
        )->fetchColumn();
    };

    $record(44, $statuses);

    check($count('observations') === 2,
        'First complete sample recorded');

    check($count('events') === 0,
        'First sample does not generate events');

    $record(44, $statuses);

    check($count('observations') === 2,
        'Duplicate timestamp rejected');

    $record(59, $statuses);

    check($count('observations') === 2,
        'Additional sample in same minute rejected');

    $record(103, $statuses);

    check($count('observations') === 4,
        'Consecutive minute with 59-second gap accepted');

    $record(161, $statuses);

    check($count('observations') === 6,
        'Consecutive minute with 58-second gap accepted');

    $record(180, $statuses);

    check($count('observations') === 8,
        'New sampling window accepted');

    $record(179, $statuses);

    check($count('observations') === 8,
        'Backward timestamp rejected');

    $record(360, $statuses);

    check($count('observations') === 10,
        'Recording resumes after missed collection');

    check(
        (int)$db->query(
            'SELECT MAX(ts) FROM observations'
        )->fetchColumn() === $base + 360,
        'Actual observation timestamp preserved'
    );

    check($count('events') === 0,
        'Unchanged availability generates no events');

    $offline = $statuses;
    $offline[0]['online'] = false;

    $record(420, $offline);

    check($count('observations') === 12,
        'Offline observation recorded');

    check($count('events') === 1,
        'One outage event generated');

    check(
        $db->query(
            'SELECT event_type FROM events ORDER BY id DESC LIMIT 1'
        )->fetchColumn() === 'outage',
        'Outage event type correct'
    );

    $record(480, $offline);

    check($count('events') === 1,
        'Repeated offline status generates no duplicate event');

    $record(540, $statuses);

    check($count('events') === 2,
        'One recovery event generated');

    check(
        $db->query(
            'SELECT event_type FROM events ORDER BY id DESC LIMIT 1'
        )->fetchColumn() === 'recovery',
        'Recovery event type correct'
    );

    $record(599, $statuses);

    check($count('observations') === 16,
        'Same-window sample rejected near minute boundary');

    $record(600, $statuses);

    check($count('observations') === 18,
        'Minute boundary sample accepted');

    /*
     * Hold the actual history lock and confirm
     * another recording attempt cannot write.
     */
    $lock = fopen($dir . '/data/history-write.lock', 'c');

    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
        throw new RuntimeException(
            'Unable to acquire test history lock'
        );
    }

    try {
        $record(660, $statuses);

        check($count('observations') === 18,
            'Concurrent history writer skipped');
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    $record(660, $statuses);

    check($count('observations') === 20,
        'Recording resumes after lock release');

    /*
     * Force failure on the second observation.
     * Both observations and events must roll back.
     */
    $db->exec("
        CREATE TRIGGER history_test_failure
        BEFORE INSERT ON observations
        WHEN NEW.reflector = 'TEST-B'
        BEGIN
            SELECT RAISE(ABORT, 'Intentional test failure');
        END
    ");

    $record(720, $offline);

    check($count('observations') === 20,
        'Failed transaction leaves no partial observations');

    check($count('events') === 2,
        'Failed transaction leaves no partial events');

    check(!$db->inTransaction(),
        'Failed transaction rolled back');

    $db->exec('DROP TRIGGER history_test_failure');

    $record(720, $offline);

    check($count('observations') === 22,
        'Recording resumes after transaction failure');

    check($count('events') === 3,
        'Recovered transaction records outage event');

    /*
     * Seed expired records and force the normal
     * retention cleanup branch.
     */
    $expired = $base -
        (HISTORY_RETENTION_DAYS * 86400) - 86400;

    $db->prepare("
        INSERT INTO observations
        (ts,reflector,type,online)
        VALUES (?,'EXPIRED','TEST',1)
    ")->execute([$expired]);

    $db->prepare("
        INSERT INTO events
        (ts,reflector,event_type,message)
        VALUES (?,'EXPIRED','outage','Expired test event')
    ")->execute([$expired]);

    $GLOBALS['history_test_cleanup'] = true;

    $record(780, $statuses);

    $GLOBALS['history_test_cleanup'] = false;

    check(
        (int)$db->query("
            SELECT COUNT(*) FROM observations
            WHERE reflector='EXPIRED'
        ")->fetchColumn() === 0,
        'Expired observations removed'
    );

    check(
        (int)$db->query("
            SELECT COUNT(*) FROM events
            WHERE reflector='EXPIRED'
        ")->fetchColumn() === 0,
        'Expired events removed'
    );

    check($count('observations') === 24,
        'Retention preserves recent observations');

    check($count('events') === 4,
        'Retention preserves recent events');

    $incomplete = (int)$db->query("
        SELECT COUNT(*) FROM (
            SELECT ts
            FROM observations
            GROUP BY ts
            HAVING COUNT(*) <> 2
                OR COUNT(DISTINCT reflector) <> 2
        )
    ")->fetchColumn();

    check($incomplete === 0,
        'Every recorded sample is complete');

    check(
        $db->query('PRAGMA quick_check')
            ->fetchColumn() === 'ok',
        'SQLite database integrity verified'
    );

    echo "\nHistory regression checks passed: $passed\n";

} finally {
    $db = null;

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $dir,
            FilesystemIterator::SKIP_DOTS
        ),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($files as $file) {
        if ($file->isDir()) {
            rmdir($file->getPathname());
        } else {
            unlink($file->getPathname());
        }
    }

    rmdir($dir);
}
