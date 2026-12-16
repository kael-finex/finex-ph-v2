# Phase 8.3.2 Calendar Authorization and Timezone Report

Implementation verification, 16 December 2026. Branch `feature/phase-8.3.2-final-qa-remediation`; starting committed baseline `0d3dcc44c8c6b9af0f283f6cbd791ff2c66d28f4`. Original independent baseline `5948bdcad5da4cb53e376817bb347fcdf47514f0`; prior retest target `a6dce5610cb3b9066e1139de3f8b2ee1486b6d01`. This is implementation evidence, **not independent acceptance**. Original reports in `C:/Users/it/Documents/Sites/Finex-QA` are preserved.

Parent Opportunity visibility is checked before appointment creation and under parent lock. Eligible active investigator, scheduling permission, current assignment, state and mutation authority are checked on the locked record. Assignment cannot manufacture access. Scheduling candidate lists share canonical scope and a 50-row bound; investigator/HR data remain role scoped.

All slot/drop/resize date/time conversion uses Intl with explicit Asia/Manila. Browser helper fixtures verify midnight/year boundary in Manila, UTC and New York. Actual creation, date dragging and duration resizing persist identical Manila wall times in all three zones (calendar-runtime.json), nine assertions passed. Actual rejected overlapping pointer resize restored original event height and database values (calendar-overlap.json), one check passed.

Antigravity styling is retained. Actual light month, week hourly grid and dark day screenshots accompany board screenshots; mobile calendar modal/agenda, all status filters and summary/selection preservation are not comprehensively tested. MariaDB concurrency is separate from browser timing; see its report.

Related: [[Phase 8.3.2 Finding Closure Matrix]], [[Phase 8.3.2 Independent Retest Handoff]].
