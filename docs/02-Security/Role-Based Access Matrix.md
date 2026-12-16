# Role-Based Access Matrix (Official 9 Roles)

| Capability / Workspace | Dev | CEO | COO | Sales Mgr | CRO | User | CAD | CI | HR |
|---|---|---|---|---|---|---|---|---|---|
| Admin / Users / Roles / Settings | Full | — | — | — | — | — | — | — | — |
| Industry Checklist Config | Edit/Draft | Approve/Publish | — | — | — | — | — | — | — |
| Executive Dashboard | — | Full | Full | — | — | — | — | — | — |
| Leads Pipeline (`/crm/leads`) | — | View | View | Team | Assigned/Team | Assigned Only | — | — | — |
| Lead-to-Opportunity Conversion | — | — | — | Yes | Yes | Assigned Only | — | — | — |
| Opportunities (`/opportunities`) | — | `For Approval` | `For Approval` | View | View | — | Schedule/Docs/Contract/Ins/Disb | Schedule/Docs | `Processing Insurance` |
| Document Verification (`documents.review`) | — | — | — | — | Upload Only | Upload Only | Verify/Reject | Verify | Upload Only |
| Business/Financial Approval Gates | Blocked | Yes | Yes | — | — | — | — | — | — |


## Simplified Role-Based Sidebar & Quick Create
- **Centralized Catalog:** `EnterpriseAuthorizationService::applicationCatalog()` & `resolveAvailableApplications()` group navigation into 4 minimal sections (`Workspace`, `CRM`, `Lending`, `Management`), hiding `Executive & Governance`, `Enterprise Operations`, and the redundant `Applications (N)` launcher.
- **Role-Aware Quick Create:** `QuickCreateMenu` displays only permitted creation actions (`New Lead`, `New Client`, `New Task`, `Upload Document`, `Provision User`) and hides itself when no creation actions are permitted (`CEO`, `COO`).
- **Stage-Filtered Canonical Links:** `Investigations` (`/opportunities?stage=scheduled`), `Contracts` (`/opportunities?stage=contracted`), `Insurance` (`/opportunities?stage=awaiting_insurance`), and `Disbursement` (`/opportunities?stage=for_disbursement`) filter the canonical Opportunities pipeline without duplicating records.


## Phase 8.3.2 implementation update (2026-12-16)

Developer has no automatic business authority or unrelated document access. HR/CI receive category-limited Opportunity projections and canonical record scopes. Self role changes and technical executive grants are refused; approved role combinations/grant authority remain pending. See [[Phase 8.3.2 Developer Authorization Report]].
