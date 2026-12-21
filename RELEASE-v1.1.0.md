## v1.1.0 — DSync and gateway monitoring

- Add a shared DSync report with stale and unavailable states independent of gateway availability and DPlus version.
- Add TF3RPI as the sixteenth system and generate the header from the configured inventory.
- Correct W4CRL version detection and link to its unified dashboard.
- Add optional administrative notes for known outages and management changes.
- Include the DSync helper in the Apache protection template and extend the regression suite to 11 test files.

During production validation on December 21, 2026, WB1GOF, W1MRA, VE3RXR and W4CRL reported DPlus 2.3e. Versions are read live. The header matched all 16 API entries. The two offline gateways were K1HRO and KA1EAR.

Before upgrading, back up application files and site settings. Preserve cache and data directories. Follow the README upgrade procedure, including the Apache template update. Verify the collector timer, fresh snapshot and DSync status after installation.
