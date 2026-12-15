---
doc_id: DOC-WF-CA-MTX
title: Credit Assessment Workflow Matrix
tags: [finex, phase-1, matrix, bp-001]
status: active
version: 1.0
---

# Credit Assessment Workflow Matrix (BP-001 — All 34 Steps)

| Step ID | Orig # | Phase | Step Title | Responsible Role | Mandatory Gate | Link |
|---|---|---|---|---|---|---|
| `STEP-0001` | 01 | A | CRO Hands Over the File | CRO | Same-day physical & electronic handoff | [[Phase A - Intake]] |
| `STEP-0002` | 02 | A | CAD Receives the File | Internal CAD Officer | — | [[Phase A - Intake]] |
| `STEP-0003` | 03 | A | Process the File Checklist | Internal CAD Officer | **Gate:** 100% Endorsement Pack | [[Phase A - Intake]] |
| `STEP-0004` | 04 | A | Stack Physical File in CRAM | Internal CAD Officer | — | [[Phase A - Intake]] |
| `STEP-0005` | 05 | A | Insurance Application Check | Office Admin / Admin | Broker pre-approval | [[Phase A - Intake]] |
| `STEP-0006` | 06 | B | CRIF Credit Pull | Internal CAD Officer | — | [[Phase B - Verification and Data Pull]] |
| `STEP-0007` | 07 | B | eKYC and CRIF Summary Report | Internal CAD Officer | — | [[Phase B - Verification and Data Pull]] |
| `STEP-0008` | 08 | B | Internal CI Report | Internal CAD Officer | — | [[Phase B - Verification and Data Pull]] |
| `STEP-0009` | 09 | B | AML / PEP / Sanctions Screening | Chief Compliance Officer | **Gate:** Before credit decision | [[Phase B - Verification and Data Pull]] |
| `STEP-0010` | 10 | B | Bank Verification | Internal CAD Officer | — | [[Phase B - Verification and Data Pull]] |
| `STEP-0011` | 11 | B | External CI Visits | External CAD Officer | Virtual CI if outside Metro Manila | [[Phase B - Verification and Data Pull]] |
| `STEP-0012` | 12 | C | Bank Statement Analysis | CAD Manager | — | [[Phase C - Financial Analysis and Compliance]] |
| `STEP-0013` | 13 | C | Borrowing Analysis | CAD Manager | — | [[Phase C - Financial Analysis and Compliance]] |
| `STEP-0014` | 14 | C | Financial and Ratio Analysis | CAD Manager | — | [[Phase C - Financial Analysis and Compliance]] |
| `STEP-0015` | 15 | C | Compliance File Review | Chief Compliance Officer | **Gate:** Before CRECOM | [[Phase C - Financial Analysis and Compliance]] |
| `STEP-0016` | 16 | D | Credit Committee Review | CRECOM / Board | **Gate:** Wed meeting, Tue cutoff | [[Phase D - Decision and Insurance]] |
| `STEP-0017` | 17 | D | Confirm Insurance Quote | Office Admin | — | [[Phase D - Decision and Insurance]] |
| `STEP-0018` | 18 | D | Final Requirements | Office Admin, CRO, CAD Manager | — | [[Phase D - Decision and Insurance]] |
| `STEP-0019` | 19 | D | Internal Loan Approval Notification | CAD Manager | Same-day CAD-to-CRO handoff | [[Phase D - Decision and Insurance]] |
| `STEP-0020` | 20 | E | LCPS and TILA | CRO | — | [[Phase E - Documentation and Signing]] |
| `STEP-0021` | 21 | E | NOA and Disbursement Request Form | Finance Admin & Client Services | — | [[Phase E - Documentation and Signing]] |
| `STEP-0022` | 22 | E | Approval Email to Client | CRO | **Gate:** Client replies `APPROVED` | [[Phase E - Documentation and Signing]] |
| `STEP-0023` | 23 | E | Loan Documents | Loan Doc & Servicing Officer | Requires Step 22 `APPROVED` | [[Phase E - Documentation and Signing]] |
| `STEP-0024` | 24 | E | Client Signing and PDC Collection | Finance Admin / CRO | — | [[Phase E - Documentation and Signing]] |
| `STEP-0025` | 25 | F | Confirm Insurance Policy | Office Admin | — | [[Phase F - Book and Release]] |
| `STEP-0026` | 26 | F | Funding Closing Form | Finance Admin & Client Services | — | [[Phase F - Book and Release]] |
| `STEP-0027` | 27 | F | Disbursement of Funds | `SK` *(PENDING VERIFICATION)* | Authorized disbursement | [[Phase F - Book and Release]] |
| `STEP-0028` | 28 | F | Log File in LMS | Loan Doc & Servicing Officer | — | [[Phase F - Book and Release]] |
| `STEP-0029` | 29 | F | Encode PDCs | Finance Admin -> Accounting | Accounting handoff | [[Phase F - Book and Release]] |
| `STEP-0030` | 30 | G | Notarize Loan Documents | Finance Admin & Loan Doc Officer | — | [[Phase G - Closeout]] |
| `STEP-0031` | 31 | G | Upload Notarized Documents to LMS | Loan Doc & Servicing Officer | — | [[Phase G - Closeout]] |
| `STEP-0032` | 32 | G | Physical File to Storage | Loan Doc Officer & DPO | — | [[Phase G - Closeout]] |
| `STEP-0033` | 33 | G | Compliance Reporting | CCO, Loan Doc Officer, DPO | AMLA & CIC reporting | [[Phase G - Closeout]] |
| `STEP-0034` | 34 | G | DST Reporting | Accounts Payable | CAD closeout; loan remains active | [[Phase G - Closeout]] |

## Related
- [[Credit Assessment Overview]]
- [[Credit Assessment Approval Gates]]
- [[Credit Assessment TAT Matrix]]
