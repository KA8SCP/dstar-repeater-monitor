<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__.'/presentation.php';

echo json_encode(
    monitor_payload($REFLECTORS),
    JSON_PRETTY_PRINT |
    JSON_UNESCAPED_SLASHES |
    JSON_INVALID_UTF8_SUBSTITUTE |
    JSON_THROW_ON_ERROR
);
