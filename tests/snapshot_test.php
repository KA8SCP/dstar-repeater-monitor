<?php
declare(strict_types=1);

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../snapshot.php';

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

$dir = sys_get_temp_dir() .
    '/snapshot-test-' . bin2hex(random_bytes(8));

if (!mkdir($dir, 0700)) {
    throw new RuntimeException(
        'Unable to create temporary test directory'
    );
}

$path = $dir . '/snapshot.json';

try {
    $now = time();

    $statuses = array_values(array_map(
        static function (array $r): array {
            return blank_status($r);
        },
        $REFLECTORS
    ));

    $snapshot = [
        'schema' => SNAPSHOT_SCHEMA,
        'started_at' => $now,
        'collected_at' => $now,
        'statuses' => $statuses,
    ];

    check(
        count($statuses) === count($REFLECTORS),
        'All configured repeaters represented'
    );

    check(
        array_is_list($statuses),
        'Statuses use numeric list format'
    );

    check(
        snapshot_read($REFLECTORS, $path) === null,
        'Missing snapshot handled safely'
    );

    check(
        snapshot_validate($snapshot, $REFLECTORS),
        'Complete snapshot accepted'
    );

    snapshot_write($snapshot, $REFLECTORS, $path);

    check(
        is_file($path),
        'Snapshot published successfully'
    );

    check(
        snapshot_read($REFLECTORS, $path) === $snapshot,
        'Snapshot round-trip preserves data'
    );

    clearstatcache(true, $path);

    check(
        (fileperms($path) & 0777) === 0640,
        'Snapshot permissions are 0640'
    );

    check(
        !snapshot_is_stale($snapshot),
        'Fresh snapshot recognized'
    );

    $stale = $snapshot;
    $stale['started_at'] =
        time() - SNAPSHOT_STALE_SECONDS - 1;

    check(
        snapshot_is_stale($stale),
        'Expired snapshot recognized'
    );

    $originalHash = hash_file('sha256', $path);

    $invalid = $snapshot;
    array_pop($invalid['statuses']);

    $rejected = false;

    try {
        snapshot_write($invalid, $REFLECTORS, $path);
    } catch (RuntimeException $e) {
        $rejected = true;
    }

    check(
        $rejected,
        'Incomplete snapshot publication rejected'
    );

    check(
        hash_file('sha256', $path) === $originalHash,
        'Failed publication preserves previous snapshot'
    );

    $invalid = $snapshot;
    $invalid['statuses'][0]['name'] = 'INVALID';

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Incorrect repeater identity rejected'
    );

    $invalid = $snapshot;
    $invalid['schema'] = 999;

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Unsupported schema rejected'
    );

    $invalid = $snapshot;
    $invalid['collected_at'] = time() + 3600;

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Future collection timestamp rejected'
    );

    $invalid = $snapshot;
    $invalid['statuses'][0]['online'] = 0;

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Non-boolean availability rejected'
    );

    $invalid = $snapshot;
    $invalid['statuses'] =
        array_reverse($invalid['statuses']);

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Incorrect repeater ordering rejected'
    );


    echo "\n=== STRUCTURAL VALIDATION ===\n";

    $invalidFields = [
        'type' => ['DPLUS_GATEWAY'],
        'users' => 'invalid',
        'modules' => 123,
        'peers' => false,
        'last_heard' => 'invalid',
        'dplus_last_heard' => [null],
        'g2_last_heard' => [123],
        'local_rf_activity' => ['invalid'],
        'dplus_modules' => 'invalid',
        'g2_modules' => [false],
        'slots' => [null],
        'talkgroups' => 'invalid',
        'networks' => [123],
        'modes' => [123],
        'radio' => 'invalid',
        'timezone' => ['UTC'],
    ];

    foreach ($invalidFields as $field => $value) {
        $invalid = $snapshot;
        $invalid['statuses'][0][$field] = $value;

        check(
            !snapshot_validate($invalid, $REFLECTORS),
            "Malformed $field rejected"
        );
    }

    foreach ([
        'users',
        'modules',
        'peers',
        'last_heard'
    ] as $field) {
        $invalid = $snapshot;
        unset($invalid['statuses'][0][$field]);

        check(
            !snapshot_validate($invalid, $REFLECTORS),
            "Missing required $field rejected"
        );
    }

    $invalid = $snapshot;
    $invalid['statuses'][0]['last_heard'] = [
        ['callsign' => ['INVALID']]
    ];

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Malformed nested callsign rejected'
    );

    $invalid = $snapshot;
    $invalid['statuses'][0]['last_heard'] = [
        ['time' => ['INVALID']]
    ];

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Malformed nested activity time rejected'
    );

    $invalid = $snapshot;
    $invalid['statuses'][0]['last_heard'] = [
        ['timestamp' => '12345']
    ];

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Non-integer activity timestamp rejected'
    );

    $invalid = $snapshot;
    $invalid['statuses'][0]['modules'] = [
        ['module' => 'C', 'links' => 'INVALID']
    ];

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Malformed nested module links rejected'
    );

    $invalid = $snapshot;
    $invalid['statuses'][0]['radio'] = [
        'Hardware' => ['INVALID']
    ];

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Malformed radio value rejected'
    );

    $invalid = $snapshot;
    $invalid['statuses'][0]['users'] = [
        'callsign' => 'TEST1'
    ];

    check(
        !snapshot_validate($invalid, $REFLECTORS),
        'Associative users container rejected'
    );

    $valid = $snapshot;
    $valid['statuses'][0]['last_heard'] = [
        [
            'callsign' => 'TEST1',
            'time' => '',
            'timestamp' => null
        ]
    ];

    check(
        snapshot_validate($valid, $REFLECTORS),
        'Unknown activity timestamp accepted'
    );

    $valid = $snapshot;
    $valid['statuses'][0]['timezone'] = null;

    check(
        snapshot_validate($valid, $REFLECTORS),
        'Null timezone accepted'
    );

    $valid = $snapshot;
    $valid['statuses'][0]['modes'] = [
        'D-STAR', 'DMR', 'YSF'
    ];

    check(
        snapshot_validate($valid, $REFLECTORS),
        'String mode list accepted'
    );

    $valid = $snapshot;
    $valid['statuses'][0]['radio'] = [
        'Hardware' => 'Test radio',
        'Color code' => 1,
        'RX' => '438.000',
        'Optional' => null
    ];

    check(
        snapshot_validate($valid, $REFLECTORS),
        'Mixed scalar radio values accepted'
    );

    $valid = $snapshot;
    $valid['statuses'][0]['last_heard'] = [
        [
            'callsign' => 'TEST1',
            'duration' => 12,
            'rssi' => -85.5,
            'ber' => null
        ],
        [
            'callsign' => 'TEST2',
            'duration' => '12s',
            'rssi' => '-85 dBm',
            'ber' => '0.1%'
        ]
    ];

    check(
        snapshot_validate($valid, $REFLECTORS),
        'Protocol-specific activity values accepted'
    );

    $invalid = $snapshot;
    $invalid['statuses'][0]['modules'] = 'INVALID';

    $rejected = false;

    try {
        snapshot_write($invalid, $REFLECTORS, $path);
    } catch (RuntimeException $e) {
        $rejected = true;
    }

    check(
        $rejected,
        'Malformed snapshot publication rejected'
    );

    check(
        hash_file('sha256', $path) === $originalHash,
        'Malformed publication preserves valid snapshot'
    );

    file_put_contents(
        $path,
        json_encode($invalid, JSON_THROW_ON_ERROR)
    );

    check(
        snapshot_read($REFLECTORS, $path) === null,
        'Structurally malformed JSON snapshot rejected'
    );

    snapshot_write($snapshot, $REFLECTORS, $path);

    check(
        snapshot_read($REFLECTORS, $path) === $snapshot,
        'Valid snapshot restored after malformed input'
    );

    $replacement = $snapshot;
    $replacement['statuses'][0]['online'] = true;

    snapshot_write(
        $replacement,
        $REFLECTORS,
        $path
    );

    check(
        snapshot_read($REFLECTORS, $path)
            === $replacement,
        'Atomic replacement publishes new observation'
    );

    file_put_contents($path, '{invalid json');

    check(
        snapshot_read($REFLECTORS, $path) === null,
        'Malformed JSON handled safely'
    );

    check(
        glob($dir . '/.snapshot-*') === [],
        'No temporary publication files remain'
    );

    echo "\nTOTAL: $passed snapshot checks passed\n";

} finally {
    foreach (glob($dir . '/*') ?: [] as $file) {
        unlink($file);
    }

    foreach (glob($dir . '/.snapshot-*') ?: [] as $file) {
        unlink($file);
    }

    rmdir($dir);
}
