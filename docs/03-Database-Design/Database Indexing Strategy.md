---
doc_id: DOC-P2-DB-IDX
title: Database Indexing Strategy
tags: [finex, phase-2, database, indexing]
status: proposed
version: 1.0
---

# Database Indexing Strategy

- **Foreign Keys:** Every `*_id` foreign key is indexed for join and `RESTRICT` integrity performance.
- **Unique Guardrails:** `UQ(idempotency_key)` on `disbursements`, `payments`, `extension_fees`; `UQ(deposit_request_id, signer_id)` on `deposit_request_approvals`; `UQ(committee_meeting_id, loan_application_id)` on `committee_decisions`; `UQ(uuid)` on all externally referenced tables.
- **Composite Operational Indexes:**
  - `(status, current_phase)` on `loan_applications` for CAD & Management dashboards.
  - `(scheduled_deposit_date, status)` on `cheques` for AR Projection cycle generation.
  - `(assigned_user_id, status)` and `(due_at, status)` on `workflow_tasks` for Task Inbox & TAT SLA monitors.
  - `(track, status)` and `(first_bounce_at)` on `collection_cases` for 48h Track B & 30-day Legal endorsement queries.
  - `(auditable_type, auditable_id)` and `(actor_id, created_at)` on `audit_logs`.

## Related
- [[Database Schema Specification]]
- [[Proposed Physical Data Model]]
