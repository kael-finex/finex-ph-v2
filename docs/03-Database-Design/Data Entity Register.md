---
doc_id: DOC-DATA-ENT-001
title: Data Entity Register
tags: [finex, phase-1, data-entities]
status: proposed
version: 1.0
---

# Data Entity Register (62 Conceptual Entities)

1. **Identity & RBAC (4):** `Users`, `Departments`, `Roles`, `Permissions`
2. **Origination & Parties (4):** `Clients`, `Businesses`, `Borrowers`, `Application Borrowers`
3. **Applications & Documents (5):** `Loan Applications`, `Application Documents`, `Document Types`, `Document Versions`, `Document Reviews`
4. **Assessment & Compliance (7):** `Endorsements`, `Credit Reports`, `Credit Investigations`, `Verification Records`, `Compliance Screenings`, `Financial Assessments`, `Physical File Locations`, `Physical File Movements` *(8 total)*
5. **Approval, Insurance & Signing (7):** `Committee Meetings`, `Committee Decisions`, `Insurance Applications`, `Insurance Policies`, `Loan Approvals`, `Client Acceptances`, `Loan Documents`, `Signing Records` *(8 total)*
6. **Loans, Schedules & Cheques (9):** `Loans`, `Disbursements`, `Repayment Schedules`, `Repayment Obligations`, `Cheques`, `Cheque Custody Records`, `Cheque Deposits`, `Cheque Returns` *(8 total)*
7. **Pre-Due & Extensions (8):** `AR Projection Cycles`, `AR Projection Items`, `Deposit Requests`, `Deposit Request Approvals`, `Extension Requests`, `Extension Decisions`, `Extension Fees`, `Cheque Hold Requests`
8. **Payments & Post-Due (8):** `Payments`, `Payment Allocations`, `Penalties`, `Repayment Arrangements`, `Collection Cases`, `Collection Activities`, `Legal Notifications`, `Legal Endorsements`
9. **Workflow, Comms & Audit (9):** `Workflow Definitions`, `Workflow Versions`, `Workflow Steps`, `Workflow Instances`, `Workflow Tasks`, `Workflow Transitions`, `Notifications`, `Communication Logs`, `Audit Logs`

*(Total: 62 conceptual entities matching Section 23 of Phase 1 scope.)*

## Related
- [[Conceptual Data Model]]
- [[Preliminary Data Dictionary]]
