---
title: Master Requirements Traceability Matrix
tags: [finex, traceability, requirements, testing]
date: 2026-12-15
status: verified
---

# Master Requirements Traceability Matrix

| Source ID | Domain / Workflow | Database Tables | Backend Services / Controllers | Frontend Pages | Automated Tests |
|---|---|---|---|---|---|
| SRC-012 | Official 10-Dept Org Chart (REV. 2026.13) & Governance | `departments`, `positions`, `board_memberships`, `committees`, `committee_members`, `approval_authority_rules`, `reporting_relationships` | `EnterpriseOrgAndRbacSeeder`, `ExecutiveDashboardController` | `executive/dashboard.tsx` | `ExecutiveGovernanceTest` |
| SRC-001, SRC-013 | CRM Pipeline, 48-Item E/C/V Checklists & 4-Page KYC | `leads`, `requirement_catalog_items`, `application_checklist_items`, `loan_application_kyc_profiles` | `CrmLeadController`, `ChecklistCatalogController`, `ChecklistCatalogSeeder` | `crm/leads/index.tsx`, `lending/checklists/index.tsx` | `CrmAndChecklistTest` |
| SRC-002, SRC-004, SRC-005, SRC-006, SRC-007, SRC-010, SRC-011 | External CI, LTR, Credit Approval Memo & Pioneer Insurance | `external_ci_reports`, `large_transaction_reports`, `client_credit_limits`, `credit_approval_memos`, `pioneer_insurance_declarations` | `OriginationExtendedController` | Integrated in Lending Origination | `KycLtrMemoInsuranceTest` |
| SRC-003, SRC-008 | Centavo Loan Computation, Maker-Checker Disbursement & Servicing | `loan_calculations`, `loan_accounts`, `loan_installments`, `disbursement_requests`, `payment_receipts` | `LoanComputationService`, `LoanServicingService`, `LoanServicingController` | `lending/servicing/index.tsx`, `lending/servicing/show.tsx` | `LoanComputationAndServicingTest` |
| SRC-009 | BP-002 Pre-Due, BP-003 E1–E9 Extensions, BP-004 Post-Due & PDCs | `cheques`, `ar_projections`, `ar_projection_items`, `extension_requests`, `collection_cases` | `CollectionService`, `CollectionController` | `collections/index.tsx` | `CollectionsAndExtensionsTest` |
| Governance & Ops | Accounting GL, Legal Cases & Holds, AMLA/CIC/DST & DPO Privacy, HR/Mktg/IT/Comms | `chart_of_accounts`, `journal_entries`, `journal_entry_lines`, `legal_cases`, `regulatory_reports`, `privacy_requests`, `hr_employee_records`, `marketing_campaigns`, `it_tickets`, `communication_logs` | `AccountingGovernanceService`, `OperationsController` | `accounting/index.tsx`, `legal/index.tsx`, `compliance/index.tsx`, `operations/index.tsx` | `AccountingLegalPrivacyOpsTest` |
