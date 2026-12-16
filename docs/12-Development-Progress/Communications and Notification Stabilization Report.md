# Communications and Notification Stabilization Report

**Date:** 2026-12-16  
**Branch:** `feature/accounting-financial-management-executive-intelligence`  
**Baseline:** `c878dadaa20dd84aa40ecc629a7d3af0ae51bef2`

---

## 1. Architecture & Specification Summary

### Microsoft OAuth2 Email Integration (`544d62c`)
- **Supported Accounts:** Personal Outlook.com (`consumers`), multi-tenant (`common` / `organizations`), and specific Microsoft 365 tenant UUIDs.
- **Security Controls:** PKCE (`S256`), 64-char `state` + `binding` SHA-256 hash verification, session-bound `actor_id`/`setting_id` and 10-minute expiry (`MicrosoftMailConnectionController`), encrypted client secret & OAuth tokens in `IntegrationSetting::encrypted_config`, `Cache::lock` token refresh (`MicrosoftMailOAuth::accessToken`), XOAUTH2 for SMTP (`EsmtpTransport`) and IMAP (`AUTHENTICATE XOAUTH2`), and token redaction from Inertia props and logs.

### Contact-Centric Inbox & Email/Mobile Gateway
- **Canonical Workspace:** `Contacts` (`/lending/clients`, `/lending/clients/{id}`) via `Contact360Workspace.tsx`. Standalone `Conversations` sidebar entry remains removed.
- **Email Capabilities (`ConversationsController@send`, `ImapInboxSyncService`):**
  - Compose, Reply, Reply All, Forward with `In-Reply-To` / `References` threading and `email_message_id`.
  - Validated `cc` and `bcc` lists, up to 5 file attachments (`10 MB` max each) stored privately under `storage/app/private/communications/{conversation_id}`.
  - SMTP server acceptance is recorded with explicit `delivery_note` (`Accepted by SMTP server (recipient delivery not independently confirmed)`).
  - Inbound IMAP sync (`POST /conversations/sync-email`) matches sender email to `Conversation` / `Lead`, prevents duplicates via `provider_event_id`, and dispatches real-time notifications.
- **Mobile Gateway (`MobileGatewayApiController`):** Preserved pairing (`DevicePairingRequest`), heartbeat, command polling/expiration, acknowledgment, and inbound SMS/call logging. Physical SIM/Android hardware requires physical device testing (marked `ENVIRONMENT BLOCKED` / `NOT TESTED` for live SIM).
- **Contact Deletion Protection (`ClientController@destroy`):** Blocks deletion if client has loan applications, converted leads, conversations, or documents.

### Notification Authorization, Durable Read-State & Real-Time
- **Canonical Policy Scoping (`RoleNotificationFeedService`):**
  - `Developer`: Restricted to `SecurityEvent` / `DatabaseNotification` alerts; does **not** automatically receive confidential Lead, Opportunity, Investigation, or Client Message notifications.
  - `Chief Executive Officer` / `Chief Operating Officer`: Organization-wide authorized business notifications.
  - `Sales Manager` / `Client Relations Officer` / `User`: Scoped to authorized/assigned Lead, Opportunity, and Client records (`LoanApplicationPolicy`, `ClientPolicy`).
  - `Credit Assessment Department` / `Credit Investigator`: Scoped to authorized assessment and assigned investigation records.
  - `Human Resources`: Scoped to `awaiting_insurance` and assigned `insuranceRecords`.
- **Durable Read-State (`2026_12_16_180000_create_notification_read_states_tables`):**
  - `notification_read_states` (`user_id`, `seen_at`) and `notification_item_reads` (`user_id`, `item_key`, `read_at`) persist read state in MariaDB/MySQL across logouts, sessions, and Redis/cache flushes.
  - `POST /notifications/items/read` marks individual aggregated items read; `POST /notifications/read-all` atomically updates `seen_at` so items arriving afterward remain unread.
- **Real-Time & Performance:**
  - `NotificationFeedUpdated` (`ShouldBroadcastNow`) broadcasts minimal non-confidential payloads on `PrivateChannel('users.{userId}')` via `DB::afterCommit(...)`.
  - Per-user 30s cache (`notifications:feed:{userId}:{limit}`) shared between `getFeed()` and `getUnreadCount()`, yielding **0 DB queries** on cached Inertia navigations and `< 25` bounded queries on cold feed build.

### Dedicated Investigations Workspace
- Added `LendingWorkspaceController@investigations` (`GET /lending/investigations`) and `resources/js/pages/lending/investigations.tsx`, updating `EnterpriseAuthorizationService` so **Investigations** opens its own workspace instead of `/opportunities?stage=scheduled`.

---

## 2. Acceptance Matrix

| Requirement Area | Status | Notes / Evidence |
|---|---|---|
| Microsoft OAuth2 (PKCE, state, refresh, XOAUTH2, disconnect) | **PASS** | `MicrosoftMailOAuthTest`, `EmailIntegrationSettingsTest`, `EmailConnectionTesterTest` (28/28 passed). |
| Contact Inbox Email (CC/BCC, attachments, threading, IMAP dedup) | **PASS** | `CommunicationsAndNotificationStabilizationTest` (SMTP live send/IMAP live mailbox not exercised without external credentials). |
| Mobile Gateway Server API (pairing, heartbeat, commands, ack) | **PASS** | Server-side API preserved; physical SIM/Android hardware **NOT TESTED**. |
| Contact-Centric Architecture & Deletion Protection | **PASS** | Verified in `CommunicationsAndNotificationStabilizationTest` & Playwright. |
| Notification Authorization & Developer Isolation | **PASS** | Verified across roles in `CommunicationsAndNotificationStabilizationTest` & Playwright. |
| Durable Per-User Notification Read-State | **PASS** | Survives `Cache::flush()`; verified in `CommunicationsAndNotificationStabilizationTest`. |
| Real-Time WebSocket (`NotificationFeedUpdated` on `users.{id}`) | **PARTIAL** | Event & Echo listener implemented and tested with `Event::fake()`; live dual-browser Reverb frame test not re-run in this pass. |
| Feed Query Performance (bounded + cached) | **PASS** | Cold feed `< 25` queries, warm `getUnreadCount` `0` queries. |
| Dedicated Investigations Workspace (`/lending/investigations`) | **PASS** | Verified via PHPUnit (`200` authorized / `403` unauthorized) & Playwright. |

---

*Linked Notes:* [[Home]] · [[Email Integration Configuration]]
