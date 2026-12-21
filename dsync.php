<?php
declare(strict_types=1);

const DSYNC_REFRESH = 300;
const DSYNC_MAX_AGE = 900;

function parse_dsync(string $html, int $now): ?array {
    $dom = dom_from_html($html);
    if (!$dom || !preg_match('/Generated\s+([^•]+?)\s*•\s*Total Gateways:\s*([\d,]+)/u', $dom->textContent, $m)) return null;
    $date = DateTimeImmutable::createFromFormat('D, d M y H:i:s O', trim($m[1]));
    if (!$date || $date->getTimestamp() > $now + 60) return null;
    $labels = ['status-ok'=>'Up to date','status-warn'=>'Updates needed','status-dead'=>'Dead GW (>90d)'];
    $rows = [];
    foreach ((new DOMXPath($dom))->query('//*[@data-callsign]') as $node) {
        $classes = preg_split('/\s+/', trim($node->getAttribute('class')));
        if (!in_array('gw-pill', $classes, true)) continue;
        $call = strtoupper(trim($node->getAttribute('data-callsign')));
        $matched = array_intersect_key($labels, array_flip($classes));
        if ($call === '' || isset($rows[$call]) || count($matched)!==1) return null;
        $rows[$call] = reset($matched);
    }
    // Total Gateways includes entries without visible pills (364 of 372 observed).
    // Reject truncated responses and large discrepancies without requiring equality.
    $total = (int)str_replace(',', '', $m[2]);
    if (!$rows || count($rows) > $total || count($rows) < 0.9*$total ||
        stripos($html, '</html>') === false) return null;
    return ['generated'=>$date->getTimestamp(), 'fetched'=>$now, 'rows'=>$rows];
}

// Called once under the collector lock. Keep the last complete report on failure.
function collect_dsync(): ?array {
    $old = null;
    try {
        $cached = json_decode((string)@file_get_contents(__DIR__.'/cache/dsync.json'), true);
        $now = time();
        if (is_array($cached['rows'] ?? null) && is_int($cached['generated'] ?? null)
            && is_int($cached['fetched'] ?? null) && $cached['fetched'] <= $now) {
            $old = $cached;
            if ($now - $old['fetched'] < DSYNC_REFRESH) return $old;
        }
        $raw = fetch_url('https://dsync.dstarusers.org/');
        $new = $raw['ok'] ? parse_dsync($raw['body'], time()) : null;
        if ($new && $new['generated'] >= ($old['generated'] ?? 0)) {
            save_cache('dsync', $new);
            return $new;
        }
    } catch (Throwable $e) {
        error_log('DSync collection failed: '.$e->getMessage());
    }
    if ($old) $old['failed'] = true;
    return $old;
}

function dsync_status($report, string $call, int $now): array {
    if (!is_array($report['rows'] ?? null) || !is_int($report['generated'] ?? null)
        || !is_int($report['fetched'] ?? null)) return ['status'=>null,'stale'=>true];
    $expires = min($report['generated'], $report['fetched']) + DSYNC_MAX_AGE;
    return [
        'status'=>$report['rows'][strtoupper(trim($call))] ?? 'Not listed',
        'generated_at'=>gmdate('c', $report['generated']),
        'expires_at'=>$expires,
        'stale'=>!empty($report['failed']) || $now >= $expires
    ];
}
