---
doc_id: DOC-RBAC-DEPT-001
title: Department Access Matrix
tags: [finex, phase-1, rbac, departments]
status: proposed
version: 1.0
---

# Department Access Matrix

| Department | Primary Owned Records | Cross-Department Read Scope (Proposed) |
|---|---|---|
| Client Relations (`DEPT-001`) | Endorsements, Client Approvals | Assigned applications & approval status |
| Credit Assessment (`DEPT-002`) | Checklists, Credit Reports, CI, Financial Analyses | Endorsed applications & compliance status |
| Compliance (`DEPT-003`) | AML/PEP/Sanctions, Compliance Certifications, DPO Storage | Full audit & compliance read-only |
| Legal (`DEPT-004`) | Legal Notifications, Legal Endorsements | Endorsed collection cases & bounced cheque history |
| Credit Committee (`DEPT-005`) | Committee Agendas & Decisions | Complete, Compliance-certified files |
| Administration (`DEPT-006`) | Insurance Applications, Quotes, Policies | Assigned insurance tasks |
| Finance (`DEPT-007`) | NOA/DRF, Disbursements, AR Projections, Cheque Holds/Deposits | Approved loans, extension fees, collection schedules |
| Accounting (`DEPT-008`) | PDC Register, DST Reporting | Disbursed loans & cheque schedules |
| Loan Documentation (`DEPT-009`) | Loan Docs, LMS Booking, Notarization, Physical Archive | Approved & signed loan files |
| Collections (`DEPT-010`) | Reminders, Extension Screening, Post-Due Cases, Field/LBC | Active loans, AR projections, cheque statuses |

## Related
- [[Department Register]]
- [[Preliminary Permission Matrix]]
