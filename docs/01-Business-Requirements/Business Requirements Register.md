---
doc_id: DOC-REG-BR-001
title: Business Requirements Register
tags: [finex, phase-1, requirements]
status: active
version: 1.0
---

# Business Requirements Register

| ID | Source | Description | Verification Status |
|---|---|---|---|
| BR-0001 | BP-001 | Manage end-to-end Credit Assessment lifecycle across 3 stages, 7 phases, and 34 steps from CRO endorsement to closeout. | SOURCE-EXTRACTED |
| BR-0002 | BP-001 | Separate Endorsement Pack (required before CAD intake/costs) from Completion Pack (collected during CAD review). | SOURCE-EXTRACTED |
| BR-0003 | BP-001 | Enforce mandatory completeness gate (Step 03) before incurring processing costs. | SOURCE-EXTRACTED |
| BR-0004 | BP-001 | Track physical file custody in CRAM (Step 04) and final physical file storage (Step 32). | SOURCE-EXTRACTED |
| BR-0005 | BP-001 | Perform credit pulls (Business, Borrower 1, Borrower 2), eKYC/CRIF summary, internal CI, bank verification, and external/virtual CI. | SOURCE-EXTRACTED |
| BR-0006 | BP-001 | Enforce mandatory AML/PEP/Sanctions/Court screening (Step 09) and Compliance File Review Certification (Step 15) prior to Credit Committee. | SOURCE-EXTRACTED |
| BR-0007 | BP-001 | Support weekly Wednesday Credit Committee meetings with Tuesday file-readiness cutoff (Step 16) and same-day CAD-to-CRO notification (Step 19). | SOURCE-EXTRACTED |
| BR-0008 | BP-001 | Enforce written client approval (`APPROVED` email reply) to NOA, LCPS, and TILA before loan document preparation (Steps 20–23). | SOURCE-EXTRACTED |
| BR-0009 | BP-001 | Support client signing, PDC collection/encoding, insurance policy confirmation, Funding Closing Form, disbursement, and LMS booking (Steps 24–29). | SOURCE-EXTRACTED |
| BR-0010 | BP-001 | Support notarization, LMS upload, physical storage, AMLA/CIC reporting, and DST reporting while keeping loan account active post-CAD closeout (Steps 30–34). | SOURCE-EXTRACTED |
| BR-0011 | BP-002 | Operate 4 overlapping monthly deposit cycles (2nd, 10th, 17th, 25th) anchored to AR Projection Report dates (20th, 28th, 5th, 12th). | SOURCE-EXTRACTED |
| BR-0012 | BP-002 | Execute scheduled pre-due reminders (Draft -12d, Email -11d, Messaging -9d, Call -8d) per repayment obligation. | SOURCE-EXTRACTED |
| BR-0013 | BP-002 | Enforce 7-day extension request cutoff, 5-day AR Projection Meeting / fee cutoff, and dual-signature 2-day Check Deposit Request. | SOURCE-EXTRACTED |
| BR-0014 | BP-003 | Process written extension requests (E1–E9) with screening, 24h Finance Manager decision, conditional notice, fee settlement, cheque pull-out, and register/LMS updates. | SOURCE-EXTRACTED |
| BR-0015 | BP-004 | Process returned cheques after deposit via Track A (Bounced Cheque Report, mandatory Notice of Dishonor, repayment/penalties) and Track B (48h field visit, LBC demand, 2nd-bounce legal notice, 30-day legal endorsement). | SOURCE-EXTRACTED |
| BR-0016 | BP-001–004 | Enforce configurable roles, departments, RBAC, record/field-level permissions, maker-checker controls, and immutable audit trails without hardcoding employee names. | PROPOSED |

## Related
- [[Home]]
- [[Business Rules Register]]
- [[Functional Requirements]]
- [[Requirements Traceability Matrix]]
