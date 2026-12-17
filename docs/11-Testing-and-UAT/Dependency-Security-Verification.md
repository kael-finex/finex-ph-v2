# Dependency Security Verification

**Date:** 2026-12-17  
**Candidate:** `codex/mobile-gateway-controlled-integration`

## Reconciliation

The mobile baseline had older locked packages than the protected lending correction at `ca577b14ce55f80d1f166aaef54379a7afd3badd`. The candidate was updated forward, never downgraded:

| Package | Candidate version | Protected lending correction |
| --- | --- | --- |
| `guzzlehttp/guzzle` | `8.8.1` | `8.8.1` |
| `guzzlehttp/psr7` | `3.7.0` | compatible transitive update |
| `symfony/error-handler` | `v8.2.2` | `v8.2.2` |
| `symfony/http-foundation` | `v8.2.2` | `v8.2.2` |
| `symfony/serializer` | `v8.2.2` | `v8.2.2` |
| other Symfony 8.2 components | `v8.2.2` where available | forward-compatible security update |

No unrelated major dependency upgrade was introduced.

## Audit results

- `composer audit --format=json`: **no security vulnerability advisories found**.
- `npm audit --audit-level=high`: **0 vulnerabilities**.
- The earlier audit against Guzzle `8.7.0`/Symfony `8.2.1` was not accepted; the lock was repaired before candidate verification.
