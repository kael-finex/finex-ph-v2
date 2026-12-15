---
doc_id: DOC-P2-ATM-001
title: Architecture Traceability Matrix
tags: [finex, phase-2, traceability]
status: proposed
version: 1.0
---

# Architecture Traceability Matrix

| Business Process / Steps | Domain(s) | Core Tables | State Machine(s) | Key Security & SoD Guards |
|---|---|---|---|---|
| `BP-001` Phase A (`STEP-0001`–`0005`) | Domains 4, 8, 16, 17 | `loan_applications`, `endorsements`, `application_documents`, `physical_file_movements`, `insurance_applications` | Loan Application, Credit Assessment | `STEP-0003` completeness gate blocks cost logging |
| `BP-001` Phase B (`STEP-0006`–`0011`) | Domains 5, 6, 16, 17 | `credit_reports`, `credit_investigations`, `verification_records`, `compliance_screenings` | Credit Assessment | `STEP-0009` AML gate; CI privacy |
| `BP-001` Phase C (`STEP-0012`–`0015`) | Domains 5, 6, 17 | `financial_assessments`, `compliance_certifications` | Credit Assessment | `STEP-0015` Compliance Cert before CRECOM (`SOD-0002`) |
| `BP-001` Phase D (`STEP-0016`–`0019`) | Domains 7, 8, 17, 18 | `committee_meetings`, `committee_decisions`, `insurance_applications`, `loan_approvals` | Committee Decision | Tuesday cutoff; `SOD-0001` |
| `BP-001` Phase E (`STEP-0020`–`0024`) | Domains 7, 9, 12, 16 | `client_acceptances`, `loan_documents`, `signing_records`, `cheques` | Client Acceptance, Loan Documentation | `STEP-0022` written `APPROVED` before `STEP-0023` |
| `BP-001` Phase F (`STEP-0025`–`0029`) | Domains 8, 10, 11, 12, 20 | `insurance_policies`, `loans`, `disbursements`, `repayment_schedules`, `cheques` | Disbursement, Loan Account, Cheque | `STEP-0027` atomic tx, `UQ(idempotency_key)`, `SOD-0003` |
| `BP-001` Phase G (`STEP-0030`–`0034`) | Domains 6, 9, 10, 16, 19 | `loan_documents`, `physical_file_movements`, `audit_logs` | Loan Application (`cad_closed` != `Loan`) | Private archive + regulatory audit (`RULE-0010`) |
| `BP-002` Pre-Due (`STEP-0035`–`0043`) | Domains 11, 12, 13, 18 | `ar_projection_cycles`, `ar_projection_items`, `deposit_requests`, `deposit_request_approvals`, `cheque_deposits` | Repayment Obligation, Cheque | `STEP-0042` 2 distinct signatures (`SOD-0004`) |
| `BP-003` Extensions (`STEP-0044`–`0052`) | Domains 11, 12, 14, 18 | `extension_requests`, `extension_decisions`, `extension_fees`, `cheque_hold_requests` | Extension Request | -7d cutoff, 24h decision, -5d auto-lapse (`SOD-0005`) |
| `BP-004` Post-Due (`STEP-0053`–`0062`) | Domains 12, 13, 15, 18, 20 | `cheque_returns`, `collection_cases`, `collection_activities`, `payments`, `penalties`, `legal_notifications`, `legal_endorsements` | Collection Case, Legal Endorsement | Mandatory Notice of Dishonor; 2nd-bounce notice; 30d Legal gate |

## Related
- [[Requirements Traceability Matrix]]
- [[Domain Architecture]]
- [[Database Schema Specification]]
