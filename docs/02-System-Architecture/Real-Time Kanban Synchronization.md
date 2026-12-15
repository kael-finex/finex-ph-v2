---
doc_id: DOC-P3-RTK-001
title: Real-Time Kanban Synchronization
tags: [finex, kanban, reverb, realtime]
status: proposed
version: 1.0
---

# Real-Time Kanban Synchronization

- **Transport:** Laravel Reverb + Laravel Echo + Redis (`ShouldBroadcastAfterCommit`).
- **Synchronized Events:** `RecordCreated`, `RecordUpdated`, `WorkflowStageChanged`, `TaskAssigned`, `ApprovalCompleted`, `DocumentReviewed`, `SlaStatusChanged`, `NotificationReceived`.
- **Security & Consistency:**
  - Private channels only (`departments.{id}`, `users.{id}`, `records.{type}.{uuid}`).
  - Minimal payloads (`{ uuid, event_type, stage_code, updated_at }`) — **no borrower PII or amounts in WebSocket frames**.
  - Clients re-fetch authorized card/record data from Laravel backend; handles stale versions (ETag/`updated_at` concurrency check), duplicate events, reconnection, permission changes, and account suspension disconnects.

## Related
- [[WebSocket Architecture]]
- [[Kanban Security Requirements]]
