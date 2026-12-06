<?php
declare(strict_types=1);

const SNAPSHOT_SCHEMA = 1;
const SNAPSHOT_STALE_SECONDS = 180;

function snapshot_path(): string {
    return __DIR__.'/data/snapshot.json';
}


// Validate observation containers while preserving
// protocol-specific field types.

function snapshot_record_list($value): bool {
    if (!is_array($value) || !array_is_list($value)) {
        return false;
    }

    foreach ($value as $record) {
        if (!is_array($record) ||
            array_is_list($record)) {
            return false;
        }
    }

    return true;
}

function snapshot_activity_list($value): bool {
    if (!snapshot_record_list($value)) {
        return false;
    }

    foreach ($value as $record) {
        foreach ([
            'callsign',
            'time',
            'last_heard',
            'source_time',
            'display_time',
            'module',
            'mode',
            'target',
            'type',
            'message'
        ] as $field) {
            if (isset($record[$field]) &&
                !is_scalar($record[$field])) {
                return false;
            }
        }

        if (isset($record['timestamp']) &&
            !is_int($record['timestamp'])) {
            return false;
        }
    }

    return true;
}

function snapshot_observation_valid(array $status): bool {
    foreach (['users', 'modules', 'peers'] as $field) {
        if (!array_key_exists($field, $status) ||
            !snapshot_record_list($status[$field])) {
            return false;
        }
    }

    if (!array_key_exists('last_heard', $status) ||
        !snapshot_activity_list($status['last_heard'])) {
        return false;
    }

    foreach ([
        'dplus_last_heard',
        'g2_last_heard',
        'local_rf_activity'
    ] as $field) {
        if (array_key_exists($field, $status) &&
            !snapshot_activity_list($status[$field])) {
            return false;
        }
    }

    foreach ([
        'dplus_modules',
        'g2_modules',
        'slots',
        'talkgroups',
        'networks'
    ] as $field) {
        if (array_key_exists($field, $status) &&
            !snapshot_record_list($status[$field])) {
            return false;
        }
    }

    foreach ([
        'modules',
        'dplus_modules',
        'g2_modules'
    ] as $field) {
        foreach ($status[$field] ?? [] as $module) {
            if (array_key_exists('links', $module) &&
                (!is_array($module['links']) ||
                 !array_is_list($module['links']))) {
                return false;
            }
        }
    }

    if (array_key_exists('modes', $status)) {
        if (!is_array($status['modes']) ||
            !array_is_list($status['modes'])) {
            return false;
        }

        foreach ($status['modes'] as $mode) {
            if (!is_string($mode)) {
                return false;
            }
        }
    }

    if (array_key_exists('radio', $status)) {
        if (!is_array($status['radio']) ||
            ($status['radio'] !== [] &&
             array_is_list($status['radio']))) {
            return false;
        }

        foreach ($status['radio'] as $value) {
            if ($value !== null && !is_scalar($value)) {
                return false;
            }
        }
    }

    if (isset($status['timezone']) &&
        !is_string($status['timezone'])) {
        return false;
    }

    return true;
}

function snapshot_validate(
    array $snapshot,
    array $reflectors
): bool {
    if (($snapshot['schema'] ?? null) !== SNAPSHOT_SCHEMA) {
        return false;
    }

    $started = $snapshot['started_at'] ?? null;
    $collected = $snapshot['collected_at'] ?? null;

    if (!is_int($started) || !is_int($collected) ||
        $started <= 0 || $collected < $started ||
        $collected > time() + 5) {
        return false;
    }

    $statuses = $snapshot['statuses'] ?? null;

    if (!is_array($statuses) ||
        !array_is_list($statuses) ||
        count($statuses) !== count($reflectors)) {
        return false;
    }

    foreach (array_values($reflectors) as $i => $r) {
        $s = $statuses[$i] ?? null;

        if (!is_array($s) ||
            ($s['name'] ?? null) !== $r['name'] ||
            !isset($s['type']) ||
            !is_string($s['type']) ||
            strcasecmp($s['type'], $r['type']) !== 0 ||
            !isset($s['online']) ||
            !is_bool($s['online']) ||
            !snapshot_observation_valid($s)) {
            return false;
        }
    }

    return true;
}

function snapshot_write(
    array $snapshot,
    array $reflectors,
    ?string $path = null
): void {
    $path = $path ?? snapshot_path();

    if (!snapshot_validate($snapshot, $reflectors)) {
        throw new RuntimeException(
            'Refusing to publish invalid snapshot'
        );
    }

    $json = json_encode(
        $snapshot,
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE |
        JSON_THROW_ON_ERROR
    );

    $tmp = tempnam(dirname($path), '.snapshot-');

    if ($tmp === false) {
        throw new RuntimeException(
            'Unable to create snapshot temporary file'
        );
    }

    try {
        if (dirname($tmp) !== dirname($path)) {
            throw new RuntimeException(
                'Snapshot temporary directory mismatch'
            );
        }

        if (file_put_contents($tmp, $json) !== strlen($json)) {
            throw new RuntimeException(
                'Incomplete snapshot write'
            );
        }

        if (!chmod($tmp, 0640)) {
            throw new RuntimeException(
                'Unable to set snapshot permissions'
            );
        }

        if (!rename($tmp, $path)) {
            throw new RuntimeException(
                'Unable to publish snapshot'
            );
        }
    } finally {
        if (is_file($tmp)) {
            @unlink($tmp);
        }
    }
}

function snapshot_read(
    array $reflectors,
    ?string $path = null
): ?array {
    $path = $path ?? snapshot_path();

    if (!is_file($path)) {
        return null;
    }

    try {
        $json = @file_get_contents($path);

        if ($json === false) {
            return null;
        }

        $snapshot = json_decode(
            $json,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($snapshot) ||
            !snapshot_validate($snapshot, $reflectors)) {
            return null;
        }

        return $snapshot;
    } catch (Throwable $e) {
        return null;
    }
}

function snapshot_age(array $snapshot): int {
    return max(0, time() - $snapshot['started_at']);
}

function snapshot_is_stale(array $snapshot): bool {
    return snapshot_age($snapshot) >= SNAPSHOT_STALE_SECONDS;
}
