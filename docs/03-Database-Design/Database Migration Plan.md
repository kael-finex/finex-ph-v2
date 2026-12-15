---
doc_id: DOC-P2-DB-MIG
title: Database Migration Plan
tags: [finex, phase-2, database, migration-plan]
status: proposed
version: 1.0
---

# Database Migration Plan (Execution Sequence for Phase 3+)

> [!NOTE]
> Phase 2 planning only — no migrations are created or run now.

1. **Wave 1 (Core & RBAC):** `departments`, `positions`, `department_memberships`, Spatie RBAC tables, `temporary_delegations`, `audit_logs`.
2. **Wave 2 (Workflow & Documents):** `workflow_definitions`, `workflow_versions`, `workflow_steps`, `document_types`, `physical_file_locations`.
3. **Wave 3 (Origination & Assessment):** `clients`, `businesses`, `borrowers`, `loan_applications`, `application_borrowers`, `endorsements`, `application_documents`, `document_versions`, `document_reviews`, `credit_reports`, `credit_investigations`, `verification_records`, `compliance_screenings`, `compliance_certifications`, `financial_assessments`.
4. **Wave 4 (Committee, Booking & Disbursement):** `committee_meetings`, `committee_decisions`, `insurance_applications`, `insurance_policies`, `loan_approvals`, `client_acceptances`, `loan_documents`, `signing_records`, `loans`, `disbursements`, `repayment_schedules`, `repayment_obligations`.
5. **Wave 5 (Cheques, Collections & Legal):** `cheques`, `cheque_custody_records`, `ar_projection_cycles`, `ar_projection_items`, `deposit_requests`, `deposit_request_approvals`, `cheque_deposits`, `cheque_returns`, `extension_requests`, `extension_decisions`, `extension_fees`, `cheque_hold_requests`, `payments`, `payment_allocations`, `penalties`, `repayment_arrangements`, `collection_cases`, `collection_activities`, `legal_notifications`, `legal_endorsements`.
6. **Wave 6 (Runtime Workflow & Comms):** `workflow_instances`, `workflow_tasks`, `workflow_transitions`, `notifications`, `communication_logs`.

## Related
- [[Database Schema Specification]]
- [[Phase 3 Preparation]]
