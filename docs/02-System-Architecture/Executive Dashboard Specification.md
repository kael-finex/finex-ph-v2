---
title: Executive Dashboard Specification
tags: [finex, phase-6, executive]
date: 2026-12-15
---

# Executive Dashboard Specification

Route: `/executive/dashboard` (`ExecutiveDashboardController@index`, guarded by `executive.dashboard`).

Real database-backed metrics:
- `total_clients`, `active_applications`, `pipeline_volume`, `pending_credit_decisions`
- `approved_loan_amount`, `released_loan_amount`, `outstanding_principal`, `outstanding_receivables`
- `upcoming_collections` (next 7 days), `overdue_installments`, `bounced_cheques`, `pending_extensions`
- `pending_handoffs`, `pending_approvals`, `compliance_escalations`, `active_legal_cases`, `sla_compliance_pct`
- `departments` (10 official departments with active membership counts), `committees`, `authorityRules` (`pending_configuration` until approved).
