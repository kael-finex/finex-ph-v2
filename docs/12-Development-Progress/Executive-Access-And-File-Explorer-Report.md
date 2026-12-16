# Executive Organization-Wide Viewing & Universal Company File Explorer Report

**Date:** 2026-12-16  
**Branch:** `feature/accounting-financial-management-executive-intelligence`  
**Scope:** Executive organization-wide business visibility for CEO & COO (without technical administration or unrestricted modification) and centralized Google Drive-style Company File Explorer (`/files`) for all 9 official roles.

## 1. Executive Viewing & Sidebar Architecture
- Updated `database/seeders/OfficialRolesSeeder.php` to grant `Chief Executive Officer` and `Chief Operating Officer` organization-wide viewing permissions (`crm.view`, `clients.view`, `loan-applications.view`, `credit-verifications.view`, `credit-investigations.view`, `financial-assessments.view`, `insurance.view`, `loan-documentation.view`, `loan-computations.view`, `disbursements.view`, `servicing.view`, `collections.view`, `accounting.view`, `accounting.reports.view`, `audit-logs.view`, `chatter.view`) while keeping technical administration (`users.*`, `roles.*`, `permissions.*`, `settings.*`, `security-events.*`, `industries.manage`) and arbitrary Lead/Opportunity editing (`crm.create`, `crm.update`, `loan-applications.update`) restricted.
- Retained `loan-applications.transition` on CEO/COO for authorized `for_approval -> contracted` executive approval gates in `App\Domain\Pipeline\PipelineTransitionService` and `App\Http\Controllers\Lending\OpportunityController`.
- Updated `App\Domain\Auth\EnterpriseAuthorizationService::applicationCatalog()` and `resources/js/lib/app-registry.ts` to expose `File Explorer` (`/files`) under `Workspace` for all 9 official roles and expose all authorized business modules for CEO & COO.

## 2. Universal Company File Explorer (`/files`)
- **Migration:** `database/migrations/2026_12_16_150000_create_file_explorer_metadata_tables.php` (`document_folders`, `document_stars`, `document_shares`, and `display_name`, `archived_at`, `archived_by`, `virtual_folder_id` on `documents`).
- **Models & Services:**
  - `app/Models/DocumentFolder.php`, `app/Models/DocumentStar.php`, `app/Models/DocumentShare.php`, and updated `app/Models/Document.php`.
  - `app/Domain/Documents/DocumentAuthorizationService.php`: Tightened `isRestrictedLeadUser()` so `Client Relations Officer` cannot bypass Lead-level subject authorization by guessing document IDs.
  - `app/Domain/Documents/FileExplorerService.php`: Permission-scoped search, virtual business/client/department folders, batch-loaded metadata (zero N+1), server-side pagination, and `Starred` folder resolution.
  - `app/Http/Controllers/Documents/FileExplorerController.php` & `routes/web.php`: `/files` routes + `/workflows/documents` redirect to `/files`, reusing `PrivateDocumentService` and `WorkflowSynchronized` post-commit broadcasts.
- **Frontend UI:**
  - `resources/js/pages/files/index.tsx`, `resources/js/components/files/FileExplorerSidebar.tsx`, `resources/js/components/files/FileDetailsPanel.tsx`, and `DocumentPreviewModal.tsx`.

## 3. Classification Summary
- **PASS:** CEO/COO org-wide business viewing, tech-admin exclusion, `/files` access for all 9 roles, record-level authorization & search isolation, virtual folders, Grid/List persistence, File Details Panel, `DocumentPreviewModal`, Starred files & folders, `types:check`, `vite build`, `composer audit`, `npm audit`, Playwright Desktop/Tablet/Mobile.
- **ENVIRONMENT BLOCKED:** Malware scanning remains `scanner_unavailable` in local Windows `envkit` (ClamAV not installed); UI displays `Scan: Scanner Unavailable` neutrally while preserving quarantine/verification gates.

## Related Notes
- [[Home]]
- [[Lead-360-Workspace-Report]]
- [[Phase 8.3 Completion Report]]
