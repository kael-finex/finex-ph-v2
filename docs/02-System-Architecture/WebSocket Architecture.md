---
doc_id: DOC-P2-WS-001
title: WebSocket Architecture
tags: [finex, phase-2, architecture, websocket, reverb]
status: proposed
version: 1.0
---

# WebSocket Architecture (Laravel Reverb + Laravel Echo)

- **Server & Client:** Laravel Reverb (`:8080` local dev behind Apache/TLS proxy in non-local) + Laravel Echo.
- **Private Channel Topology:**
  - `private-user.{userId}`: Personal task assignments and mentions.
  - `private-department.{departmentId}`: Department queue updates (e.g., CAD intake, Finance pending disbursements).
  - `private-application.{applicationUuid}`: Authorized workflow step updates only for users passing `LoanApplicationPolicy::view`.
- **Security & Payload Rules:**
  - Every channel authorized server-side in `routes/channels.php` using `User` roles, department membership, and record policies.
  - **Post-Commit Only:** Dispatch via `ShouldBroadcastAfterCommit` so clients never receive events for rolled-back transactions.
  - **Minimal Payloads:** Include only `{ entity_uuid, event_type, step_code, timestamp }`. **Never broadcast PII, borrower names, amounts, or document URLs.**

## Related
- [[WebSocket Security Requirements]]
- [[Queue Architecture]]
- [[Event Register]]
