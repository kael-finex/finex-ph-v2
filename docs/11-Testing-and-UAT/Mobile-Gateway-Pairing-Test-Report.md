# Mobile Gateway Pairing Test Report

## Isolated automated evidence

`tests/Feature/MobileGatewayCompatibilityTest.php` verifies:

- Developer-generated pairing payload uses the configured public base URL without a trailing slash.
- `GET /api/method/ping` is non-mutating and returns a safe `message.status=ok` response.
- Frappe-shaped registration returns a device token and consumes the pairing request once.
- Pairing replay is rejected with HTTP 422.
- Heartbeat accepts the APK's `X-MG-Token` and `X-MG-Device-Id` headers.
- A mismatched device identity is rejected with HTTP 403.
- Device status reports the authenticated device online after heartbeat.
- Frappe-shaped SMS and call batches persist through the canonical services and duplicate provider events are ignored.
- Deregistration revokes the token and subsequent heartbeat is rejected.
- Missing device authentication is rejected with HTTP 401.

Command used:

```text
$env:APP_KEY='base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA='; php artisan test tests/Feature/MobileGatewayCompatibilityTest.php
```

Result: **2 tests, 2 passed, 25 assertions** (isolated SQLite test database).

This is server-side compatibility evidence only. No physical Android device was available, so actual APK pairing, heartbeat scheduling and SMS/call permission behavior remain untested.
