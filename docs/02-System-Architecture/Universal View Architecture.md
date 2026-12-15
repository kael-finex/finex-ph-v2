---
doc_id: DOC-P3-VIEW-001
title: Universal View Architecture
tags: [finex, views, architecture]
status: proposed
version: 1.0
---

# Universal View Architecture

Provides a reusable view-switching system (`ViewSwitcher`) across all Finex modules:
- **Supported View Types:** `kanban`, `list`, `form`, `calendar`, `activity`, `graph`, `pivot`, `dashboard`, `timeline`.
- **Filter Preservation:** Switching views preserves active search, filters, sorting, and `group_by` parameters in Inertia URL query state.
- **Persistent Preferences:** Personal default view, collapsed columns, and saved filters persist via `user_view_preferences` and `saved_filters` (Phase 4+).
- **Authorization:** View availability and aggregated counts are filtered server-side before rendering.

## Related
- [[Module View Availability Matrix]]
- [[Universal Kanban Architecture]]
- [[Saved Filters and Preferences]]
