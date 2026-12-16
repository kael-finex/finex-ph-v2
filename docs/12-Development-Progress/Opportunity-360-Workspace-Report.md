# FINEX.PH — 360° Opportunity Workspace Redesign Report

> **Branch:** `feature/accounting-financial-management-executive-intelligence`  
> **Scope:** Frontend UI/UX Refactor of `/opportunities/{id}` (`resources/js/pages/opportunities/show.tsx`)  
> **Backend Isolation:** Zero changes to backend authorization, `AppServiceProvider.php`, `HandleInertiaRequests.php`, `DocumentAuthorizationService.php`, or `OpportunityController.php`.

## 1. Modular Component Architecture
- `resources/js/components/opportunities/OpportunityRecordHeader.tsx`: Breadcrumb navigation, client/business identity, stage & outcome badges, requested amount (`PHP`), loan term, time in stage, next action, Source Forms link, stage transition selector, and Activity panel toggle.
- `resources/js/components/opportunities/OpportunityLifecycleStepper.tsx`: Connected 7-stage visual lending lifecycle (`For Schedule`, `Scheduled`, `Gather Complete Documents`, `For Approval`, `Processing Contract`, `Processing Insurance`, `Disbursement`) + `Lost` terminal indicator. Clicking a stage opens its corresponding section without mutating status.
- `resources/js/components/opportunities/OpportunityWorkspaceNavigation.tsx`: Grouped vertical navigation (`Summary`, `Credit Assessment`, `Loan Processing`, `Collaboration`) on desktop and a compact section `<select>` on mobile/tablet, with live counters, URL `?tab=...` deep linking, `popstate` support, and `localStorage` persistence.
- `resources/js/components/opportunities/OpportunityOverview.tsx`: Stage Action Center + 4-card 360° operational summary (`Application Summary`, `Document Readiness`, `Credit Assessment`, `Loan Processing & Operations`).
- `resources/js/components/opportunities/OpportunityDocumentWorkspace.tsx`: Dual Collected/Verified progress cards, search & pack/status filters, Expand/Collapse All, collapsible `Endorsement Pack`, `Completion Pack`, and `Industry-Specific Requirements`, and integrated `DocumentPreviewModal.tsx` gallery launch.
- `resources/js/components/opportunities/OpportunityActivityPanel.tsx`: Collapsible right-side Odoo-inspired Chatter panel with Next Action card, filter pills (`All`, `Workflow`, `Tasks`, `Notes`), chronological timeline, and quick internal note form.
