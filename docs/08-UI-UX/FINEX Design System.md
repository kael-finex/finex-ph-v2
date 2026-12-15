---
doc_id: DOC-UI-DS-001
title: FINEX Design System
tags: [finex, design-system, ui-ux, tokens]
status: active
version: 1.0
---

# FINEX Design System

## 1. Global Layout & Navigation Architecture
- **Single Application Shell (`AppSidebarLayout`):** Rendered exclusively via Inertia's persistent `layout` resolver in `resources/js/app.tsx` (pages must **never** wrap themselves in `<AppLayout>` or `<AuthLayout>`).
- **Compact Navigation Rail (`NavigationRail`):** `76px` desktop icon rail (`bg-sidebar`, `border-r`), emerald `+` quick-create/launcher, Lucide outline icons with tooltips and `#E7F5F0` / `#0D9F80` active pill, and mobile `Sheet` drawer (`< md`).
- **Single Application Header (`AppSidebarHeader`):** `64px` (`h-16`) clean white surface (`bg-card border-b`) with breadcrumbs/title, Department Switcher, Light/Dark theme toggle, and Notification Bell.

## 2. Semantic Color & Typography Tokens (`resources/css/app.css`)
- **Light Mode (Default):** Background `#F6F6F6`, Card/Sidebar/Header `#FFFFFF`, Border `#E5E7EB`, Primary Text `#202020`, Secondary Text `#71717A`, Primary `#0D9F80` (hover `#087F68`, subtle `#E7F5F0`), Success `#15803D`, Warning `#B45309`, Danger `#DC2626`, Info `#2563EB`.
- **Dark Mode:** Background `#121416`, Sidebar/Header `#181B1E`, Card `#1C2024`, Elevated `#25292D`, Border `#30363D`, Primary Text `#F4F4F5`, Secondary Text `#A1A1AA`, Primary `#0D9F80`.
- **Typography:** Sans-serif (`Inter` / `Instrument Sans`), `tabular-nums` for financial/metric counts, `12px` radius (`0.75rem`) on cards.

## 3. Component & Accessibility Guidelines
- Reusable primitives: `PageHeader`, `MetricCard`, `EmptyState`, `ViewSwitcher`, `KanbanBoard`, `AppLauncher`.
- Responsive breakpoints verified at `1440px` and `390px`; keyboard-accessible Radix UI dialogs/menus and `@dnd-kit` sensors.

## Related
- [[Home]]
- [[Frontend Component Register]]
- [[UI UX Redesign Report]]


## Authentication Split-Layout Hero (`AuthSplitLayout`)
- **Desktop (`lg+`):** 50/50 split (`w-1/2` / `w-1/2`, `min-h-dvh`).
- **Left Hero Panel:** `h-dvh p-[20px]` framing a `rounded-[25px]` container (`920 × 1040` at `1920 × 1080`) with `public/images/branding/finex-login-hero.webp` (`object-cover object-center`) and bottom-left HTML white overlay (`px-[40px] pb-[40px]`): `"Empowering Businesses. Building Better Futures."` (`36–42px`) and `"Your trusted partner in business growth and financial solutions."` (`16–18px`).
- **Right Auth Panel:** Vertically and horizontally centered form (`max-w-[440px]`), official `AppLogo`, light/dark mode support, and local-only Quick Login modal.
