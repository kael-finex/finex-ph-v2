---
doc_id: DOC-P3-FCR-001
title: Frontend Component Register
tags: [finex, frontend, components]
status: active
version: 1.0
---

# Frontend Component Register

## Implemented in Phase 3 (Shell & Foundation)
- `AppLayout`, `AppSidebar` (permission-aware), `AppSidebarHeader` (Department Switcher + Notification Bell + App Launcher)
- `AppLauncher` (`resources/js/components/app-launcher.tsx`) — Permission-aware application tiles
- `ViewSwitcher` (`resources/js/components/view-switcher.tsx`) — Reusable view-switching foundation preserving query filters
- `usePermissions` (`resources/js/hooks/use-permissions.ts`) — UI presentation helper

## Designed for Phase 4+ (Universal Kanban & Record Detail)
- `KanbanBoard`, `KanbanColumn`, `KanbanCard`, `KanbanCardHeader`, `KanbanCardMetadata`, `KanbanCardActions`
- `KanbanToolbar`, `KanbanFilters`, `KanbanSearch`, `KanbanStageCounter`, `KanbanEmptyState`, `KanbanLoadingState`
- `KanbanTransitionDialog`, `KanbanApprovalDialog`, `KanbanActivityIndicator`, `KanbanSlaIndicator`, `KanbanViewSwitcher`
- `RecordDetailShell`, `SmartButtonsBar`, `ChatterPanel`, `ActivityScheduler`

## Related
- [[Application Directory Structure]]
- [[Kanban Card Specification]]
- [[Application Launcher Architecture]]
