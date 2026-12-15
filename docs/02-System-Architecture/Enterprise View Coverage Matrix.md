---
title: Enterprise View Coverage Matrix
tags: [finex, phase-6, views]
date: 2026-12-15
---

# Enterprise View Coverage Matrix

The reusable `EnterpriseViewShell` (`resources/js/components/enterprise/enterprise-view-shell.tsx`) and `ViewSwitcher` (`resources/js/components/view-switcher.tsx`) provide:
- **List View:** Sortable, searchable tabular records with column visibility toggles.
- **Kanban View:** Dynamic grouping by status/stage with record counters.
- **Graph View:** Real-time distribution bar chart by active grouping field.
- **Pivot View:** Count and percentage share aggregation table.
- **Calendar / Activity / Timeline Views:** Chronological record views keyed by date.
- **Export & Print:** Client CSV export (`EnterpriseViewShell`), server CSV stream (`/reports/export`), and print-friendly layout (`window.print()`).
