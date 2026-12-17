# Mobile Gateway Controlled-Integration Readiness

**Date:** 2026-12-17  
**Candidate branch:** `codex/mobile-gateway-controlled-integration`  
**Candidate base:** `162adc30bacb94728660fe485ccf1bc52ef00da2`  
**Shared application:** `C:\Users\it\Documents\Sites\Finex` (`feature/accounting-financial-management-executive-intelligence`, `9e76e20700998900225e56ad7c9097ab9c249c1b`)  

## Decision

**Controlled-integration checkpoint: READY FOR OPERATOR REVIEW; NOT DEPLOYED.**

The candidate contains the previously completed legacy Android/Frappe compatibility routes and Developer-only security notification filtering. It does not change the shared checkout, shared database, Apache configuration, Cloudflare tunnel, CRM worktree, or lending worktree. Physical pairing, SMS, and call acceptance remain **not tested** because no authorized operator/device session was available.

## Evidence

- Full isolated PHPUnit: **172 tests, 161 passed, 11 skipped, 1,215 assertions**.
- Mobile/security/communications/infrastructure focused suite: **22 tests, 22 passed, 154 assertions**.
- TypeScript: `npm run types:check` passed.
- Vite production build: `npm run build` passed.
- Targeted Pint for mobile/security files: passed.
- npm audit: **0 vulnerabilities**.
- Composer audit after lock reconciliation: **no security vulnerability advisories found**.
- Candidate route inventory contains 9 Frappe compatibility routes and 6 canonical `/api/v1/mobile/*` routes.

The first test invocation without an environment key produced 10 setup errors; it was rerun with a process-scoped synthetic `APP_KEY` and passed. No `.env` was created and no credentials were used.

## Scope preserved

- Legacy paths delegate to `MobileGatewayApiController`; no second mobile backend was introduced.
- Pairing codes are hashed, five-minute, single-use, atomic, and rate-limited; device tokens are hashed and device-bound.
- Security notifications preserve audit records, expose actionable system security alerts only to the canonical Developer role, and retain personal account-security warnings.
- Existing communication ownership behavior and the paused CRM changes were not modified.

## Approval boundary

An authorized operator must approve a deployment/restart and provide a company-controlled Android test device before any physical pairing or live SMS/call test. Until then, do not redirect the tunnel or claim the APK is paired.
