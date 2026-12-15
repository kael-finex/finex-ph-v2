---
doc_id: DOC-P3-ACT-001
title: Activity Scheduling Architecture
tags: [finex, activities, collaboration]
status: proposed
version: 1.0
---

# Activity Scheduling Architecture

- **Purpose:** Schedule follow-ups (CI visits, client calls, document chases, field visits, LBC dispatches, committee readiness) on any workflow record via `record_activities`.
- **Attributes:** `activity_type`, `summary`, `due_at`, `assigned_to`, `status` (`planned`, `done`, `cancelled`, `overdue`), `completed_at`, `outcome_notes`.
- **Inbox Integration:** Feeds the user's global **Activity Inbox** with overdue/today/upcoming indicators and SLA countdowns.

## Related
- [[Chatter and Collaboration Architecture]]
- [[Universal View Architecture]]
