# Cloudflare Tunnel Verification

**Date:** 2026-12-17

The local Cloudflare process was inspected read-only:

- Executable: `C:\Users\it\AppData\Local\envkit\tools\cloudflared\cloudflared.exe`
- Config: `C:\Users\it\AppData\Local\envkit\generated\cloudflared-quick-tunnel.yml`
- Origin: `https://127.0.0.1:443`
- Origin name: `finex.test`
- Readiness endpoint: `http://127.0.0.1:20241/ready` returned HTTP 200 with one ready connection.
- Public hostname observed during diagnosis: `evolution-comedy-improvement-ryan.trycloudflare.com`.

Quick-tunnel hostnames are temporary. The hostname must be re-verified before a device is paired. Do not place a temporary hostname in source code. Set `FINEX_MOBILE_GATEWAY_BASE_URL` in the target environment, or use the configured `APP_URL` fallback, and generate a fresh five-minute pairing code.

The pre-repair public requests demonstrated the route mismatch documented in `Mobile-Gateway-404-Root-Cause-Report.md`. Because this isolated worktree was not deployed to the shared tunnel, no post-repair public endpoint result is asserted.
