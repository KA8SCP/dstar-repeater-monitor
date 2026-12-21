<?php
declare(strict_types=1);

const CACHE_TTL = 15;          // seconds; prevents excessive polling
const HTTP_TIMEOUT = 10;      // seconds
const REFRESH_SECONDS = 15;   // browser live refresh
const HISTORY_RETENTION_DAYS = 90; // SQLite observation/event retention
const HISTORY_SAMPLE_SECONDS = 60; // at most one network history sample per minute
const MAX_LAST_HEARD = 25;
const MAX_USERS = 50;
const MAX_PEERS = 25;

$REFLECTORS = [
    'WB1GOF' => [
        'name' => 'WB1GOF',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',
        'host' => 'wb1gof.dstargateway.org',
        'urls' => [
            'https://wb1gof.dstargateway.org/',
            'http://wb1gof.dstargateway.org/',
        ],
    ],

    // Keep the DMR identity distinct from the WB1GOF D-STAR gateway.
    'WB1GOF_DMR_312543' => [
        'name' => 'WB1GOF DMR 312543',
        'type' => 'BRANDMEISTER',
        'host' => 'brandmeister.network',
        'device_id' => 312543,
        'dashboard_url' => 'https://brandmeister.network/#/device/312543',
        'urls' => ['https://api.brandmeister.network/v2/device/312543'],
        'profile_url' => 'https://api.brandmeister.network/v2/device/312543/profile',
    ],

    'K1HRO' => [
        'name' => 'K1HRO',
        'admin_note' => 'Known outage — no ETR',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',
        'host' => 'k1hro.dstargateway.org',
        'urls' => [
            'https://k1hro.dstargateway.org/',
            'http://k1hro.dstargateway.org/',
        ],
    ],

    'W1MRA' => [
        'name' => 'W1MRA',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',
        'host' => 'w1mra.dstargateway.org',
        'urls' => [
            'https://w1mra.dstargateway.org/',
            'http://w1mra.dstargateway.org/',
        ],
    ],

    'K1MRA' => [
        'name' => 'K1MRA',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',

        // K1MRA currently serves an incomplete HTTPS certificate chain.
        // Limit disabled certificate verification to this gateway only.
        'insecure_ssl' => true,

        'host' => 'k1mra.dstargateway.org',
        'urls' => [
            'https://k1mra.dstargateway.org/',
            'http://k1mra.dstargateway.org/',
        ],
    ],

    'KA1EAR' => [
        'name' => 'KA1EAR',
        'admin_note' => 'Known outage — no ETR',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',
        'host' => 'ka1ear.dstargateway.org',
        'urls' => [
            'https://ka1ear.dstargateway.org/',
            'http://ka1ear.dstargateway.org/',
        ],
    ],

    'W1SCV' => [
        'name' => 'W1SCV',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',
        'host' => 'w1scv.dstargateway.org',
        'urls' => [
            'https://w1scv.dstargateway.org/',
            'http://w1scv.dstargateway.org/',
        ],
    ],

    'KS1R' => [
        'name' => 'KS1R',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',
        'host' => 'ks1r.dstargateway.org',
        'urls' => [
            'https://ks1r.dstargateway.org/',
            'http://ks1r.dstargateway.org/',
        ],
    ],

    'KD8QOF' => [
        'name' => 'KD8QOF',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',
        'host' => 'kd8qof.dstargateway.org',
        'urls' => [
            'https://kd8qof.dstargateway.org/',
            'http://kd8qof.dstargateway.org/',
        ],
    ],
    'VE3RXR' => [
        'name' => 'VE3RXR',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',
        'host' => 've3rxr.dstargateway.org',
        'dashboard_url' => 'http://ve3rxr.dstargateway.org/',
        'urls' => ['http://ve3rxr.dstargateway.org/dplus-status.html'],
        'g2_urls' => ['http://ve3rxr.dstargateway.org/fs.html'],
    ],
    'VE3TTT' => [
        'name' => 'VE3TTT',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',
        'host' => 've3ttt.dstargateway.org',
        'dashboard_url' => 'http://ve3ttt.dstargateway.org/',
        'urls' => ['http://ve3ttt.dstargateway.org/status.html'],
        'g2_urls' => ['http://ve3ttt.dstargateway.org/fs.html'],
    ],
    'WL7CWI' => [
        'name' => 'WL7CWI',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/Anchorage',
        'host' => 'wl7cwi.dstargateway.org',
        'dashboard_url' => 'https://wl7cwi.dstargateway.org/',
        'urls' => ['https://wl7cwi.dstargateway.org/index.html'],
        'g2_urls' => ['https://wl7cwi.dstargateway.org/fs.html'],
    ],
    'W4CRL' => [
        'name' => 'W4CRL',
        'type' => 'DPLUS_GATEWAY',
        // Confirm source clock when the dashboard becomes reachable.
        'timezone' => 'America/New_York',
        'host' => 'w4crl.dstargateway.org',
        'dashboard_url' => 'https://w4crl.dstargateway.org/dashboard/',
        'urls' => ['https://w4crl.dstargateway.org/status.html'],
        'g2_urls' => ['https://w4crl.dstargateway.org/fs.html'],
    ],
    'K2BWK' => [
        'name' => 'K2BWK',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'America/New_York',
        'host' => 'k2bwk.dstargateway.org',
        'dashboard_url' => 'https://k2bwk.dstargateway.org/',
        'urls' => ['https://k2bwk.dstargateway.org/status.html'],
        'g2_urls' => ['https://k2bwk.dstargateway.org/fs.html'],
    ],
    'TF3RPI' => [
        'name' => 'TF3RPI',
        'type' => 'DPLUS_GATEWAY',
        'timezone' => 'Atlantic/Reykjavik',
        'host' => 'tf3rpi.dstargateway.org',
        'dashboard_url' => 'http://tf3rpi.dstargateway.org/',
        'urls' => ['http://tf3rpi.dstargateway.org/'],
        'admin_note' => 'Management transition — temporary HTTP dashboard',
    ],
    'W1ATD_MULTIMODE' => [
        'name' => 'W1ATD Multimode',
        'type' => 'PISTAR',
        'host' => 'stn4571.ip.irlp.net:41390',
        'urls' => ['http://stn4571.ip.irlp.net:41390/'],
        'timezone' => 'America/New_York',
    ],
];
