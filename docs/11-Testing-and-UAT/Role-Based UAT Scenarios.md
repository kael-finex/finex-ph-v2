---
title: Role-Based UAT Scenarios
tags: [finex, phase-6, uat]
date: 2026-12-15
---

# Role-Based UAT Scenarios (FINEX.PH Management & Department Representatives)

> **Note:** Technical automated verification is separate from formal stakeholder UAT sign-off. All UAT scenarios below must be executed in a dedicated UAT environment using synthetic borrower fixtures.

| UAT ID | Role / Department | Scenario | Expected Result | Stakeholder Sign-Off |
|---|---|---|---|---|
| UAT-01 | Client Relations Officer (Sales) | Create lead, convert to client, submit application & 4-page KYC | Endorsement Pack checklist enforced before CAD handoff | Pending Stakeholder |
| UAT-02 | Internal CAD Officer (CAD) | Review E/C/V checklist (Agree/Change/Remove) & return incomplete file | Incomplete file returned to CRO; zero processing cost incurred | Pending Stakeholder |
| UAT-03 | Credit Assessment Manager / CRECOM | Review CAM, External CI, LTR & record credit decision | Decision logged immutably with authority tier check | Pending Stakeholder |
| UAT-04 | Loan Documentation & Finance | Compute LCPS, prepare disbursement, maker-checker approve & release | Self-approval blocked; active `LoanAccount` + schedule created | Pending Stakeholder |
| UAT-05 | Collections Accounting Officer | Register PDCs, generate 4-cycle AR projection, countersign & screen E1–E9 | 2nd signature required; fee confirmation required for extension | Pending Stakeholder |
| UAT-06 | Legal Counsel & Compliance | Endorse bounced cheque to Legal, log DPO erasure request | Legal hold automatically blocks DPO erasure (`blocked_legal_hold`) | Pending Stakeholder |
| UAT-07 | Chief Executive Officer | Inspect `/executive/dashboard`, `/organization/chart`, `/reports` | Portfolio KPIs match DB; no infrastructure RBAC admin access | Pending Stakeholder |
| UAT-08 | System Administrator | Manage IT tickets & technical settings | Cannot approve loans, disbursements, or post GL entries | Pending Stakeholder |
