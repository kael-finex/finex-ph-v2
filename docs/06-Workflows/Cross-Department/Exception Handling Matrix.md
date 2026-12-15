---
doc_id: DOC-WF-XD-EXC
title: Exception Handling Matrix
tags: [finex, phase-1, exceptions]
status: active
version: 1.0
---

# Exception Handling Matrix

| Exception Condition | Process / Step | System / Process Handling | Verification |
|---|---|---|---|
| Incomplete Endorsement Pack | `BP-001 STEP-0003` | Return file to CRO; block processing costs | SOURCE-EXTRACTED |
| Applicant outside Metro Manila | `BP-001 STEP-0011` | Schedule Virtual CI & inform CRO | SOURCE-EXTRACTED |
| Missed Tuesday CRECOM cutoff | `BP-001 STEP-0016` | Defer to next Wednesday Credit Committee | SOURCE-EXTRACTED |
| Client does not reply `APPROVED` | `BP-001 STEP-0022` | Hold; do not prepare loan documents | SOURCE-EXTRACTED |
| Late / Restructured / >PSM Extension | `BP-003 STEP-0045` | Reject request; no extension fee generated | SOURCE-EXTRACTED |
| Declined Extension Request | `BP-003 STEP-0046` | Decline within 24h; zero extension fee | SOURCE-EXTRACTED |
| Unpaid Extension Fee at -5d | `BP-003 STEP-0048` | Request lapses; original cheque deposit proceeds | SOURCE-EXTRACTED |
| Returned / Bounced Cheque | `BP-002 STEP-0043` | Enter `BP-004`; mandatory Notice of Dishonor | SOURCE-EXTRACTED |
| Partial Payment (Track A/B) | `BP-004` | Returns to normal cycle only with agreed schedule | SOURCE-EXTRACTED |
| No Contact / 48h Post-Bounce | `BP-004 STEP-0057` | Open Track B (Field Visit / LBC Demand) | SOURCE-EXTRACTED |
| 2nd Bounced Cheque | `BP-004 STEP-0060` | Notify Legal; Collections retains ownership | SOURCE-EXTRACTED |
| 30 Days No Progress | `BP-004 STEP-0062` | Formal Legal endorsement | SOURCE-EXTRACTED |

## Related
- [[Workflow Dependency Matrix]]
- [[Credit Assessment Approval Gates]]
- [[Bounced Cheque Process]]
