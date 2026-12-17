# Contact Hub Mobile Gateway — 404 Root Cause Report

**Date:** 2026-12-17
**Isolated revision:** `codex/mobile-notification-repair` (based on `9e76e20`)

## Finding

The existing Android debug APK is a Frappe-era client. Its embedded Retrofit contract requests paths under `/api/method/contact_hub.mobile_gateway.*` and `/api/method/ping`. The Laravel application exposed only `/api/v1/mobile/*` routes. A request to the public Cloudflare origin confirmed the mismatch:

| Request | Observed result before this isolated repair |
| --- | --- |
| `GET /api/method/contact_hub.mobile_gateway.register_device` | `404` (legacy path was absent) |
| `GET /api/method/ping` | `404` (legacy path was absent) |
| `GET /api/v1/mobile/pair` | `405` (Laravel route existed but requires POST) |
| `GET /api/v1/mobile/heartbeat` | `405` (Laravel route existed but requires POST) |

The tunnel was reachable; this was an application route-contract mismatch, not a DNS or TLS failure. No credentials or borrower data were used.

## Correction

The isolated Laravel revision adds Frappe-shaped compatibility routes that delegate to the canonical token-scoped Laravel controller. The original `/api/v1/mobile/*` contract remains unchanged. The compatibility layer does not create a second device or communication domain.

The APK source project was not found in the available workspace. Only `C:\Users\it\Desktop\contact-hub-mobile-gateway-debug.apk` was available for static contract inspection, so no Android source or APK rebuild is claimed.

## Boundary

The public tunnel points at the shared running application, not this isolated worktree. Therefore the new compatibility routes are not claimed live on the tunnel until an authorized deployment/restart occurs.
