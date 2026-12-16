# Phase 8.3.2 Regression Test Report

Implementation verification, 16 December 2026. Branch `feature/phase-8.3.2-final-qa-remediation`; starting committed baseline `0d3dcc44c8c6b9af0f283f6cbd791ff2c66d28f4`. Original independent baseline `5948bdcad5da4cb53e376817bb347fcdf47514f0`; prior retest target `a6dce5610cb3b9066e1139de3f8b2ee1486b6d01`. This is implementation evidence, **not independent acceptance**. Original reports in `C:/Users/it/Documents/Sites/Finex-QA` are preserved.

Baseline reproduced before edits: 122 tests, 111 passed, 11 skipped, 777 assertions. Four independent expected-behavior defect proofs reproduced before implementation. A separate Lead-stage creation bypass proof failed before its fix (new-lead-proof-before.txt).

Final results are recorded in evidence/verification-summary.json and JUnit XML. Final stable full run: 136 tests, 125 passed, 11 skipped, 874 assertions, zero failures/errors (final-stable.xml). No Vite build may run concurrently with PHPUnit: font asset singleton can retain a hash while build replaces assets, causing artificial missing-font failures. Final full regression runs after assets are stable.

The 11 existing skips are two public-registration tests and nine email-verification tests guarded by disabled Fortify features; no pass credit is assigned. Existing success fixtures now provide actual isolated file metadata and explicit synthetic clean verdicts rather than status-only evidence. Legacy configured-engine role tests map historical actor profiles to official CAD while preserving their explicit permission fixtures and assertions; they are not approved authority policy tests. HR unauthorized scheduling now requires forbidden plus no persisted appointment. Existing assertions were retained.

TypeScript and production Vite build executed. Build retains an existing large preview chunk warning (>500 KiB); performance/load remains unbenchmarked. PHP syntax and Pint executed on changed code. npm audit lockfile: zero advisories; Composer audit locked: no advisories or abandoned packages. Dependencies added: DOMPurify runtime and Playwright development test runner. No new backend package, framework or service architecture.

Full PHPUnit is isolated SQLite :memory:, array cache/session, sync queue, null broadcast, local files, inaccessible Redis/S3 endpoints. Real MariaDB/MinIO/Reverb checks are separate named evidence. See individual runtime reports for exact limits.

Related: [[Phase 8.3.2 Finding Closure Matrix]], [[Phase 8.3.2 Independent Retest Handoff]].
