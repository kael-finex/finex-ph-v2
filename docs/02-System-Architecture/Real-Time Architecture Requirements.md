---
doc_id: DOC-ARCH-RT-001
title: Real-Time Architecture Requirements
tags: [finex, phase-1, architecture, realtime, reverb]
status: proposed
version: 1.0
---

# Real-Time Architecture Requirements

- **Stack:** Laravel Reverb + Laravel Echo + Redis (`Predis` initial client) + standard Laravel queue workers on Windows dev (Laravel Horizon on compatible Linux in production/WSL2).
- **Source of Truth:** MariaDB/MySQL relational database remains the authoritative financial and workflow state; WebSocket events are notifications only.
- **Idempotency:** All scheduled jobs (reminders, AR cycles, extension lapses, SLA checks) must be idempotent.
- **Security:** Authenticated private channels, department/record scoping, minimal payloads, no confidential documents in broadcasts.

## Related
- [[WebSocket Security Requirements]]
- [[Notification Matrix]]
- [[Phase 1 Architecture Decisions]]
