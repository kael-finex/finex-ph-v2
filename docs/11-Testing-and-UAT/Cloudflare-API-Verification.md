# Cloudflare and API Verification

**Date:** 2026-12-17

## Shared tunnel observed (read-only)

- Active process: `cloudflared.exe` PID `11076`.
- Origin command: `https://127.0.0.1:443`, origin server name `finex.test`, `--no-tls-verify`.
- Current temporary hostname observed in EnvKit/Apache configuration: `evolution-comedy-improvement-ryan.trycloudflare.com`.
- Readiness endpoint: `http://127.0.0.1:20241/ready` returned HTTP 200 with `readyConnections: 1`.
- Shared source revision remains `9e76e20`; the candidate is **not** the tunnel origin.

## Public pre-integration observations

Requests were sent without credentials and without borrower data:

| Request | Shared application result | Interpretation |
| --- | ---: | --- |
| `GET /api/method/ping` | 404 | Legacy compatibility route is absent from shared revision. |
| `POST /api/method/ping` | 404 | Same route absence. |
| `GET/POST /api/method/contact_hub.mobile_gateway.register_device` | 404 | Legacy registration route is absent from shared revision. |
| `GET /api/v1/mobile/pair` | 405 | Canonical route exists but requires POST. |
| `POST /api/v1/mobile/pair` | 419 | Shared request reached Laravel CSRF handling without the pairing contract; this is not candidate evidence. |

These results are intentionally **pre-integration**. No post-repair public success is claimed because deploying the candidate was prohibited.

## Candidate route evidence

On the isolated candidate, `php artisan route:list --path=api/method` reports:

- `GET|POST|HEAD api/method/ping`
- POST register, heartbeat, poll, acknowledge, status, deregister, SMS sync, and call sync compatibility routes.

`php artisan route:list --path=api/v1/mobile` reports the six canonical token-scoped routes. Feature tests exercise JSON envelopes, header forwarding, authentication failures, idempotency, and revocation.

## Operator verification after approval

1. Verify the intended public hostname and Apache virtual host before entering it in FINEX Mobile Gateway settings.
2. Use `GET /api/method/ping` and require a JSON `message.status=ok` response.
3. Use a fresh pairing code and POST only to the registration endpoint.
4. Verify authorization headers are preserved through Cloudflare and that missing/wrong credentials produce JSON 401/403, not a login HTML page.
5. Record any 404/419/422/429/500 response using the diagnostic procedure in the physical-device checklist.

`FINEX_MOBILE_GATEWAY_BASE_URL` is configuration-driven; no temporary Quick Tunnel URL was hardcoded in source.
