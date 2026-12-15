# Phase 8.2 Completion Report — Official Leads Pipeline Update

**Branch:** `feature/phase-8.2-official-leads-pipeline`

## Summary of Changes
- **Migration & Seeder:** Added `stage_entered_at` to `leads`, non-destructively migrated legacy stages (`lead` → `new`, `follow_up`/`interested` → `contacted`) with `AuditLog` preservation (`2026_12_15_200000_update_leads_to_official_six_stages.php`), deactivated obsolete stage keys in `PipelineStageSeeder`, and configured the 6 official visible Leads stages (`New`, `Contacted`, `Qualified`, `Requirements Collected`, `Complete`, `Converted / Won`) plus `Lost`.
- **Backend Gate & Filters:** Updated `PipelineTransitionService` to block manual drag to `converted`, enforce core Endorsement Pack collection (`E01`, `E02`, `E03`, `E26`) when advancing to `requirements_collected`/`complete`, and enforce the `complete` stage gate on `convertLeadToOpportunity`. Updated `CrmLeadController` with `outcome` filtering (`active`, `converted`, `lost`, `all`) and checklist progress counts.
- **Frontend UI:** Updated `crm/leads/index.tsx` and `crm/leads/show.tsx` with the 6-column Kanban board, outcome filter tabs, enriched card metadata, `Mark as Lost` dialog, `Complete`-gated `Convert to Opportunity`, and `[data-testid="lead-converted-banner"]`.


## Phase 8.2 UI/UX Addendum
- **Full-Height Kanban & Independent Column Scroll:** Updated `KanbanBoard.tsx`, `crm/leads/index.tsx`, and `opportunities/index.tsx` so both Leads and Opportunities Kanban boards fill the remaining viewport height (`h-[calc(100dvh-13.5rem)]`), each column scrolls vertically inside `CardContent`, and the horizontal scrollbar stays pinned at the bottom of the workspace.
- **Fully Clickable Cards & Visual Hierarchy:** Updated `DraggableCard` in `KanbanBoard.tsx` with `router.visit(card.href)` on click/keyboard Enter, colored column top accent bars, and structured metadata (reference, priority, industry/department badge, assigned CRO, amount/docs/follow-up).
- **Modern Global Scrollbars & Dark Mode Fix:** Added thin global scrollbars and `color-scheme: dark` in `resources/css/app.css`, and switched `@theme` to `@theme inline` so Tailwind v4 resolves `.dark` custom properties across all surfaces (`bg-card`, `bg-background`, `bg-primary-subtle`, `text-foreground`, `text-card-foreground`).
- **Before/After Verification:** Verified on `https://finex.test` (`1440x900`) with `0` console errors across Light Mode, Dark Mode, Leads Kanban, and Opportunities Kanban, plus `php artisan test` (`100` tests: `89` passed, `11` skipped, `654` assertions), `npm.cmd run types:check`, and `npm.cmd run build`.
