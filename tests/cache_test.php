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
    '/cache-test-' . bin2hex(random_bytes(8));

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

    require_once $dir . '/functions.php';

    $key = 'COLLECTOR_TEST';
    $path = $dir . '/cache/' . $key . '.json';

    check(
        load_cache($key) === null,
        'Missing cache handled safely'
    );

    $repeater = [
        'name' => $key,
        'type' => 'DPLUS_GATEWAY',
        'host' => '127.0.0.1',
        'urls' => ['http://127.0.0.1:1/'],
        'timezone' => 'America/New_York',
    ];

    $status = blank_status($repeater);
    $status['online'] = true;

    save_cache($key, $status);

    check(
        is_file($path),
        'Cache published successfully'
    );

    check(
        load_cache($key) === $status,
        'Cache round-trip preserves data'
    );

    clearstatcache(true, $path);

    check(
        (fileperms($path) & 0777) === 0640,
        'Cache permissions are 0640'
    );

    $cached = get_reflector($repeater);

    check(
        $cached['online'] === true,
        'Normal collection uses cached observation'
    );

    check(
        ($cached['cached'] ?? false) === true,
        'Cached observation identified correctly'
    );

    $forced = get_reflector($repeater, true);

    check(
        $forced['online'] === false,
        'Forced collection bypasses online cache'
    );

    check(
        $forced['http_code'] === 0,
        'Unreachable test endpoint handled safely'
    );

    check(
        !empty($forced['error']),
        'Failed collection records an error'
    );

    check(
        load_cache($key)['online'] === false,
        'Forced collection replaces previous cache'
    );

    save_cache($key, $status);

    $normal = all_reflectors(
        [$key => $repeater]
    );

    check(
        array_is_list($normal) &&
        count($normal) === 1,
        'Aggregate collection returns numeric list'
    );

    check(
        $normal[0]['online'] === true,
        'Aggregate collection uses cache normally'
    );

    $forced = all_reflectors(
        [$key => $repeater],
        true
    );

    check(
        $forced[0]['online'] === false,
        'Aggregate collection propagates force option'
    );

    check(
        $forced[0]['name'] === $key,
        'Repeater identity preserved'
    );

    save_cache($key, $status);

    $originalHash = hash_file('sha256', $path);

    $invalid = $status;
    $invalid['response_ms'] = INF;

    save_cache($key, $invalid);

    check(
        hash_file('sha256', $path) === $originalHash,
        'JSON encoding failure preserves cache'
    );

    check(
        load_cache($key) === $status,
        'Previous cache remains readable'
    );

    $replacement = $status;
    $replacement['description'] = "\xFF";

    save_cache($key, $replacement);

    $result = load_cache($key);

    check(
        is_array($result),
        'Invalid UTF-8 safely substituted'
    );

    check(
        $result['online'] === true,
        'Other observation fields preserved'
    );

    check(
        glob($dir . '/cache/.cache-*') === [],
        'No temporary cache files remain'
    );

    echo "\nTOTAL: $passed cache checks passed\n";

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
