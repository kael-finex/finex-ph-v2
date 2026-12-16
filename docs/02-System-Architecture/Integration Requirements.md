---
doc_id: DOC-ARCH-INT-001
title: Integration Requirements
tags: [finex, phase-1, integrations]
status: pending_verification
version: 1.0
---

# Integration Requirements

| Integration Area | Source Reference | Status | Open Question |
|---|---|---|---|
| Credit Bureaus (CRIF, CIC, NFIS, BAP, LoanDex) | `BP-001 STEP-0006` | PENDING VERIFICATION | `Q-0004`, `Q-0005` |
| Insurance Brokers / Providers | `BP-001 STEP-0005`,`0017`,`0025` | PENDING VERIFICATION | `Q-0021`, `Q-0022` |
| Email Delivery (NOA/LCPS/TILA, Reminders, Extensions) | `BP-001 STEP-0022`, `BP-002 STEP-0037`, `BP-003 E4/E7` | PROPOSED / SOURCE | `Q-0023`, `Q-0065` |
| Messaging (Approved Viber / WhatsApp) | `BP-002 STEP-0038` | PENDING VERIFICATION | Approved API integration only |
| Regulatory Reporting (AMLA, CIC, DST) | `BP-001 STEP-0033`–`0034` | PENDING VERIFICATION | `Q-0054`–`Q-0057` |

## Related
- [[Email Integration Configuration]] — implemented SMTP/IMAP configuration, encrypted credential retention, read-only connection tests, and explicit OAuth/synchronization limitations.
- [[Open Questions Register]]
- [[Regulatory Requirements Register]]
