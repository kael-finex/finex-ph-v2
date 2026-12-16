# Phase 8.3.2 MariaDB Concurrency Verification

Implementation verification, 16 December 2026. Branch `feature/phase-8.3.2-final-qa-remediation`; starting committed baseline `0d3dcc44c8c6b9af0f283f6cbd791ff2c66d28f4`. Original independent baseline `5948bdcad5da4cb53e376817bb347fcdf47514f0`; prior retest target `a6dce5610cb3b9066e1139de3f8b2ee1486b6d01`. This is implementation evidence, **not independent acceptance**. Original reports in `C:/Users/it/Documents/Sites/Finex-QA` are preserved.

Executed on isolated MariaDB 11.8.10 / InnoDB / REPEATABLE-READ, port 13362. Two independent PHP processes bootstrap their own database connections. Coordinator holds the relevant row until two connections are observed waiting, then releases them; persisted database counts and each outcome are asserted.

Before correction, two overlapping appointments committed despite investigator serialization: a consistent read retained a stale repeatable-read snapshot. The corrected overlap query uses a locking current read; transaction attempts=3 handle retryable conflicts. Overlap after fix yields one commit and one meaningful overlap rejection. Adjacent and nonoverlapping windows both commit twice. Reschedule and reassignment collisions produce one commit / one overlap refusal. Cancellation/reschedule race leaves zero scheduled appointments with the loser refused on state. Forced rollback leaves only the other worker's committed appointment.

Evidence: concurrency-before.json, concurrency-after.json, concurrency-adjacent.json, concurrency-nonoverlap.json, concurrency-reschedule.json, concurrency-reassignment.json, concurrency-cancel-reschedule.json, concurrency-rollback.json. SQLite suite results are not substituted for these actual database races. Multi-node production deployment/load and database recovery are not certified.

Related: [[Phase 8.3.2 Finding Closure Matrix]], [[Phase 8.3.2 Independent Retest Handoff]].
