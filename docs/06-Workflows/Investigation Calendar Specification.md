# Investigation Calendar Specification

**Component:** `resources/js/pages/workflows/activities/index.tsx` (FullCalendar v7 React `@fullcalendar/react`)  
**Controllers:** `CollaborationController::activitiesIndex`, `CreditAssessmentController` (`scheduleInvestigation`, `rescheduleInvestigation`, `cancelInvestigation`, `completeInvestigation`), `SavedViewController::savePreference`  
**Service:** `InvestigationSchedulingService` (`lockForUpdate` investigator serialization, `HH:mm` validation, eligible active CI check, assignment-aware mutation)

## Views & Preferences
- **Default View:** `Month` (`dayGridMonth`), persisted per user via `UserViewPreference` (`module_key = 'investigation_calendar'`, `default_view` in `month|week|day|agenda`).
- **Views:** `Month` (`dayGridMonth`), `Week` (`timeGridWeek` hourly slots + `nowIndicator`), `Day` (`timeGridDay`), `Agenda` (`listWeek`).
- **Timezone:** `Asia/Manila` across backend `todayManila`, event timestamps, and `dateClick` / `select` / `eventDrop` handlers.

## Status Colors & Interactive Actions
- **Scheduled:** Teal (`#0D9F80`), **Completed:** Blue (`#2563EB`), **Rescheduled:** Amber (`#D97706`), **Cancelled:** Red (`#DC2626`).
- **Interactive Scheduling:** Clicking an empty date/time slot opens the Schedule modal pre-filled with that `Asia/Manila` date and time.
- **Appointment Details & Drag-and-Drop:** Clicking an event opens details + authorized `Reschedule`, `Cancel`, and `Complete` (+ CI report upload) actions; dragging/resizing `scheduled` events calls `rescheduleInvestigation` and reverts on backend rejection.


## Phase 8.3.2 implementation update (2026-12-16)

Current security/concurrency/timezone rules and evidence are in [[Phase 8.3.2 Calendar Authorization and Timezone Report]] and [[Phase 8.3.2 MariaDB Concurrency Verification]]. No assignment may manufacture visibility. Non-clean documents do not establish evidence. Overlap and state refusals must preserve persisted state and revert the browser event.
