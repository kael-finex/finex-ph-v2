---
doc_id: DOC-RBAC-PERM-001
title: Preliminary Permission Matrix
tags: [finex, phase-1, rbac, permissions]
status: proposed
version: 1.1
---

# Preliminary Permission Matrix (Module-Specific)

> [!IMPORTANT]
> Deny-by-default and least-privilege apply. Do not finalize permissions without stakeholder validation (`Q-0062`, `Q-0063`).

| Perm ID | Permission Name | Domain / Module | Action & Scope |
|---|---|---|---|
| `PERM-0001` | `users.manage` | Identity & Access | Create/deactivate users, assign departments |
| `PERM-0002` | `roles.manage` | Identity & Access | Manage roles & permission assignments (audited) |
| `PERM-0003` | `loan-applications.view` | Loan Applications | View applications scoped by department/ownership |
| `PERM-0004` | `loan-applications.create` | Loan Applications | Create & endorse new loan applications |
| `PERM-0005` | `loan-applications.submit` | Loan Applications | Submit Endorsement Pack to CAD |
| `PERM-0006` | `loan-applications.return` | Loan Applications | Return incomplete files to CRO (`STEP-0003`) |
| `PERM-0007` | `credit-assessment.review` | Credit Assessment | Conduct checklists, credit pulls, CI & financial analysis |
| `PERM-0008` | `compliance.screen` | Compliance & Risk | Perform AML/PEP/Sanctions & Compliance Certification |
| `PERM-0009` | `credit-committee.approve` | Credit Committee | Record CRECOM approval/decline/deferral (`STEP-0016`) |
| `PERM-0010` | `insurance.manage` | Insurance | Verify application, quote, and active policy |
| `PERM-0011` | `loan-documents.prepare` | Loan Documentation | Prepare NOA/LCPS/TILA, Loan Docs, LMS booking, notarization |
| `PERM-0012` | `disbursements.prepare` | Finance & Disbursement | Prepare DRF & Funding Closing Form (Maker) |
| `PERM-0013` | `disbursements.approve` | Finance & Disbursement | Approve disbursement (Checker, distinct from Maker) |
| `PERM-0014` | `disbursements.release` | Finance & Disbursement | Execute atomic fund release (`STEP-0027`) |
| `PERM-0015` | `cheques.view` / `cheques.manage` | Repayment & Cheques | Encode PDCs, manage Master Check Register |
| `PERM-0016` | `deposit-requests.prepare` | Repayment & Cheques | Prepare Check Deposit Request (Signature 1) |
| `PERM-0017` | `deposit-requests.countersign` | Repayment & Cheques | Countersign Check Deposit Request (Signature 2, distinct user) |
| `PERM-0018` | `extensions.screen` / `extensions.approve` | Extension Management | Screen E2 (`Collections Acct`) vs. Approve E3 (`Finance Mgr`) |
| `PERM-0019` | `collections.assign` / `collections.service` | Collections | Assign cases, log reminders, Notice of Dishonor, field/LBC |
| `PERM-0020` | `legal-endorsements.endorse` | Legal Endorsement | Endorse 30-day no-progress cases to Legal (`STEP-0062`) |
| `PERM-0021` | `documents.download` | Document Management | Download private documents (policy + audit logged) |
| `PERM-0022` | `reports.export` | Reporting & Analytics | Export authorized reports (audited) |
| `PERM-0023` | `audit-logs.view` | Audit & Security | View immutable security & financial audit logs |

## Related
- [[Business Role Register]]
- [[Department Access Matrix]]
- [[Segregation of Duties]]
- [[Authorization Architecture]]
