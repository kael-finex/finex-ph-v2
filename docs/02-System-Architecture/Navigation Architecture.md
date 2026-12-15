---
title: Navigation Architecture
tags: [finex, phase-6.1, navigation]
date: 2026-12-15
---

# Navigation Architecture

- **Single Rail (`NavigationRail`):** `76px` collapsed (icon-only FINEX emblem) / `252px` expanded (full FINEX.PH corporate logo), persisted via `finex.sidebar.expanded`.
- **Server-Authorized Grouping:** Consumes `auth.applications` from `HandleInertiaRequests`, grouped into expandable/collapsible sections with sidebar filter search, active route highlighting, scrollable menu, and `MobileNavigationDrawer`.
- **Application Launcher (`AppLauncher`):** Consumes the same `auth.applications` prop with category grouping, search, favorites, and recents.
