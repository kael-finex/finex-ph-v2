# Security Notification Filtering and Noise Reduction

**Package revisions:** filtering `550e6dc`; gateway `dee02a4`; real-time cache invalidation is included in the final branch HEAD.

## Implemented policy

- Routine login success, logout, password-reset, MFA enrollment/verification and isolated failed-login events remain in the append-only security/audit history and do not appear in the bell or notification center.
- High and critical security events are surfaced only to users with the canonical `Developer` role. CEO, COO and other operational roles do not receive technical security feed items.
- Failed-login events are grouped by event type, actor/anonymous identity, source IP and time window; an alert is emitted only after the configured threshold (`FINEX_SECURITY_FAILED_LOGIN_THRESHOLD`, default 5, minimum 2).
- Incident IDs in event metadata provide an explicit grouping key when available.
- The same filtered feed is used by the notification bell, notification center, unread count and `/notifications/feed` endpoint. Raw unfiltered notification pagination is no longer exposed by the center controller.
- Actionable security incidents invalidate Developer feed caches and broadcast a minimal `notification.feed.updated` event. Routine events do not broadcast notification noise.

## Evidence

`tests/Feature/SecurityNotificationFilteringTest.php` covers audit-only routine events, Developer-only high-risk visibility, threshold grouping and the API boundary. The focused run passed **4 tests / 4 passed / 19 assertions** before the real-time cache invalidation extension; the combined post-extension run passed **15 tests / 15 passed / 74 assertions** across security, communications and infrastructure notification suites.

No borrower records, credentials or security secrets are included in the feed payload. Source IP is shown only inside the Developer-authorized technical feed.
