# Investigation Calendar Specification

- **Route:** `/workflows/activities` (`CollaborationController::activitiesIndex`, `workflows/activities/index.tsx`)
- **Business Timezone:** `Asia/Manila`
- **Views:** `Month`, `Week`, `Day`, `Agenda` + `Today's Appointments` and `Upcoming Appointments` summaries
- **Authorized Roles:** `Credit Assessment Department` (`CAD`) and `Credit Investigator` (`InvestigationSchedulingService`)
- **Capabilities:** Schedule (`business`/`residence`), overlap detection (`start_time < existing_end && end_time > existing_start`), duplicate prevention, automatic `For Schedule` → `Scheduled` transition, reschedule history (`rescheduled_from_id`), cancellation with mandatory reason, completion with private CI report upload, and post-commit `WorkflowSynchronized` broadcast.
