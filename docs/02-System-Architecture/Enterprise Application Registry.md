---
title: Enterprise Application Registry
tags: [finex, phase-6.1, registry]
date: 2026-12-15
---

# Enterprise Application Registry

Maintained centrally in `EnterpriseAuthorizationService::applicationCatalog()` and exposed via `auth.applications`:
- **Dashboard & Executive:** My Workspace (`/dashboard`), Executive Dashboard (`/executive/dashboard`), Organization Chart (`/organization/chart`), Reports & Analytics (`/reports`)
- **CRM & Sales:** CRM & Leads (`/crm/leads`), Clients & Borrowers (`/lending/clients`)
- **Credit Assessment:** Credit Assessment (`/lending/dashboard`), Loan Applications (`/lending/applications`), Industry Checklists (`/lending/checklists`)
- **Loan Management:** Loan Servicing & Disbursement (`/lending/servicing`)
- **Collections:** Collections & PDCs (`/collections`)
- **Accounting, Legal, Compliance & Ops:** Accounting & GL (`/accounting`), Legal & Formal Demand (`/legal`), Compliance & Data Privacy (`/compliance`), Enterprise Operations (`/operations`)
- **Workflow & Collaboration:** Workflow Instances, Workflow Definitions, My Work & Tasks, Approval Inbox, Document Vault, Activity Calendar, SLA & TAT Monitor, Saved Views, Notifications
- **Administration:** Admin Dashboard (`/admin`), User Management, Roles, Permissions, Departments, Positions, Audit Logs, Security Events, Access Diagnostics (`/admin/access-diagnostics`), System Settings
