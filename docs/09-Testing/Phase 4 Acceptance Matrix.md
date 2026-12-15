# Phase 4 Acceptance Matrix

Related: [[Phase 4 Completion Report]], [[Phase 4 Browser Verification Report]], [[FINEX Corporate Branding Guidelines]], [[Home]]

| ID | Capability | Verification Method | Status | Evidence |
|---|---|---|---|---|
| P4-01 | Official FINEX.PH Logo Assets & Optimization | Pillow inspection + HTTP 200 + Playwright | Verified | `finex-logo-full.webp` (953×237), `finex-logo-icon.webp` (160×237), `BrandingAndHeadTest` |
| P4-02 | Favicons, Manifest & Contextual Page Titles | PHPUnit + Playwright | Verified | `BrandingAndHeadTest`, `Integrated Lending Management System \| FINEX.PH` |
| P4-03 | Single Authenticated Shell & Expandable Sidebar | Playwright (`76px` ↔ `252px`) + reload | Verified | `verify_report.json` (`collapsed_width: 76`, `expanded_width: 252`, persisted) |
| P4-04 | Light & Dark Theme Support | Playwright + `dark` class toggle | Verified | `03-dashboard-collapsed-light.png`, `05-dashboard-dark.png` |
| P4-05 | Responsive Layouts (1920 to 390 px) | Playwright across 6 viewports | Verified | `overflow_x: false` on 1920, 1440, 1280, 1024, 768, 390 |
| P4-06 | Universal Workflow Engine & Kanban Board | PHPUnit + Playwright | Verified | `WorkflowEngineAndKanbanTest`, `/workflows/instances` |
| P4-07 | Tasks, Approvals, Documents, Activities & SLA | PHPUnit + Playwright | Verified | `ApprovalsDocumentsCollaborationSlaTest`, all routes HTTP 200 |
| P4-08 | RBAC & Segregation of Duties | PHPUnit + Playwright (`403` on `/admin/audit-logs`) | Verified | `RbacAndSegregationOfDutiesTest`, System Admin blocked from audit logs |
| P4-09 | Dependency Security Audits | `composer audit` + `npm.cmd audit --omit=dev` | Verified | 0 advisories / 0 vulnerabilities |
| P4-10 | PHPUnit Regression Suite | `php artisan test` | Verified | 72 tests: 61 passed (237 assertions), 11 skipped starter-kit tests |
| P4-11 | TypeScript & Vite Production Build | `npm.cmd run types:check` + `npm.cmd run build` | Verified | 0 TS errors; 2,356 modules built |
| P4-12 | Live WSS Browser Broadcast via Apache TLS Proxy | Playwright + Reverb + Apache `8443` | Verified | `envkit-cli.exe` Apache restarted; `wss://finex.test:8443` handshake (`101 Switching Protocols`), `private-departments.3` & `private-users.{id}` subscriptions, and live `WorkflowSynchronized` delivery verified across 2 authenticated MFA sessions |
