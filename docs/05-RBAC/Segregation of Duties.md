---
doc_id: DOC-RBAC-SOD-001
title: Segregation of Duties
tags: [finex, phase-1, rbac, sod, security]
status: active
version: 1.0
---

# Segregation of Duties (SoD)

| SoD Rule | Conflicting Duties | Enforcement |
|---|---|---|
| `SOD-0001` | Loan Origination (`CRO`) vs. Credit Analysis (`CAD`) vs. Credit Decision (`CRECOM`) | Same user cannot endorse, analyze, and approve the same application |
| `SOD-0002` | AML/Compliance Certification (`CCO`) vs. Credit Analysis (`CAD`) | Compliance sign-off must be independent of CAD underwriting |
| `SOD-0003` | Disbursement Request (`Finance Admin`) vs. Fund Disbursement (`SK`) | Maker-checker separation (`STEP-0021`/`0026` vs. `STEP-0027`) |
| `SOD-0004` | Check Deposit Request Preparer vs. Countersigner (`BP-002 STEP-0042`) | **Source-Mandatory:** Two distinct authorized users required |
| `SOD-0005` | Extension Screening (`Collections Accounting`) vs. Approval (`Finance Manager`) | Screening role cannot self-approve extensions (`BP-003 E2` vs. `E3`) |

## Related
- [[Maker-Checker Requirements]]
- [[Preliminary Permission Matrix]]
- [[Security Principles]]
