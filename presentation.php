<?php
declare(strict_types=1);

require_once __DIR__.'/functions.php';
require_once __DIR__.'/snapshot.php';

function monitor_payload(array $reflectors): array {
    $snapshot = snapshot_read($reflectors);

    $available = $snapshot !== null;
    $age = $available ? snapshot_age($snapshot) : null;
    $stale = !$available || ($age >= SNAPSHOT_STALE_SECONDS);

    if ($available) {
        $statuses = $snapshot['statuses'];
    } else {
        $statuses = [];

        foreach ($reflectors as $r) {
            $s = blank_status($r);
            $s['checked_at'] = null;
            $s['error'] = 'Awaiting background collection';
            $statuses[] = $s;
        }
    }

    $online = 0;
    $offline = 0;
    $unknown = 0;
    $users = 0;
    $modules = 0;

    foreach ($statuses as &$s) {
        $s['data_available'] = $available;
        $s['data_stale'] = $stale;
        $s['cache_age_seconds'] = $age;

        if ($stale) {
            $s['current_status'] = 'unknown';
            $unknown++;
        } elseif ($s['online']) {
            $s['current_status'] = 'online';
            $online++;
        } else {
            $s['current_status'] = 'offline';
            $offline++;
        }

        $users += count($s['users'] ?? []);
        $modules += count($s['modules'] ?? []);
    }

    unset($s);

    return [
        'ok' => true,
        'updated' => $available
            ? gmdate('c', $snapshot['collected_at'])
            : null,
        'served_at' => gmdate('c'),
        'collection_started_at' => $available
            ? gmdate('c', $snapshot['started_at'])
            : null,
        'data_available' => $available,
        'data_stale' => $stale,
        'snapshot_age_seconds' => $age,
        'stale_after_seconds' => SNAPSHOT_STALE_SECONDS,
        'summary' => [
            'total' => count($statuses),
            'online' => $online,
            'offline' => $offline,
            'unknown' => $unknown,
            'users' => $users,
            'modules' => $modules
        ],
        'reflectors' => $statuses,
        'last_heard' => network_last_heard($statuses)
    ];
}
