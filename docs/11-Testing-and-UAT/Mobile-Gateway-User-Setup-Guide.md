# Contact Hub Mobile Gateway Setup

1. Confirm the current public HTTPS origin and set `FINEX_MOBILE_GATEWAY_BASE_URL` in the target application environment. Do not hardcode a temporary Cloudflare quick-tunnel hostname.
2. Sign in as the canonical **Developer** role and open **Administration → Integrations**.
3. Generate a pairing code for the intended device and business mobile number. The code is single-use and expires after five minutes.
4. In the existing Android APK, enter the public server URL and pairing code. The APK uses `POST /api/method/contact_hub.mobile_gateway.register_device` with `device_id`, `device_name`, `business_mobile_number`, `pairing_code`, and optional app/Android versions.
5. Use **Test Connection** first. It calls the read-only `/api/method/ping` endpoint.
6. After pairing, keep the returned device token private. The app sends it as `X-MG-Token` and sends its device ID as `X-MG-Device-Id`.
7. Revoke or deregister a device from the Developer integrations screen when it is lost or replaced.

No physical-device pairing has been performed as part of this isolated repair. A successful production or stakeholder UAT result requires an authorized deployment of the compatibility routes, a current public origin, and an actual device heartbeat.
