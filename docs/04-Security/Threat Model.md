---
doc_id: DOC-SEC-THR-001
title: Threat Model
tags: [finex, phase-1, security, threat-model]
status: proposed
version: 1.0
---

# Threat Model (Preliminary)

| Threat | Target | Mitigation |
|---|---|---|
| **IDOR / Horizontal Privilege Escalation** | Loan files, CI reports, PDCs | Backend record-level Policies & department scoping (`SEC-0004`) |
| **Self-Approval / Fraud** | CRECOM, Disbursement, Deposit Request, Extension | Segregation of duties & maker-checker (`SEC-0006`) |
| **Duplicate Disbursement / Payment** | Disbursement (`STEP-0027`), Fee/Payment | DB transactions + idempotency keys (`SEC-0006`) |
| **PII / Document Leakage** | Geo-tagged photos, credit reports, WebSockets | Private storage, authorized downloads, minimal WS payloads (`SEC-0007`, `SEC-0008`) |
| **Unapproved Gate Bypass** | Endorsement Pack, AML, Compliance, Client `APPROVED` | Backend workflow engine state machine (`Workflow Engine Requirements`) |

## Related
- [[Preliminary Security Requirements]]
- [[Segregation of Duties]]
