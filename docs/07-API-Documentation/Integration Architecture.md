---
doc_id: DOC-P2-INT-001
title: Integration Architecture
tags: [finex, phase-2, integrations]
status: proposed
version: 1.0
---

# Integration Architecture

All external integrations sit behind explicit domain adapter interfaces in `app/Domain/` with no assumed live APIs and no unofficial messaging tools.

| Integration | Channel / Provider | Feasibility & Approval Status | Boundary & Controls |
|---|---|---|---|
| **Email** | SMTP / Laravel Mailer | Available (config pending) | Queued idempotent jobs; configurable CCs (`STEP-0022`); delivery logging |
| **SMS / Viber / WhatsApp** | Approved Business APIs only | `PENDING VERIFICATION` | No unofficial scraping/automation (`BP-002 STEP-0038`) |
| **Credit Bureaus** | CRIF, CIC, NFIS, BAP, LoanDex | `Q-0004` Architecture blocker | Manual PDF/report upload fallback if APIs unavailable; strict PII access |
| **eKYC & Insurance** | External providers / brokers | `Q-0022` Architecture blocker | Status & evidence tracking first; optional webhook/API adapter later |
| **Banking / Disbursement** | Bank channels (`SK`) | `Q-0029` Implementation blocker | Manual proof/reference upload + maker-checker reconciliation initially |
| **Regulatory** | AMLA, CIC, DST | `Q-0054`–`Q-0057` Compliance validation | Structured export/filing tracking pending compliance sign-off |

## Related
- [[Integration Requirements]]
- [[Open Questions Register]]
- [[Domain Architecture]]
