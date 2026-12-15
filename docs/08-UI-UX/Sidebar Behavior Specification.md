# Sidebar Behavior Specification

Related: [[FINEX Corporate Branding Guidelines]], [[FINEX Design System]], [[Phase 4 Browser Verification Report]], [[Home]]

## 1. Desktop Navigation Rail (`NavigationRail`)
- **Collapsed State (Default):** `76px` width (`w-[76px]`), `data-sidebar-state="collapsed"`, centered `AppLogo variant="icon" size="md"`, circular `+` `QuickCreateMenu`, icon-only primary navigation items with right-side tooltips, `AppLauncher`, `Settings`, `Expand` button (`PanelLeftOpen`), and user avatar menu.
- **Expanded State:** `252px` width (`w-[252px]`), `data-sidebar-state="expanded"`, `AppLogo variant="full" size="sm"` + `Collapse` button (`PanelLeftClose`), full-width `QuickCreateMenu`, icon + label navigation items, `Applications`, `Settings`, and user identity card.
- **Transition & Persistence:** Smooth `transition-[width] duration-200 ease-out` with no content jumping. State persists in `localStorage` (`finex.sidebar.expanded`) and cookie (`sidebar_state=expanded|collapsed`) without requiring a database migration.

## 2. Mobile Navigation Drawer (`MobileNavigationDrawer`)
- Triggered below `md` (`< 768px`) from `AppSidebarHeader`.
- Displays `AppLogo variant="full" size="sm"` in the drawer header and closes automatically on route navigation.
- Verified at `390 × 844` with zero horizontal overflow (`scrollWidth === 390`).

## 3. Adaptive Content Width (`PageContainer`)
- `resources/js/components/page-container.tsx` provides `narrow` (`max-w-4xl`), `standard` (`max-w-[1440px]`), `wide` (`max-w-[1680px]`), and `full` (`w-full`) widths inside `<main className="flex w-full flex-1 flex-col">`.
