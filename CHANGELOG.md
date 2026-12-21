# Changelog

## v1.1.0 — DSync and gateway monitoring

- Add a shared DSync report with stale and unavailable states independent of gateway availability and DPlus version.
- Add TF3RPI as the sixteenth system and generate the header from the configured inventory.
- Correct W4CRL version detection and link to its unified dashboard.
- Add optional administrative notes for known outages and management changes.
- Include the DSync helper in the Apache protection template and extend the regression suite to 11 test files.

## v1.0.4 — Background Collector, Performance and Security Improvements

- Run repeater collection through systemd at second `:15` of each minute.
- Serve the dashboard and status API from cached collector results and publish complete status snapshots atomically.
- Record history once per minute window. Adjacent windows can both be recorded when collection completions are less than 60 seconds apart.
- Block direct HTTP access to internal application files, runtime data, and backup filenames through the supplied Apache configuration.
- Document collector installation, upgrade, rollback, and validation.
- The accepted XLX839 candidate passed 343 regression checks across 10 test files. External browser acceptance covered four dashboards and six Repeater Monitor functional checks.
