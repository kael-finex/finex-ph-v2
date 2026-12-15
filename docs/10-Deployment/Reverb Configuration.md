---
doc_id: DOC-P3-REV-001
title: Reverb Configuration
tags: [finex, phase-3, reverb, websockets]
status: active
version: 1.0
---

# Reverb Configuration

- **Package:** `laravel/reverb` `v1.15.0` + `laravel-echo` + `pusher-js`.
- **Binding & Origins:** `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8080`; `config/reverb.php` parses `REVERB_ALLOWED_ORIGINS` (no wildcard `*`).
- **Private Channels (`routes/channels.php`):** `users.{userId}`, `departments.{departmentId}`, `security.administrators`.
- **Continuous Auth Note:** Subscription authorization runs on subscribe; suspended/disabled users are blocked from new subscriptions, and `SecurityNotificationBroadcasted` carries minimal non-PII payloads (`event_type`, `timestamp`).

## Related
- [[WebSocket Architecture]]
- [[Notification Infrastructure]]
