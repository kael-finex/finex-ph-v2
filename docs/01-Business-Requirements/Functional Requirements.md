---
doc_id: DOC-REG-FR-001
title: Functional Requirements
tags: [finex, phase-1, functional-requirements]
status: active
version: 1.0
---

# Functional Requirements

All items below are **PROPOSED** software capabilities derived from [[Business Requirements Register]] and [[Business Rules Register]].

| FR ID | Related BR | Requirement Description | Module | Status |
|---|---|---|---|---|
| FR-0001 | BR-0001 | Manage configurable workflow definitions, versions, stages, phases, steps, transitions, and preconditions on the backend. | Workflow Management | PROPOSED |
| FR-0002 | BR-0002, BR-0003 | Track Endorsement Pack and Completion Pack separately with configurable document checklists and completeness gates. | Document Requirements Management | PROPOSED |
| FR-0003 | BR-0001, BR-0004 | Record electronic CRO endorsement, physical handoff acknowledgment, CRAM stacking location, and physical storage custody. | CRO Endorsement / Physical File Custody | PROPOSED |
| FR-0004 | BR-0005 | Track credit pulls (Business, Borrower 1, Borrower 2), eKYC/CRIF summaries, internal CI, bank verification, and external/virtual CI with attachments. | Credit Assessment / CI / Credit Report | PROPOSED |
| FR-0005 | BR-0006 | Enforce AML/PEP/Sanctions/Court screening and Compliance File Review Certification gates before Credit Committee eligibility. | AML and Compliance Management | PROPOSED |
| FR-0006 | BR-0007 | Support Wednesday Credit Committee agendas, Tuesday readiness validation, decision records, conditions, and deferrals. | Credit Committee Management | PROPOSED |
| FR-0007 | BR-0008 | Manage NOA, LCPS, TILA generation, client approval emails, configurable internal CCs, and written `APPROVED` acceptance gate before Step 23. | Loan Approval / Loan Documentation | PROPOSED |
| FR-0008 | BR-0009 | Track client signing, PDC custody/encoding, insurance quote/policy confirmation, Funding Closing Form, atomic disbursement, and LMS booking. | Loan Booking / Disbursement / PDC | PROPOSED |
| FR-0009 | BR-0010 | Track notarization, notarized uploads, AMLA/CIC/DST reporting logs, and independent application vs. loan/repayment/collection lifecycles. | Loan Account / Document Archive | PROPOSED |
| FR-0010 | BR-0011, BR-0012 | Generate 4 monthly AR Projection cycles (2nd, 10th, 17th, 25th) and obligation-level reminder schedules (-12d, -11d, -9d, -8d). | AR Projection / Pre-Due Collection | PROPOSED |
| FR-0011 | BR-0013 | Enforce 7-day extension cutoff, 5-day AR meeting cheque dispositions, and dual-signature Check Deposit Request (2 distinct authorized users). | Pre-Due Collection / Deposit Requests | PROPOSED |
| FR-0012 | BR-0014 | Manage written extension requests (E1–E9), screening, 24h Finance Manager decision, conditional notice, fee settlement, pull-out form, hold confirmation, and lapse automation. | Extension Request Management | PROPOSED |
| FR-0013 | BR-0015 | Process bounced cheques via Track A (Bounced Cheque Report, mandatory Notice of Dishonor, repayment/penalties/schedules) and Track B (48h field visit, LBC demand, 2nd-bounce legal notice, 30-day legal endorsement). | Post-Due / Bounced Cheque / Legal | PROPOSED |
| FR-0014 | BR-0016 | Provide role-scoped dashboards, TAT countdowns, SLA breach alerts, notifications, and immutable audit trails. | Dashboards / Notifications / Audit | PROPOSED |

## Related
- [[Home]]
- [[Non-Functional Requirements]]
- [[Proposed Module Register]]
- [[Requirements Traceability Matrix]]
