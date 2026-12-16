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


## Phase 8 Addendum — Dynamic 75-Industry Document Requirements Traceability
| Requirement ID | Description | Implementation | Verification |
|---|---|---|---|
| REQ-IND-75-01 | Idempotent 75-industry templates without duplicating 48 common items (`E01`–`E26`, `C01`–`C22`) | `IndustryChecklist75Seeder`, `IndustryChecklistTemplate`, `IndustryRequirementMapping` | `IndustryChecklist75Test::test_seeder_imports_all_75_industries_without_duplicating_48_common_requirements` |
| REQ-IND-75-02 | Dynamic Create Lead 3-step form with searchable 75-industry combobox & live 3-group preview | `SearchableIndustryCombobox.tsx`, `IndustryChecklistPreview.tsx`, `GET /api/industries/{industry}/checklist-preview` | `IndustryChecklist75Test::test_dynamic_preview_returns_exact_requirements_for_5_industries`, Browser verified (5 industries) |
| REQ-IND-75-03 | Lead creation allowed without completing checklist | `CrmLeadController::store`, `IndustryChecklistService::syncLeadChecklist` | `IndustryChecklist75Test::test_lead_creation_succeeds_without_completed_docs_and_generates_checklist` |
| REQ-IND-75-04 | Post-save industry change preserves common items & uploaded docs, supersedes obsolete items, logs audit | `IndustryChecklistService::syncLeadChecklist` | `IndustryChecklist75Test::test_industry_change_preserves_common_items_and_uploaded_documents_and_supersedes_obsolete_items` |
| REQ-IND-75-05 | Role-separated Lead Requirements & Documents workspace (CRO upload/received vs CAD verify/N/A) | `crm/leads/show.tsx`, `IndustryChecklistService::updateChecklistItemStatus`, `PrivateDocumentService` | `IndustryChecklist75Test::test_role_separation_and_conversion_carryover_to_opportunity` |
| REQ-IND-75-06 | Transactional Lead-to-Opportunity carry-over & 4-progress-bar Opportunity tab | `PipelineTransitionService::convertLeadToOpportunity`, `IndustryChecklistService::carryOverChecklistToOpportunity`, `opportunities/show.tsx` | `IndustryChecklist75Test`, Browser verified |
| REQ-IND-75-07 | Admin UI for managing 75 industry templates & versions without React edits | `IndustryRequirementsAdminController`, `settings/lending/industries.tsx` | `IndustryChecklist75Test::test_admin_can_create_template_version_and_publish_without_react_changes` |


## Phase 8.2 — Official 6-Stage Leads Pipeline Traceability
| Requirement ID | Description | Implementation | Verification |
|---|---|---|---|
| REQ-LEAD-82-01 | 6 visible Leads Kanban stages (`New`, `Contacted`, `Qualified`, `Requirements Collected`, `Complete`, `Converted / Won`) | `PipelineStageSeeder`, `CrmLeadController`, `crm/leads/index.tsx` | `PipelineDrivenLendingTest`, Browser verified |
| REQ-LEAD-82-02 | Non-destructive Lead stage migration (`lead`→`new`, `follow_up`/`interested`→`contacted`) with audit logs | `2026_12_15_200000_update_leads_to_official_six_stages.php` | `php artisan migrate --no-interaction` |
| REQ-LEAD-82-03 | `Complete` conversion gate + mandatory Endorsement Pack check (`E01, E02, E03, E26`); block manual drag to `converted` | `PipelineTransitionService::transitionLead`, `convertLeadToOpportunity` | `IndustryChecklist75Test`, Browser verified |
| REQ-LEAD-82-04 | `Lost` outcome via `Mark as Lost` (required reason) + `Active` / `Converted / Won` / `Lost` / `All` filters | `CrmLeadController::index`, `crm/leads/index.tsx`, `crm/leads/show.tsx` | `PipelineTransitionService`, `crm/leads/index.tsx` |


## Official Role Simplification Traceability (`TARGET.docx`)
| Requirement ID | Description | Implementation | Verification |
|---|---|---|---|
| REQ-ROLE-01 | Consolidate to 9 official active roles and non-destructively archive obsolete roles | `2026_12_16_010000_add_is_active_and_archived_at_to_roles_table.php`, `OfficialRolesSeeder`, `RoleController` | `OfficialRolesSimplificationTest`, Browser verified |
| REQ-ROLE-02 | `Developer` role technical admin without bypassing business approvals | `OfficialRolesSeeder`, `EnterpriseAuthorizationService`, `UserPolicy`, `UserManagementController` | `OfficialRolesSimplificationTest`, Browser verified |
| REQ-ROLE-03 | Record-level Lead scoping for `User` role | `CrmLeadController::authorizeLeadRecord`, `PipelineTransitionService::transitionLead` | `OfficialRolesSimplificationTest` |
| REQ-ROLE-04 | `TARGET.docx` Opportunity stage role enforcement (`CAD`, `CI`, `CEO`, `COO`, `HR`) | `PipelineTransitionService::assertOpportunityStageRole` | `OfficialRolesSimplificationTest` |


## Phase 8.3 — Interactive Workspaces, Calendar & MinIO S3 Traceability
| Requirement ID | Description | Implementation | Verification |
|---|---|---|---|
| REQ-P83-01 | EnvKit MinIO S3 private storage (`finex-documents`), immutable keys, SHA-256, preview/download, orphan cleanup | `PrivateDocumentService`, `.env`, `2026_12_16_020000_...` | `Phase83MinioAndCalendarTest`, live `storageHealth()` |
| REQ-P83-02 | Safe local-to-S3 document migration (`--dry-run` + checksum verification) | `MigrateDocumentsToS3Command` | `Phase83MinioAndCalendarTest` |
| REQ-P83-03 | `TARGET.docx` Lead & Opportunity stage labels + stage-aware Kanban & Opportunity guidance | `PipelineStageSeeder`, `opportunities/index.tsx`, `opportunities/show.tsx`, `crm/leads/show.tsx` | Browser verified |
| REQ-P83-04 | Investigation Scheduling (`CAD`/`CI`, overlap/duplicate guard, auto `Scheduled`) & `Asia/Manila` Calendar | `InvestigationSchedulingService`, `CreditAssessmentController`, `CollaborationController`, `workflows/activities/index.tsx` | `Phase83MinioAndCalendarTest`, Browser verified |


## Phase 8.3.2 implementation update (2026-12-16)

QA-001–016 and RT-001–006 map to [[Phase 8.3.2 Finding Closure Matrix]] and its CSV. All original acceptance criteria remain in [[Phase 8.3.2 Functional Acceptance Matrix]]. Source TARGET.docx and original industry DOCX are unavailable; existing extracted Markdown does not establish exact source reconciliation.
