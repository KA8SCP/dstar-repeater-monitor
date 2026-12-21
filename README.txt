# Digital Repeater Monitor

**Version 1.1.0**

Web-based monitoring for D-STAR DPLUS gateways, BrandMeister DMR, and Pi-Star multimode repeaters. This is a separate project from the D-STAR Reflector Monitor; the repository remains `KA8SCP/dstar-repeater-monitor`.

## What's new in v1.1.0

- The header lists all 16 systems in card order using the names in `config.php`.
- Each D-STAR card shows DSync separately from gateway availability and DPlus version. The DMR and multimode cards retain their existing fields.
- TF3RPI uses an interim HTTP dashboard during its management transition. Its configured source timezone is `Atlantic/Reykjavik`. Confirm the source clock with the operator.
- W4CRL links to the unified dashboard and reads DPlus from `/status.html` and g2_link from `/fs.html`.

## Reading DSync and administrative notes

The background collector shares one [DSync report](https://dsync.dstarusers.org/) across gateways. It reuses a successful fetch for five minutes in `cache/dsync.json`. Failed refreshes can retry on the next collector run. Browser refreshes read the snapshot.

**Up to date**, **Updates needed** and **Dead GW (>90d)** reflect the source classifications. **Not listed** means the callsign was absent from the parsed report. **Unavailable** means there is no usable report. A failed refresh marks retained data stale immediately. A report also becomes stale 15 minutes after the earlier of generation and retrieval. A stale value describes the last observation.

Set the optional `admin_note` in a repeater entry to display a message without overriding measured status. K1HRO and KA1EAR carry “Known outage — no ETR”. Remove the note when service returns.

## What's new in v1.0.4

- A systemd timer schedules background repeater collection at second `:15` of every minute.
- The collector publishes complete status snapshots atomically. The dashboard and status API serve cached results, and the history API reads stored observations and events.
- History records at most one sample per minute window. Adjacent windows can each be recorded when collection completions are less than 60 seconds apart.
- The supplied Apache rules block direct requests for internal PHP files, runtime data, development directories, and backup filenames.

## What's new in v1.0.3

- Adds VE3RXR and VE3TTT with separate DPLUS and g2_link modules and activity.
- Adds Page Viewers with active page counts and IPv4 or IPv6 addresses, below the repeater cards.
- Normalizes network-wide Last Heard to Eastern time and sorts by absolute time.
- Removes the Reported Users and Reported Modules summary tiles; Repeaters, Online, and Offline remain.

## Included from v1.0.2

- Adds WB1GOF DMR 312543 as a separate repeater from WB1GOF D-STAR, with distinct cache and history identities.
- Adds W1ATD Multimode with enabled modes, network indicators, radio details, Gateway Activity, and a separate Local RF Activity table.
- Adds BrandMeister Last Heard to the DMR card and network-wide activity, including callsign/ID, timeslot, target, timestamp, duration, and talker alias.
- Renames the page to Digital Repeater Monitor and adds DMR and multimode filters.
- Places WB1GOF DMR immediately after WB1GOF D-STAR, so they sit alongside one another in a two-column layout. W1ATD remains last. On narrow screens, cards stack in that order.
- Uses a BrandMeister-specific user-agent to resolve the HTTP 403 observed with the original monitor user-agent.

## Monitored repeaters

The sixteen cards appear in this order:

| Repeater | Type | Dashboard |
|---|---|---|
| WB1GOF | D-STAR DPLUS | https://wb1gof.dstargateway.org/ |
| WB1GOF DMR 312543 | BrandMeister DMR | https://brandmeister.network/#/device/312543 |
| K1HRO | D-STAR DPLUS | https://k1hro.dstargateway.org/ |
| W1MRA | D-STAR DPLUS | https://w1mra.dstargateway.org/ |
| K1MRA | D-STAR DPLUS | https://k1mra.dstargateway.org/ |
| KA1EAR | D-STAR DPLUS | https://ka1ear.dstargateway.org/ |
| W1SCV | D-STAR DPLUS | https://w1scv.dstargateway.org/ |
| KS1R | D-STAR DPLUS | https://ks1r.dstargateway.org/ |
| KD8QOF | D-STAR DPLUS | https://kd8qof.dstargateway.org/ |
| VE3RXR | D-STAR DPLUS + g2_link | http://ve3rxr.dstargateway.org/ |
| VE3TTT | D-STAR DPLUS + g2_link | http://ve3ttt.dstargateway.org/ |
| WL7CWI | D-STAR DPLUS + g2_link | https://wl7cwi.dstargateway.org/ |
| W4CRL | D-STAR DPLUS + g2_link | https://w4crl.dstargateway.org/dashboard/ |
| K2BWK | D-STAR DPLUS + g2_link | https://k2bwk.dstargateway.org/ |
| TF3RPI | D-STAR DPLUS | http://tf3rpi.dstargateway.org/ |
| W1ATD Multimode | Pi-Star | http://stn4571.ip.irlp.net:41390/ |

## D-STAR gateways

DPLUS cards retain module/link state, software version, Remote Users, user messages, Last TX module/status, connection type, Last Heard, response time, and source-dashboard links. Modules are displayed alphabetically; non-module states such as `listening` are preserved.

WB1GOF's g2_link software, dashboard version, module/link state, and Last Heard remain separate from its authoritative DPLUS data. VE3RXR and VE3TTT use their separate DPLUS status pages and `/fs.html` g2_link pages. A g2_link retrieval failure is displayed separately and does not override DPLUS availability. Empty g2_link sections are not displayed on other gateways.

## WB1GOF DMR 312543

Device status comes from the public `https://api.brandmeister.network/v2/device/312543` endpoint. Its `/profile` endpoint supplies static and dynamic talkgroup subscriptions when published. These public reads currently require no API key.

The card displays frequencies, color code, hardware, firmware, master, location, last-seen time, and reported slot state. Device availability follows BrandMeister's 15-minute UTC `last_seen` window; a successful HTTP request alone does not establish a live repeater connection. Slot state on an offline device is explicitly labeled as last reported state.

Last Heard uses the public Socket.IO `/lh` service behind https://brandmeister.network/#/lh?ContextID=312543. A read-only `searchHouse` request selects `ContextID=312543` and returns up to 25 records. The collector uses PHP Engine.IO polling for these reads. The request has an eight-second overall budget plus a half-second best-effort session close. Results, including failures, are cached for 60 seconds.

A Last Heard failure appears in the activity section and does not change device availability. A profile failure similarly leaves device status intact. The upstream `/lh` interface may change independently of the REST API. Missing callsigns may use a published source ID; activity is not counted as connected users.

BrandMeister requests use `Mozilla/5.0` because the monitor's original user-agent received HTTP 403 from its access rules. TLS certificate verification remains enabled.

## W1ATD Multimode

The Pi-Star dashboard publishes DMR ID **312541**, distinct from WB1GOF's **312543**. The monitor parses the public initial page for enabled modes, network indicators, software and radio information, and activity.

- **Gateway Activity:** callsign, mode/timeslot, target, source, and time.
- **Local RF Activity:** a separate table with callsign, mode, target, time, duration, BER, and RSSI when published.

Only Gateway Activity enters network-wide Last Heard, avoiding duplicate local RF records. Pi-Star timestamps use the configured `America/New_York` timezone with daylight-saving and year-rollover handling. Update that setting if the source dashboard's timezone changes.

Pi-Star availability means that the public dashboard is reachable and recognizable; it does not prove RF operation. Modes and timeslots are not counted as DPLUS modules or connected users.

## Network activity, cache, and history

Network-wide Last Heard combines the supported sources and displays repeater, callsign, message, module/mode, target, and time. The monitor preserves published information rather than manufacturing activity.

Browser refresh defaults to 15 seconds. Collector runs update the published snapshot on their own schedule. BrandMeister activity has a separate 60-second cache. SQLite history records at most one sample per minute window and retains 90 days by default. Page Viewers heartbeats continue to update their separate viewer database.

Availability history records the monitor's observations. Source retrieval failures currently produce an offline status, so an outage in this history can reflect an API/dashboard access problem rather than a failed radio. Consult the card's error message.

## Time display and Page Viewers

All repeater card activity (including DMR Last Heard, DPLUS/g2_link, and Pi-Star Gateway and Local RF Activity), BrandMeister last-seen, Page Viewers last-seen, and the page update time use `YYYY-MM-DD HH:mm:ss EDT/EST`. Network-wide Last Heard displays the same format in America/New_York and sorts by the absolute timestamp. Original source times remain available in activity data. Invalid or ambiguous times display `Time unavailable`. Each DPLUS gateway has an explicit source timezone in config.php. Eastern clocks were checked on reachable dashboards; K1HRO and KD8QOF were unreachable during validation, so verify their configured timezone when access returns.

Page Viewers sends a heartbeat every 30 seconds. An active page is one seen within 120 seconds; multiple tabs count separately, and shared IP addresses are grouped. These are page sessions and connections, not a count of individual people. Expired entries are removed on the next heartbeat. No cookies or persistent browser identifiers are used.

IPv4 and IPv4-mapped IPv6 connections display IPv4 addresses. Native IPv6 connections display their IPv6 address in the same IP address table, with session counts and last-seen times. Addresses identify connections, not individual people. The endpoint uses REMOTE_ADDR and ignores forwarded headers. A reverse proxy may therefore appear as the viewer address unless the web server is explicitly configured to restore trusted client addresses.

The public panel exposes active IPv4 and IPv6 addresses. Viewer records are stored in data/viewers.sqlite; protect the entire data directory from HTTP access. The v1.0.4 Apache application protection configuration covers the data directory as well as cache, internal application files, and backup filenames. See Installation.

## Requirements

- Linux with Apache 2.4 or a compatible web server.
- PHP 8.0 or newer with cURL, DOM/XML, PDO, and PDO SQLite support.
- Outbound HTTP/HTTPS access and a working CA trust store.
- Access to W1ATD's dashboard on TCP port 41390.

## Installation

Use a systemd-based Linux host with Apache 2.4 and PHP CLI, in addition to the PHP web runtime and extensions listed under Requirements.

1. Stage the release application files together and review `config.php` for your site. Create `cache/` and `data/`. Give the collector account write access to its runtime directories and the web account read access to the snapshot and history. If Page Viewers is enabled, its web endpoint also needs write access to the viewer database.
2. Adjust the directory paths in `deploy/dstar-repeater-application-protection.conf` to match the installation. On Debian-style Apache installations, place it in `/etc/apache2/conf-available/`, enable it with `a2enconf dstar-repeater-application-protection`, then run `apache2ctl configtest` before reloading Apache. Verify direct HTTP requests for protected resources are denied.
3. Review `deploy/dstar-repeater-collector.service` and `deploy/dstar-repeater-collector.timer`. The supplied service runs `/usr/bin/php` as `www-data:www-data` from `/var/www/xlxd/dstar-repeater`. Adjust the paths and account for your installation. Install both units in `/etc/systemd/system/`, run `systemctl daemon-reload`, and run `systemctl enable --now dstar-repeater-collector.timer`.
4. The timer uses `OnCalendar=*-*-* *:*:15`, `AccuracySec=1s`, and `Persistent=false`. It schedules collection at second `:15` of each minute and skips runs missed while the timer was inactive.
5. After a successful collection, check the collector journal, dashboard, snapshot freshness, status API, one-hour and 24-hour history, and Page Viewers heartbeat. Confirm the next unattended run succeeds.

## Upgrade from v1.0.3

Back up the installed application, site settings, Apache configuration, and any existing collector units outside the document root. Take consistent backups of the history and viewer SQLite databases using SQLite's backup mechanism. Verify the backups before cutover.

Run the regression suite against a staged copy of the release. Update the Apache protection rule to include dsync.php and validate the configuration before reloading Apache. Review site-specific settings before replacing `config.php`. Deploy all application PHP files together, preserve existing `cache/` and `data/`, and enable the Apache protections and collector timer as described above. Verify fresh snapshots and history across successive unattended runs. Check that dashboard and status requests leave collector cache and snapshot files unchanged.

## Rollback

Disable and stop the Repeater Monitor timer with `systemctl disable --now dstar-repeater-collector.timer`. Wait for any active collector service run to finish before replacing its source. Restore the prior complete application and site settings from the verified backup. Restore the corresponding unit configuration if applicable and reload systemd after unit changes. Keep Apache protections in effect and run `apache2ctl configtest` before any Apache reload.

Preserve current SQLite databases during a source-only rollback. Restore a database backup separately if recovery requires it, since restoring an older copy discards newer records. Confirm the dashboard, APIs, viewer behavior, and collection mechanism expected by the restored version.

## Validation

From a staged release checkout, run `bash tests/run_tests.sh` as an unprivileged user with PHP CLI, Node.js, and GNU `timeout` available. The suite creates its own disposable application copy. The v1.1.0 suite covers 11 test files, including snapshot validation, atomic cache handling, history sampling, collector locking, and existing application and frontend behavior.

XLX839 acceptance also covered 10 unattended history samples, outage and recovery recording, 18 concurrent HTTPS requests, API and runtime isolation, Apache protection, four external dashboards, and six Repeater Monitor browser functional checks.

## Operational notes

- K1MRA retains the existing per-gateway `insecure_ssl` exception because its dashboard previously presented an incomplete certificate chain. Other gateways retain certificate verification. Do not disable TLS validation globally.
- KD8QOF has previously been unreachable from the monitoring server despite being reachable elsewhere. Its status follows the server's access to the source dashboard.
- HTTP 403 indicates refused access, not proof of a repeater outage. Check the response and the BrandMeister-specific user-agent configuration.
- Remote sources are read-only; the application does not control or configure repeaters.

## Earlier release

v1.0.1 introduced DPLUS Remote Users and preserved WB1GOF's separate DPLUS and g2_link information. Those features remain available in v1.1.0.

WL7CWI was added October 30, 2026. Its DPLUS index.html and g2_link fs.html pages are retrieved separately over HTTPS. Source times use America/Anchorage and display in Eastern time. W1ATD remains the final card.

W4CRL uses America/New_York for its source clock. Verify that assumption against the native dashboard when investigating time differences.

K2BWK was added November 28, 2026 before W1ATD. Its framed dashboard exposes DPLUS at status.html and g2_link at fs.html. Both are fetched over HTTPS; the source clock uses America/New_York, matching the monitor’s Eastern display.
