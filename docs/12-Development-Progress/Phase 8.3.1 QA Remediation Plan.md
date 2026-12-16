# Phase 8.3.1 QA Remediation Plan

**Branch:** `feature/phase-8.3.1-qa-remediation`  
**Base Commit:** `ceaa4a8` (following `5948bdc` and `1066789`)  
**Source Audit:** `C:\Users\it\Documents\Sites\Finex-QA` (16 findings: `QA-001`–`QA-016`)

## Priority Batches
1. **Priority A — Authorization & Privacy (`QA-001`, `QA-002`, `QA-003`, `QA-004`, `QA-010`, `QA-016`):**
   - `DocumentAuthorizationService` + `DocumentController` subject-aware authorization & scoped listing.
   - `LoanApplicationPolicy` & `OpportunityController` role-scoped listing and server-side Inertia field projection.
   - `CrmLeadController` & `IndustryChecklistService` record-level authorization before checklist mutations.
   - `User` active-role filtering (`activeRoles`, `hasRole`, `getPermissionsViaRoles`) excluding archived roles globally.
   - `CollaborationController` role-scoped calendar queries & gated scheduling metadata.
   - `RoleController` 9-role catalog enforcement & Developer SoD guard.
2. **Priority B — Workflow & Document Integrity (`QA-005`, `QA-012`, `QA-015`):**
   - `PipelineTransitionService::assertDisbursementReadiness` invariant across all incoming `for_disbursement` paths.
   - `OpportunityShow` + `CreditAssessmentController::updateDocumentation` full contract preparation, client confirmation, signing, notarization, and draft/signed contract attachment upload.
   - `DocumentController::store` canonical `subject_id` (`$instance->subject_id`) & parent-matching check on `existing_document_id`.
3. **Priority C/D/E — Calendar, Kanban & Document Security (`QA-006`, `QA-007`, `QA-008`, `QA-009`, `QA-011`, `QA-013`, `QA-014`):**
   - `InvestigationSchedulingService` MariaDB `lockForUpdate` investigator serialization, `HH:mm` validation, eligible active CI check, assignment-aware mutation, and explicit state guards.
   - `workflows/activities/index.tsx` timezone-safe local `Y-m-d` formatting (`formatLocalYmd` / `parseYmdLocal`).
   - `PrivateDocumentService` explicit scan-status gate (`quarantined`, `scan_failed`, `pending` always blocked; `scanner_unavailable` fail-closed outside dev/test).
   - Reconciled `QA-006`, `QA-007`, and `QA-013` already implemented in `1066789` / `ceaa4a8`.
