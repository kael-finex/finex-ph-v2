---
title: Security Principles
tags: [finex, security]
status: confirmed
---

# Security Principles

## Confirmed Requirements
- **Multi-layer security:** Defense-in-depth across network, transport, application, authorization, and data layers.
- **Backend authorization:** All authorization checks must be enforced server-side.
- **No hardcoded secrets or identities:** Never hardcode credentials, API keys, or employee names.
- **Workflow integrity:** Never bypass configured approval gates.
- **Audit trails:** Maintain comprehensive, immutable audit logs for security and financial events.
- **Financial integrity:** Use database transactions and idempotency guards to prevent duplicate financial transactions.
- **AI & indexing hygiene:** Never expose confidential borrower data to external AI services; never index secrets, credentials, or production financial records in Git or Graphify.
- **Local service hardening:** Keep MySQL/MariaDB and Redis bound to `127.0.0.1` and never disable Windows Defender or Firewall.

## Related
- [[Home]]
- [[RBAC Principles]]
- [[Risk Register]]
- [[Coding Standards]]
