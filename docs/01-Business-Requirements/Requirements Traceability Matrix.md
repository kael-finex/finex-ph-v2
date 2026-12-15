---
doc_id: DOC-REG-RTM-001
title: Requirements Traceability Matrix
tags: [finex, phase-1, traceability]
status: active
version: 1.0
---

# Requirements Traceability Matrix (RTM)

All source-extracted requirements trace directly to the Phase 1 secondary source descriptions (`BP-001`–`BP-004`).

| Req ID | Type | Source | Orig Step | Description | Role (Dept) | Rules | Proposed Module | Entities | Docs | Sec / Perms | AC | Status | Open Qs |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| `BR-0001` | BR | `BP-001` | 01–34 | End-to-end 34-step CAD lifecycle | CRO, CAD, CCO, CRECOM, Finance, Loan Doc (`DEPT-001`–`009`) | `RULE-0001`–`0010` | `MOD-07`, `MOD-10`, `MOD-37` | `Loan Application`, `Workflow Instance` | `DOC-0001`–`0023` | `SEC-0004`, `PERM-0001`–`0017` | `AC-0001`–`0006` | SOURCE-EXTRACTED | `Q-0001`–`0029` |
| `BR-0002` | BR | `BP-001` | Sec 3.2 | Separate Endorsement Pack & Completion Pack | CRO, Internal CAD (`DEPT-001`, `002`) | `RULE-0002`, `0003` | `MOD-08`, `MOD-09` | `Application Document`, `Document Type` | `DOC-0003`, `0004`, `0005` | `SEC-0007`, `PERM-0002`, `0006` | `AC-0001` | SOURCE-EXTRACTED | `Q-0001`, `Q-0002` |
| `BR-0003` | BR | `BP-001` | 03 | 100% Endorsement Pack gate before costs | Internal CAD (`DEPT-002`) | `RULE-0002` | `MOD-08`, `MOD-37` | `Document Review`, `Endorsement` | `DOC-0003`, `0006` | `SEC-0004`, `PERM-0006`, `0009` | `AC-0001` | SOURCE-EXTRACTED | `Q-0001` |
| `BR-0004` | BR | `BP-001` | 04, 32 | CRAM & physical file storage custody | Internal CAD, Loan Doc, DPO (`DEPT-002`, `003`, `009`) | — | `MOD-36` | `Physical File Location`, `Movement` | `DOC-0023` | `SEC-0007`, `PERM-0011` | — | SOURCE-EXTRACTED | `Q-0003` |
| `BR-0005` | BR | `BP-001` | 06–08, 10–11 | Credit pulls, eKYC, internal/external/virtual CI, bank verification | Internal/External CAD (`DEPT-002`) | `RULE-0005` | `MOD-11`–`015` | `Credit Report`, `Credit Investigation` | `DOC-0007`–`0012` | `SEC-0007`, `PERM-0001`, `0005` | — | SOURCE-EXTRACTED | `Q-0004`–`0008` |
| `BR-0006` | BR | `BP-001` | 09, 15 | Mandatory AML/PEP/Sanctions & Compliance Certification gates | CCO (`DEPT-003`) | `RULE-0004`, `0006` | `MOD-16` | `Compliance Screening` | `DOC-0010`, `0014` | `SEC-0004`, `PERM-0006`, `0007` | `AC-0002` | SOURCE-EXTRACTED | `Q-0005`, `Q-0054` |
| `BR-0007` | BR | `BP-001` | 16, 19 | Wed CRECOM (Tue cutoff) & same-day CRO notice | CRECOM, CAD Mgr (`DEPT-005`, `002`) | `RULE-0007`, `0008` | `MOD-18`, `MOD-20` | `Committee Meeting`, `Decision` | `DOC-0015`, `0017` | `SEC-0004`, `PERM-0007`, `0008` | `AC-0003` | SOURCE-EXTRACTED | `Q-0014`–`0019` |
| `BR-0008` | BR | `BP-001` | 20–23 | NOA/LCPS/TILA & client written `APPROVED` gate | CRO, Finance Admin, Loan Doc (`DEPT-001`, `007`, `009`) | `RULE-0009` | `MOD-20`, `MOD-21` | `Client Acceptance`, `Loan Document` | `DOC-0018`, `0019`, `0020` | `SEC-0007`, `PERM-0004`, `0014` | `AC-0004` | SOURCE-EXTRACTED | `Q-0023`–`0025` |
| `BR-0009` | BR | `BP-001` | 24–29 | Signing, PDCs, insurance policy, disbursement, LMS booking | Finance Admin, `SK`, Loan Doc, Admin (`DEPT-006`–`009`) | — | `MOD-19`, `022`–`027` | `Loan`, `Disbursement`, `Cheque` | `DOC-0016`, `0020`–`0022` | `SEC-0006`, `PERM-0015` | `AC-0005` | SOURCE-EXTRACTED | `Q-0026`–`0029` |
| `BR-0010` | BR | `BP-001` | 30–34 | Notarization, AMLA/CIC/DST reporting; loan stays active | Loan Doc, CCO, DPO, AP (`DEPT-003`, `008`, `009`) | `RULE-0010` | `MOD-25`, `035`, `036` | `Loan`, `Audit Log` | `DOC-0020`, `0023` | `SEC-0007`, `PERM-0011` | `AC-0006` | SOURCE-EXTRACTED | `Q-0053`–`0057` |
| `BR-0011` | BR | `BP-002` | 01 | 4 overlapping monthly AR Projection cycles | Finance Admin (`DEPT-007`) | — | `MOD-28` | `AR Projection Cycle`, `Item` | `DOC-0024` | `SEC-0004`, `PERM-0001`, `0013` | `AC-0007` | SOURCE-EXTRACTED | `Q-0038`, `Q-0039` |
| `BR-0012` | BR | `BP-002` | 02–05 | Obligation-level reminders (-12d, -11d, -9d, -8d) | Collection Officer, Collections Acct (`DEPT-010`) | — | `MOD-29`, `MOD-40`, `041` | `Notification`, `Communication Log` | `DOC-0024` | `SEC-0005`, `PERM-0004` | `AC-0007` | SOURCE-EXTRACTED | `Q-0065` |
| `BR-0013` | BR | `BP-002` | 06–09 | -7d cutoff, -5d AR meeting, -2d dual-sign deposit, clearing | Finance Admin, Collections (`DEPT-007`, `010`) | `RULE-0011`–`0014` | `MOD-27`, `029` | `Deposit Request`, `Approval` | `DOC-0024` | `SEC-0004`, `0006`, `PERM-0007` | `AC-0008` | SOURCE-EXTRACTED | `Q-0038`–`0046` |
| `BR-0014` | BR | `BP-003` | E1–E9 | Written extension sub-process, 24h decision, -5d fee, hold | Collections Acct, Finance Mgr/Admin (`DEPT-010`, `007`) | `RULE-0015`–`0019` | `MOD-30` | `Extension Request`, `Decision`, `Fee` | `DOC-0022`, `0025` | `SEC-0004`, `0006`, `PERM-0007`, `0008` | `AC-0009` | SOURCE-EXTRACTED | `Q-0033`–`0037` |
| `BR-0015` | BR | `BP-004` | 01–10 | Bounced cheque Track A (settle/re-date) & Track B (field/LBC/legal) | Finance Admin, Collection, CCO, Legal (`DEPT-003`, `004`, `007`, `010`) | `RULE-0020`–`0024` | `MOD-31`–`034` | `Cheque Return`, `Collection Case`, `Legal Endorsement` | `DOC-0026` | `SEC-0007`, `0009`, `PERM-0016`, `0017` | `AC-0010` | SOURCE-EXTRACTED | `Q-0032`, `0043`–`0052` |
| `BR-0016` | BR | `BP-001`–`004` | All | Multi-user RBAC, SoD, audit trails, no hardcoded names | System Admin (`DEPT-001`–`010`) | `SOD-0001`–`0005` | `MOD-01`–`003`, `043`–`045` | `User`, `Role`, `Permission`, `Audit Log` | — | `SEC-0001`–`0010`, `PERM-0018` | — | PROPOSED | `Q-0061`–`0064` |

## Related
- [[Home]]
- [[Source Register]]
- [[Business Requirements Register]]
- [[Open Questions Register]]
