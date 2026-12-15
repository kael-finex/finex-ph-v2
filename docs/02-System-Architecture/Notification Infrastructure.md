---
doc_id: DOC-P3-NOTIF-001
title: Notification Infrastructure
tags: [finex, phase-3, notifications]
status: active
version: 1.0
---

# Notification Infrastructure

- **Table:** `notifications` (UUID primary key, polymorphic `notifiable`).
- **Class:** `App\Notifications\SystemSecurityNotification` (`ShouldQueue` on `notifications` queue, `afterCommit()`, channels `['database', 'broadcast']`).
- **UI & Endpoints:** `/notifications` (`NotificationController@index`), mark-read (`POST /notifications/{id}/read`), mark-all-read (`POST /notifications/read-all`), and live unread count in header.

## Related
- [[Reverb Configuration]]
- [[Queue Worker Configuration]]
