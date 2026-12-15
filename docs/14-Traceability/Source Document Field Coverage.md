---
title: Source Document Field Coverage
tags: [finex, phase-6, source-documents]
date: 2026-12-15
---

# Source Document Field Coverage

| Source ID | Document | Mapped Models / Tables | Interactive UI | Status |
|---|---|---|---|---|
| SRC-001 | FLSC Loan Application Form (4-page DRAFT) | `loan_application_kyc_profiles`, `clients`, `loan_applications` | `/lending/applications/{id}/forms` | Draft/Structured |
| SRC-002 | FLSC Insurance Form - Pioneer | `pioneer_insurance_declarations`, `insurance_records` | `/lending/applications/{id}/forms` | Implemented |
| SRC-003 | FLSC Loan Computation Payment Schedule | `loan_calculations`, `loan_installments` | `/lending/servicing` | Reconciled to centavo |
| SRC-004 | FLSC Credit Approval Memo | `credit_approval_memos` | `/lending/applications/{id}/forms` | Implemented (`AUTH-*` pending config) |
| SRC-005..007 | Physical Business, BPLO & Residence Validation | `external_ci_reports` | `/lending/applications/{id}/forms` | Implemented |
| SRC-008 | FLSC CAD File Process (34 steps) | `workflow_*`, `loan_applications`, `department_handoffs` | `/lending/applications` | Implemented |
| SRC-009 | FLSC Collection Process Flow (BP-002..004) | `cheques`, `ar_projections`, `extension_requests`, `collection_cases` | `/collections` | Implemented |
| SRC-010..011 | Large Transaction Reports (LTR) | `large_transaction_reports` | `/lending/applications/{id}/forms` | Implemented |
| SRC-012 | Organizational Chart REV. 2026.13 | `departments`, `positions`, `board_memberships`, `committees` | `/organization/chart` | Implemented |
| SRC-013 | Applicant Requirements by Industry | `requirement_catalog_items`, `application_checklist_items` | `/lending/checklists` | Implemented |
