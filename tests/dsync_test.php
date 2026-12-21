<?php
declare(strict_types=1);
require_once __DIR__.'/../functions.php';
require_once __DIR__.'/../dsync.php';

$now = strtotime('2026-12-21 21:25:16 UTC');
$html = '<html><body>Generated Mon, 21 Dec 26 21:25:16 +0000 • Total Gateways: 3
<span class="gw-pill status-ok" data-callsign="W4CRL"></span>
<span class="gw-pill status-warn" data-callsign="B"></span>
<span class="gw-pill status-dead" data-callsign="C"></span></body></html>';
$report = parse_dsync($html, $now);
foreach ([
    'generated' => ($report['generated'] ?? null) === $now,
    'current' => dsync_status($report,'w4crl',$now)['status'] === 'Up to date',
    'behind' => dsync_status($report,'B',$now)['status'] === 'Updates needed',
    'dead' => dsync_status($report,'C',$now)['status'] === 'Dead GW (>90d)',
    'absent' => dsync_status($report,'D',$now)['status'] === 'Not listed',
    'unavailable' => dsync_status(null,'D',$now)['status'] === null,
    'fresh' => !dsync_status($report,'B',$now+899)['stale'],
    'expired' => dsync_status($report,'B',$now+900)['stale'],
    'failed' => dsync_status(['failed'=>true]+($report ?? []),'B',$now)['stale'],
    'truncated' => parse_dsync(substr($html,0,-7),$now) === null,
    'partial' => parse_dsync(str_replace('Gateways: 3','Gateways: 8',$html),$now) === null,
    'future' => parse_dsync($html,$now-120) === null
] as $name=>$ok) {
    if (!$ok) throw new RuntimeException("DSync failed: $name");
}
echo "PASS: DSync parsing and freshness\n";
