---
doc_id: DOC-WF-CA-GATE
title: Credit Assessment Approval Gates
tags: [finex, phase-1, gates, bp-001]
status: active
version: 1.0
---

# Credit Assessment Approval Gates (BP-001)

| Gate ID | Step | Gate Name | Enforced Condition | Failure / Rejection Path |
|---|---|---|---|---|
| GATE-CA-01 | `STEP-0003` | Endorsement Completeness Gate | Endorsement Pack must be 100% complete before processing costs are incurred | Return incomplete file to CRO |
| GATE-CA-02 | `STEP-0009` | AML / PEP / Sanctions Gate | Screening must be completed before any credit decision | Block Step 16; escalate compliance findings |
| GATE-CA-03 | `STEP-0015` | Compliance Certification Gate | Compliance File Review Certification required before CRECOM | Block Step 16 until certified |
| GATE-CA-04 | `STEP-0016` | CRECOM Readiness & Decision Gate | Complete file ready by Tuesday for Wednesday weekly meeting | Defer to next Wednesday meeting |
| GATE-CA-05 | `STEP-0022` | Client Written Acceptance Gate | Client must reply `APPROVED` in writing to NOA/LCPS/TILA email | Block Step 23 loan document preparation |
| GATE-CA-06 | `STEP-0027` | Disbursement Authorization Gate | Funding Closing Form + Insurance Policy + `SK` authorization *(proposed: maker-checker)* | Block disbursement |

## Related
- [[Credit Assessment Overview]]
- [[Credit Assessment Workflow Matrix]]
- [[Exception Handling Matrix]]
