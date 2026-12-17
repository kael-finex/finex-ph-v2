# Security Notification Regression Report

**Candidate base:** `162adc30bacb94728660fe485ccf1bc52ef00da2`

## Verified behavior

- Routine successful login/logout events remain audit-only.
- System-wide high/critical security events are actionable only in the canonical Developer feed.
- Personal account-security warnings remain visible to the affected user.
- Raw unrestricted notification payloads are not passed by the notification controller.
- Feed API, unread count, mark-read, mark-all-read, cache invalidation, and private Reverb update paths remain covered by the existing notification/communications tests.
- Security event logs remain durable; filtering does not delete audit history.

## Automated evidence

`tests/Feature/SecurityNotificationFilteringTest.php`, `tests/Feature/CommunicationsAndNotificationStabilizationTest.php`, and `tests/Feature/Infrastructure/` passed in the focused run: **22/22 tests, 154 assertions**. The full suite passed **172 tests (161 passed, 11 skipped), 1,215 assertions**.

No real employee, borrower, token, or security-event payload was sent to an external service.

## Not claimed

No two-browser Reverb session was run against the shared app in this controlled candidate, and no public deployment was performed. A physical Android notification test is therefore still pending operator approval.
