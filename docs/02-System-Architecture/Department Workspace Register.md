---
title: Department Workspace Register
tags: [finex, phase-6, workspaces]
date: 2026-12-15
---

# Department Workspace Register

| Workspace | Route | Required Permission | Controller |
|---|---|---|---|
| Executive Management & CEO | `/executive/dashboard` | `executive.dashboard` | `ExecutiveDashboardController` |
| Interactive Organization Chart & Board | `/organization/chart` | `departments.view` / `executive.dashboard` | `OrganizationChartController` |
| Sales & CRM Pipeline | `/crm/leads` | `crm.view` | `CrmLeadController` |
| Client Management | `/lending/clients` | `clients.view` | `ClientController` |
| Credit Assessment & Origination | `/lending/dashboard`, `/lending/applications` | `loan-applications.view` | `CreditAssessmentController`, `LoanApplicationController` |
| Industry Checklist Catalog | `/lending/checklists` | `loan-applications.view` | `ChecklistCatalogController` |
| Origination Source Forms | `/lending/applications/{id}/forms` | `loan-applications.view` | `OriginationExtendedController` |
| Loan Servicing & Disbursement | `/lending/servicing` | `servicing.view` | `LoanServicingController` |
| Collections, PDCs & Extensions | `/collections` | `collections.view` | `CollectionController` |
| Accounting & General Ledger | `/accounting` | `accounting.view` | `OperationsController` |
| Legal & Formal Demand | `/legal` | `legal.view` | `OperationsController` |
| Compliance & Data Privacy | `/compliance` | `compliance-screenings.view` | `OperationsController` |
| Enterprise Ops (HR, Mktg, IT, Comms) | `/operations` | `hr.view` / `marketing.view` / `it.view` | `OperationsController` |
| Reports & Analytics | `/reports` | `reports.view` | `ReportsAnalyticsController` |
