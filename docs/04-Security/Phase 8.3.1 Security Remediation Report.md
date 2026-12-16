# Phase 8.3.1 Security Remediation Report

**Branch:** `feature/phase-8.3.1-qa-remediation`

## Security Controls Implemented
1. **Subject-Aware Document Authorization (`QA-001`, `QA-015`):** `DocumentAuthorizationService` enforces canonical subject ownership/assignment (`Lead`, `LoanApplication`, `Client`, `WorkflowInstance`) on `index`, `store`, `review`, and `download`, and blocks cross-parent replacement (`403`).
2. **Record & Field-Level Opportunity Scoping (`QA-002`):** `LoanApplicationPolicy::view` restricts `Credit Investigator` to assigned investigations, `Human Resources` to `awaiting_insurance` / assigned insurance records, and `CRO` to assigned records; `OpportunityController::show` omits `kycProfile`, `creditMemos`, `financialAssessments`, `disbursements`, and `loanAccount` from `HR` and `CI` payloads server-side.
3. **Lead Checklist Mutation Guard (`QA-003`):** `CrmLeadController` and `IndustryChecklistService` both enforce `authorizeLeadRecord` / restricted-`User` scope on status updates and uploads.
4. **Archived Role Exclusion (`QA-004`):** `User::activeRoles()`, `hasRole()`, `hasAnyRole()`, `hasAllRoles()`, `getRoleNames()`, and `getPermissionsViaRoles()` exclude `is_active = false` / `archived_at !== null` roles while preserving historical `model_has_roles` rows.
5. **Official Role Catalog & SoD (`QA-016`):** `RoleController` restricts role names to the 9 official FINEX roles, blocks mutating/reactivating archived roles, prevents granting financial approval permissions to `Developer`, and flushes Spatie's permission cache.
6. **Fail-Closed Scan Gate (`QA-011`):** `PrivateDocumentService::assertScanAllowsOperation` always blocks `quarantined`, `scan_failed`, and `pending` documents from `preview()`, `download()`, and `verified` review, and fails closed on `scanner_unavailable` when `DOCUMENTS_ALLOW_UNSCANNED_DEV=false` or `APP_ENV=production`.
