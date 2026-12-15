---
doc_id: DOC-TEST-SEC-001
title: Security Test Requirements
tags: [finex, phase-1, testing, security]
status: proposed
version: 1.0
---

# Security Test Requirements

- **Authorization & SoD:** Verify deny-by-default RBAC, department/record/field/document scoping, and self-approval blocks (`SOD-0001`–`SOD-0005`).
- **Financial Concurrency:** Test concurrent disbursement/payment submissions with identical idempotency keys.
- **Private Storage & WebSockets:** Verify unauthorized users cannot download private documents or subscribe to private Reverb channels.

## Related
- [[Security Requirements Matrix]]
- [[Segregation of Duties]]
