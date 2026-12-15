---
doc_id: DOC-P3-EXP-001
title: Enterprise Application Experience
tags: [finex, enterprise-ux, odoo-inspired, loandisk-inspired]
status: proposed
version: 1.0
---

# Enterprise Application Experience

Finex delivers a unified, modular-monolith enterprise experience inspired functionally by **Odoo** (application launcher, universal view switching, Kanban boards, record chatter) and **LoanDisk** (integrated borrower, loan, schedule, payment, cheque, and collection workspaces), while retaining **100% original Finex branding, RBAC, and multi-layer security**.

## Core Pillars
1. **Single Modular Monolith:** One Laravel 13 + Inertia.js v3 + React 19 application; no separate workflow engines per module.
2. **Universal View System:** Consistent `Kanban`, `List`, `Form`, `Calendar`, `Activity`, `Graph`, `Pivot`, `Dashboard`, and `Timeline` views per module.
3. **Workflow-Driven Kanban:** Dynamic columns driven by approved `workflow_definitions` / `workflow_steps`, never hardcoded independently per module.
4. **Integrated Lending Workspaces:** End-to-end linkage across Borrowers, Applications, Credit Assessments, Loans, Schedules, Payments, Cheques, Collections, Extensions, and Legal Endorsements.

## Related
- [[Home]]
- [[Universal View Architecture]]
- [[Universal Kanban Architecture]]
- [[Updated Development Roadmap]]
