# Investigation Calendar Specification

- **Route:** `/workflows/activities` (`CollaborationController::activitiesIndex`, `workflows/activities/index.tsx`)
- **Business Timezone:** `Asia/Manila`
- **Views:** `Month`, `Week`, `Day`, `Agenda` + `Today's Appointments` and `Upcoming Appointments` summaries
- **Authorized Roles:** `Credit Assessment Department` (`CAD`) and `Credit Investigator` (`InvestigationSchedulingService`)
- **Capabilities:** Schedule (`business`/`residence`), overlap detection (`start_time < existing_end && end_time > existing_start`), duplicate prevention, automatic `For Schedule` → `Scheduled` transition, reschedule history (`rescheduled_from_id`), cancellation with mandatory reason, completion with private CI report upload, and post-commit `WorkflowSynchronized` broadcast.


## Phase 8.3.2 implementation update (2026-12-16)

Parent authorization precedes assignment and is rechecked under lock. Candidate scope is canonical. Date/time mutation is explicit Asia/Manila. Investigator-row serialization plus locking overlap read handles InnoDB repeatable-read races; transactions retry up to three attempts. Actual create/drag/resize in three zones and synchronized races are recorded in [[Phase 8.3.2 Calendar Authorization and Timezone Report]]. Antigravity styling preserved.
