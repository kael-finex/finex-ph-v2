# Mobile Gateway Security Verification

- Pairing codes are stored as SHA-256 hashes, expire after five minutes, and are consumed transactionally.
- An active device with an existing token cannot be silently re-paired.
- Device tokens are stored only as hashes; the plaintext token is returned only at pairing.
- Header-token authentication supports the APK's `X-MG-Token` contract and optional `X-MG-Device-Id` binding.
- Device status, command polling, acknowledgements, SMS sync, call sync and deregistration require an active device token.
- Wrong-device headers return HTTP 403; missing credentials return HTTP 401.
- Pairing registration is rate limited (`10` requests per minute).
- SMS and call provider event IDs are idempotent, preventing duplicate communication records.
- Deregistration and revocation clear the token hash in a database transaction and write audit events.
- The compatibility `ping` endpoint is read-only and contains no credentials or internal configuration.

No authorization is granted to non-Developer users for pairing-code administration. No secrets, real borrower records or device credentials are included in this report.
