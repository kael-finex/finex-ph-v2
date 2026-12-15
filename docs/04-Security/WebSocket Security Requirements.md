---
doc_id: DOC-SEC-WS-001
title: WebSocket Security Requirements
tags: [finex, phase-1, security, websocket]
status: proposed
version: 1.0
---

# WebSocket Security Requirements

- Use **authenticated private/presence channels** in Laravel Reverb with backend channel authorization (`routes/channels.php`).
- Scope broadcasts by user, department, and record permission.
- Keep payloads minimal (IDs/event types only); **never** broadcast confidential financial statements, PII, or document contents over WebSockets.
- Enforce origin validation, rate limiting, and session revocation disconnects.

## Related
- [[Real-Time Architecture Requirements]]
- [[Preliminary Security Requirements]]
