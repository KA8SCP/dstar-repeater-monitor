'use strict';

const fs = require('fs');
const path = require('path');
const vm = require('vm');
const assert = require('assert');

let passed = 0;

function check(condition, message) {
    assert(condition, message);
    passed++;
    console.log('PASS: ' + message);
}

function clone(value) {
    return JSON.parse(JSON.stringify(value));
}

function fixture() {
    return {
        ok: true,
        updated: '2026-12-05T20:30:00Z',
        data_available: true,
        data_stale: false,
        snapshot_age_seconds: 30,
        stale_after_seconds: 180,
        summary: {
            total: 1,
            online: 1,
            offline: 0,
            unknown: 0,
            users: 0,
            modules: 0
        },
        reflectors: [{
            name: 'TEST1',
            type: 'DPLUS_GATEWAY',
            online: true,
            current_status: 'online',
            data_available: true,
            data_stale: false,
            users: [],
            modules: [],
            peers: [],
            last_heard: []
        }],
        last_heard: []
    };
}

function harness(initial = fixture()) {
    let now = Date.now();
    let incoming = clone(initial);
    let responder = null;
    let calls = 0;

    const elements = new Map();
    const notifications = [];
    const timers = new Map();

    let timerId = 0;

    class TestDate extends Date {
        static now() {
            return now;
        }
    }

    class TestNotification {
        static permission = 'granted';

        constructor(title, options) {
            notifications.push(options.body);
        }
    }

    const source = fs.readFileSync(
        path.join(__dirname, '..', 'index.php'),
        'utf8'
    );

    const script = source.split('<script>')[1]
        .split('</script>')[0]
        .replace(
            /<\?=json_encode\(\$initial,[\s\S]*?\?>/,
            JSON.stringify(initial)
        )
        .replace(
            /<\?=REFRESH_SECONDS\*1000\?>/,
            '15000'
        );

    const context = {
        console,
        Date: TestDate,
        Set,
        AbortController,
        Notification: TestNotification,
        document: {
            querySelector(id) {
                if (!elements.has(id)) {
                    elements.set(id, {
                        value: '',
                        style: {},
                        addEventListener() {}
                    });
                }
                return elements.get(id);
            }
        },
        window: {},
        setInterval() {},
        setTimeout(fn, ms) {
            const id = ++timerId;
            timers.set(id, {fn, ms});
            return id;
        },
        clearTimeout(id) {
            timers.delete(id);
        },
        fetch: async (url, options) => {
            if (!url.startsWith('api.php')) {
                return {
                    ok: true,
                    json: async () => ({enabled: false})
                };
            }

            calls++;

            if (responder) {
                return responder(url, options);
            }

            return {
                ok: true,
                json: async () => clone(incoming)
            };
        }
    };

    vm.createContext(context);
    vm.runInContext(script, context);

    return {
        context,
        elements,
        notifications,
        timers,
        run: code => vm.runInContext(code, context),
        advance: ms => { now += ms; },
        respond: value => {
            incoming = clone(value);
            responder = null;
        },
        setResponder: fn => { responder = fn; },
        calls: () => calls,
        refresh: () => context.refresh()
    };
}


function testAvailability() {
    console.log('\n=== THREE-STATE AVAILABILITY ===');

    const h = harness();

    for (const type of [
        'DPLUS_GATEWAY',
        'BRANDMEISTER',
        'PISTAR'
    ]) {
        for (const state of [
            'online',
            'offline',
            'unknown'
        ]) {
            const r = clone(fixture().reflectors[0]);

            r.type = type;
            r.current_status = state;
            r.online = state !== 'offline';
            r.data_stale = state === 'unknown';

            const literal = JSON.stringify(r);

            check(
                h.run(`currentStatus(${literal})`)
                    === state,
                `${type}: ${state} availability`
            );

            const label = h.run(
                `statusLabel(${literal})`
            );

            check(
                String(label).toLowerCase()
                    === state,
                `${type}: ${state} status label`
            );
        }
    }

    const missing = clone(fixture().reflectors[0]);

    delete missing.current_status;
    missing.data_available = false;

    check(
        h.run(
            `currentStatus(${JSON.stringify(missing)})`
        ) === 'unknown',
        'Missing observation becomes unknown'
    );

    const legacy = clone(fixture().reflectors[0]);

    delete legacy.current_status;
    delete legacy.data_available;
    delete legacy.data_stale;

    legacy.online = true;

    check(
        h.run(
            `currentStatus(${JSON.stringify(legacy)})`
        ) === 'online',
        'Legacy online observation supported'
    );

    legacy.online = false;

    check(
        h.run(
            `currentStatus(${JSON.stringify(legacy)})`
        ) === 'offline',
        'Legacy offline observation supported'
    );

    h.advance(150000);
    h.run('staleCheck()');

    check(
        h.run('data.summary.unknown') === 1,
        'Expired observation counted as unknown'
    );

    check(
        h.run('data.summary.online') === 0 &&
        h.run('data.summary.offline') === 0,
        'Expired observation excluded from current counts'
    );

    check(
        h.run('data.reflectors[0].online') === true,
        'Last observed availability preserved'
    );
}


async function testSnapshotAging() {
    console.log('\n=== SNAPSHOT AGING ===');

    const initial = fixture();

    initial.last_heard = [{
        reflector: 'TEST1',
        callsign: 'A1AAA'
    }];

    const h = harness(initial);

    check(
        h.run('snapshotAge()') === 30,
        'Initial snapshot age correct'
    );

    h.run('staleCheck()');

    check(
        h.elements.get('#alertbar').style.display
            === 'none',
        'Fresh snapshot has no stale warning'
    );

    h.advance(149000);
    h.run('staleCheck()');

    check(
        h.run('snapshotAge()') === 179,
        'Observation age reaches 179 seconds'
    );

    check(
        h.run('data.data_stale') === false,
        'Observation remains fresh below threshold'
    );

    check(
        h.run('data.summary.online') === 1,
        'Online count retained below threshold'
    );

    h.advance(1000);
    h.run('staleCheck()');

    check(
        h.run('snapshotAge()') === 180,
        'Observation reaches expiration threshold'
    );

    check(
        h.run('data.data_stale') === true,
        'Observation expires at threshold'
    );

    check(
        h.run('data.reflectors[0].current_status')
            === 'unknown',
        'Expired card becomes unknown'
    );

    check(
        h.run('data.summary.unknown') === 1,
        'Unknown counter updated'
    );

    check(
        h.run('data.summary.online') === 0,
        'Current online counter cleared'
    );

    check(
        h.run('data.summary.offline') === 0,
        'No false offline count generated'
    );

    check(
        h.run('data.reflectors[0].online') === true,
        'Last observed online state retained'
    );

    check(
        h.run('data.last_heard[0].callsign')
            === 'A1AAA',
        'Last observed activity retained'
    );

    check(
        h.run('data.updated') === initial.updated,
        'Original collection timestamp retained'
    );

    check(
        h.elements.get('#alertbar').style.display
            === 'block',
        'Stale warning displayed'
    );

    check(
        h.elements.get('#alertbar').textContent
            .includes('180 seconds'),
        'Stale warning includes observation age'
    );

    h.advance(60000);
    h.run('staleCheck()');

    check(
        h.run('snapshotAge()') === 240,
        'Expired observation continues aging'
    );

    check(
        h.elements.get('#alertbar').textContent
            .includes('240 seconds'),
        'Displayed stale age continues updating'
    );

    check(
        h.notifications.length === 0,
        'Expiration generates no false notification'
    );

    const fresh = clone(initial);

    fresh.updated = '2026-12-05T20:35:00Z';
    fresh.snapshot_age_seconds = 10;

    h.respond(fresh);
    await h.refresh();

    check(
        h.run('data.data_stale') === false,
        'New observation restores fresh state'
    );

    check(
        h.run('data.summary.online') === 1 &&
        h.run('data.summary.unknown') === 0,
        'Current availability counters restored'
    );

    check(
        h.elements.get('#alertbar').style.display
            === 'none',
        'Stale warning cleared after recovery'
    );

    const missing = fixture();

    missing.updated = null;
    missing.data_available = false;
    missing.data_stale = true;
    missing.snapshot_age_seconds = null;
    missing.reflectors[0].current_status = 'unknown';
    missing.reflectors[0].data_available = false;
    missing.summary.online = 0;
    missing.summary.unknown = 1;

    const m = harness(missing);

    m.run('staleCheck()');

    check(
        m.run('snapshotAge()') === null,
        'Missing observation has no fabricated age'
    );

    check(
        m.elements.get('#alertbar').textContent
            .includes('AWAITING BACKGROUND COLLECTION'),
        'Missing observation warning displayed'
    );
}


async function testRefreshProtection() {
    console.log('\n=== REFRESH PROTECTION ===');

    const initial = fixture();
    const h = harness(initial);

    let resolveRequest;
    let requestOptions;

    h.setResponder((url, options) => {
        requestOptions = options;

        return new Promise(resolve => {
            resolveRequest = resolve;
        });
    });

    const pending = h.refresh();

    check(
        h.run('refreshInProgress') === true,
        'Refresh guard active during request'
    );

    check(
        h.calls() === 1,
        'Initial refresh request issued'
    );

    await h.refresh();

    check(
        h.calls() === 1,
        'Overlapping refresh request prevented'
    );

    check(
        requestOptions.cache === 'no-store',
        'API request bypasses browser cache'
    );

    check(
        requestOptions.signal instanceof AbortSignal,
        'Abort signal attached to request'
    );

    resolveRequest({
        ok: true,
        json: async () => clone(initial)
    });

    await pending;

    check(
        h.run('refreshInProgress') === false,
        'Refresh guard released after success'
    );

    h.setResponder(async () => ({
        ok: false,
        status: 503
    }));

    await h.refresh();

    check(
        h.elements.get('#updated').textContent
            .includes('HTTP 503'),
        'HTTP failure reported'
    );

    check(
        h.run('data.updated') === initial.updated,
        'HTTP failure preserves collection timestamp'
    );

    check(
        h.run('data.summary.online') === 1,
        'HTTP failure preserves fresh observation'
    );

    check(
        h.run('refreshInProgress') === false,
        'Refresh guard released after HTTP failure'
    );

    h.respond({ok: true});

    await h.refresh();

    check(
        h.elements.get('#updated').textContent
            .includes('Invalid monitoring response'),
        'Invalid API response rejected'
    );

    check(
        h.run('data.summary.online') === 1,
        'Invalid response preserves observation'
    );

    check(
        h.run('refreshInProgress') === false,
        'Refresh guard released after invalid response'
    );

    let abortSignal;

    h.setResponder((url, options) => {
        abortSignal = options.signal;

        return new Promise((resolve, reject) => {
            abortSignal.addEventListener(
                'abort',
                () => reject(new Error('Aborted')),
                {once: true}
            );
        });
    });

    const timeoutRequest = h.refresh();

    const timeoutEntry = [...h.timers.entries()]
        .filter(([, timer]) => timer.ms === 5000)
        .pop();

    check(
        Boolean(timeoutEntry),
        'Five-second request timeout scheduled'
    );

    timeoutEntry[1].fn();

    await timeoutRequest;

    check(
        abortSignal.aborted === true,
        'Timed-out request aborted'
    );

    check(
        h.elements.get('#updated').textContent
            .includes('Request timed out'),
        'Request timeout reported'
    );

    check(
        h.run('refreshInProgress') === false,
        'Refresh guard released after timeout'
    );

    check(
        !h.timers.has(timeoutEntry[0]),
        'Request timeout timer cleaned up'
    );

    h.advance(150000);

    h.setResponder(async () => ({
        ok: false,
        status: 503
    }));

    await h.refresh();

    check(
        h.run('data.data_stale') === true,
        'Observation expires during API failure'
    );

    check(
        h.run('data.summary.unknown') === 1,
        'Expired availability becomes unknown'
    );

    check(
        h.notifications.length === 0,
        'API failure generates no false outage notification'
    );

    const fresh = fixture();

    fresh.updated = '2026-12-05T20:35:00Z';
    fresh.snapshot_age_seconds = 10;

    h.respond(fresh);

    await h.refresh();

    check(
        h.run('data.data_stale') === false,
        'Successful refresh restores fresh observation'
    );

    check(
        h.run('data.summary.online') === 1 &&
        h.run('data.summary.unknown') === 0,
        'Current availability restored after failure'
    );

    check(
        h.run('refreshInProgress') === false,
        'Refresh guard released after recovery'
    );
}


async function testNotificationProtection() {
    console.log('\n=== NOTIFICATION PROTECTION ===');

    const initial = fixture();
    const h = harness(initial);

    check(
        h.notifications.length === 0,
        'Initial page load generates no notification'
    );

    await h.refresh();

    check(
        h.notifications.length === 0,
        'Repeated observation generates no notification'
    );

    const offline = clone(initial);

    offline.updated = '2026-12-05T20:31:00Z';
    offline.reflectors[0].online = false;
    offline.reflectors[0].current_status = 'offline';
    offline.summary.online = 0;
    offline.summary.offline = 1;

    h.respond(offline);
    await h.refresh();

    check(
        h.notifications.length === 1,
        'Genuine outage generates one notification'
    );

    check(
        String(h.notifications[0]).includes('TEST1'),
        'Outage notification identifies repeater'
    );

    check(
        String(h.notifications[0]).includes('offline'),
        'Outage notification identifies offline state'
    );

    await h.refresh();

    check(
        h.notifications.length === 1,
        'Repeated offline observation is not duplicated'
    );

    const stillOffline = clone(offline);

    stillOffline.updated = '2026-12-05T20:32:00Z';

    h.respond(stillOffline);
    await h.refresh();

    check(
        h.notifications.length === 1,
        'Continued outage generates no duplicate'
    );

    const recovered = clone(initial);

    recovered.updated = '2026-12-05T20:33:00Z';

    h.respond(recovered);
    await h.refresh();

    check(
        h.notifications.length === 2,
        'Genuine recovery generates one notification'
    );

    check(
        String(h.notifications[1]).includes('recovered'),
        'Recovery notification identifies recovery'
    );

    await h.refresh();

    check(
        h.notifications.length === 2,
        'Repeated recovery observation is not duplicated'
    );

    h.advance(150000);
    h.run('staleCheck()');

    check(
        h.run('data.summary.unknown') === 1,
        'Expired observation becomes unknown'
    );

    check(
        h.notifications.length === 2,
        'Expiration generates no outage notification'
    );

    const afterGap = clone(offline);

    afterGap.updated = '2026-12-05T20:37:00Z';

    h.respond(afterGap);
    await h.refresh();

    check(
        h.run('data.summary.offline') === 1,
        'Fresh offline observation accepted after gap'
    );

    check(
        h.notifications.length === 2,
        'Unknown-to-offline generates no false transition'
    );

    const afterRecovery = clone(initial);

    afterRecovery.updated = '2026-12-05T20:38:00Z';

    h.respond(afterRecovery);
    await h.refresh();

    check(
        h.notifications.length === 3,
        'Subsequent genuine recovery is notified'
    );

    const missing = clone(initial);

    missing.updated = null;
    missing.data_available = false;
    missing.data_stale = true;
    missing.snapshot_age_seconds = null;
    missing.reflectors[0].current_status = 'unknown';
    missing.summary.online = 0;
    missing.summary.unknown = 1;

    h.respond(missing);
    await h.refresh();

    check(
        h.notifications.length === 3,
        'Missing server snapshot generates no notification'
    );

    check(
        h.run('data.updated') === afterRecovery.updated,
        'Missing snapshot preserves last valid observation'
    );

    const denied = harness(initial);

    denied.run("Notification.permission = 'denied'");

    denied.respond(offline);
    await denied.refresh();

    check(
        denied.notifications.length === 0,
        'Denied notification permission respected'
    );

    check(
        denied.run('data.summary.offline') === 1,
        'Notification denial does not prevent data update'
    );

    check(
        denied.run('refreshInProgress') === false,
        'Notification denial does not block refresh'
    );
}


async function testSnapshotConsistency() {
    console.log('\n=== SNAPSHOT CONSISTENCY ===');

    const initial = fixture();

    initial.snapshot_age_seconds = 90;

    initial.last_heard = [{
        reflector: 'TEST1',
        callsign: 'A1AAA'
    }];

    const h = harness(initial);

    check(
        h.run('snapshotAge()') === 90,
        'Initial snapshot age correct'
    );

    h.advance(20000);

    await h.refresh();

    check(
        h.run('snapshotAge()') === 110,
        'Repeated snapshot cannot reduce observation age'
    );

    check(
        h.run('data.updated') === initial.updated,
        'Repeated snapshot retains collection timestamp'
    );

    check(
        h.run('data.data_stale') === false,
        'Repeated fresh snapshot remains fresh'
    );

    h.advance(70000);

    await h.refresh();

    check(
        h.run('snapshotAge()') === 180,
        'Repeated snapshot reaches expiration threshold'
    );

    check(
        h.run('data.data_stale') === true,
        'Repeated snapshot cannot prevent expiration'
    );

    check(
        h.run('data.summary.unknown') === 1,
        'Expired repeated snapshot remains unknown'
    );

    const misleading = clone(initial);

    misleading.snapshot_age_seconds = 5;

    h.respond(misleading);

    await h.refresh();

    check(
        h.run('snapshotAge()') >= 180,
        'Misleading age cannot rejuvenate expired snapshot'
    );

    check(
        h.run('data.data_stale') === true,
        'Expired snapshot cannot become fresh again'
    );

    const older = clone(initial);

    older.updated = '2026-12-05T20:29:00Z';

    h.respond(older);

    await h.refresh();

    check(
        h.elements.get('#updated').textContent
            .includes('Older snapshot rejected'),
        'Older snapshot explicitly rejected'
    );

    check(
        h.run('data.updated') === initial.updated,
        'Older snapshot cannot replace collection timestamp'
    );

    check(
        h.run('data.data_stale') === true,
        'Older snapshot cannot restore current availability'
    );

    const missing = clone(initial);

    missing.updated = null;
    missing.data_available = false;
    missing.data_stale = true;
    missing.snapshot_age_seconds = null;
    missing.last_heard = [];

    h.respond(missing);

    await h.refresh();

    check(
        h.elements.get('#updated').textContent
            .includes('Server snapshot unavailable'),
        'Missing server snapshot explicitly rejected'
    );

    check(
        h.run('data.last_heard[0].callsign')
            === 'A1AAA',
        'Missing snapshot cannot erase last observed activity'
    );

    const invalidAge = clone(initial);

    invalidAge.updated = '2026-12-05T20:35:00Z';
    invalidAge.snapshot_age_seconds = -1;

    h.respond(invalidAge);

    await h.refresh();

    check(
        h.elements.get('#updated').textContent
            .includes('Invalid snapshot metadata'),
        'Negative observation age rejected'
    );

    const invalidTimestamp = clone(initial);

    invalidTimestamp.updated = 'invalid-timestamp';

    h.respond(invalidTimestamp);

    await h.refresh();

    check(
        h.elements.get('#updated').textContent
            .includes('Invalid snapshot metadata'),
        'Invalid collection timestamp rejected'
    );

    check(
        h.run('data.updated') === initial.updated,
        'Invalid metadata cannot replace valid observation'
    );

    check(
        h.notifications.length === 0,
        'Rejected snapshots generate no false notifications'
    );

    const fresh = clone(initial);

    fresh.updated = '2026-12-05T20:36:00Z';
    fresh.snapshot_age_seconds = 10;

    h.respond(fresh);

    await h.refresh();

    check(
        h.run('data.updated') === fresh.updated,
        'Newer valid snapshot accepted'
    );

    check(
        h.run('snapshotAge()') === 10,
        'New observation resets age correctly'
    );

    check(
        h.run('data.data_stale') === false &&
        h.run('data.summary.online') === 1 &&
        h.run('data.summary.unknown') === 0,
        'New observation restores current availability'
    );

    check(
        h.run('refreshInProgress') === false,
        'Refresh guard released after consistency recovery'
    );
}

async function main() {
    console.log('=== FRONTEND TEST HARNESS ===');

    const h = harness();

    check(
        h.run('data.summary.online') === 1,
        'Initial observation loaded'
    );

    check(
        h.run('snapshotAge()') === 30,
        'Initial observation age preserved'
    );

    h.advance(10000);

    check(
        h.run('snapshotAge()') === 40,
        'Simulated clock advances observation age'
    );

    await h.refresh();

    check(
        h.calls() === 1,
        'Simulated API request captured'
    );

    check(
        h.run('refreshInProgress') === false,
        'Refresh completes successfully'
    );

    check(
        h.run('snapshotAge()') === 40,
        'Repeated snapshot preserves observation age'
    );

    check(
        h.notifications.length === 0,
        'Repeated snapshot generates no notification'
    );

    testAvailability();
    await testSnapshotAging();
    await testRefreshProtection();
    await testNotificationProtection();
    await testSnapshotConsistency();

    console.log(
        `\nTOTAL: ${passed} frontend checks passed`
    );
}

main().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
