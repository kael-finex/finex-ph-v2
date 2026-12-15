---
doc_id: DOC-P2-DIR-001
title: Application Directory Structure
tags: [finex, phase-2, architecture, directory-structure]
status: proposed
version: 1.0
---

# Application Directory Structure (Modular Monolith)

Preserves the existing Laravel 13 + Inertia.js v3 + React 19 starter kit while organizing domain logic cleanly without unnecessary repository abstractions.

## Backend (`app/` — Proposed Domain & Laravel Structure)

```text
app/
├── Actions/
│   ├── Fortify/                  # Existing auth actions (preserved)
│   ├── CreditAssessment/         # Single-purpose actions (EndorseApplication, RecordChecklist, etc.)
│   ├── Finance/                  # PrepareDisbursement, ApproveDisbursement, ReleaseDisbursement
│   └── Collections/              # SubmitExtensionRequest, CountersignDepositRequest, etc.
├── Console/Commands/             # Scheduled idempotent jobs (AR cycle prep, reminders, extension lapse)
├── Domain/                       # Bounded domain services, enums, value objects (no HTTP/UI coupling)
│   ├── Identity/
│   ├── CreditAssessment/
│   ├── Compliance/
│   ├── LoanServicing/
│   ├── Finance/
│   ├── Collections/
│   ├── Workflow/
│   └── Audit/
├── Enums/                        # Backed PHP 8.5 enums for all 12 state machines & classifications
├── Events/                       # Domain & broadcast events (dispatched after DB::afterCommit)
├── Http/
│   ├── Controllers/              # Thin Inertia controllers (existing Settings/ + domain controllers)
│   ├── Middleware/               # Existing HandleAppearance, HandleInertiaRequests + RBAC/Audit
│   └── Requests/                 # FormRequests for strict server-side validation
├── Jobs/                         # Idempotent queued jobs (emails, notifications, SLA checks)
├── Listeners/                    # Audit logging & post-commit event handlers
├── Models/                       # Eloquent models with strict casts & relationships
├── Notifications/                # Laravel Notifications (Mail, Database, Broadcast)
├── Policies/                     # Laravel Policies enforcing record/dept/field/SoD rules
├── Providers/                    # AppServiceProvider, FortifyServiceProvider, AuthServiceProvider
└── ValueObjects/                 # Money (integer minor units / decimal string), IdempotencyKey
```

## Frontend (`resources/js/` — Proposed Structure)

```text
resources/js/
├── actions/                      # Existing Wayfinder generated actions (preserved)
├── components/
│   ├── ui/                       # Existing Radix + Tailwind v4 primitives (preserved)
│   ├── workflow/                 # Task inbox, gate badges, timeline, transition modals
│   ├── documents/                # Checklist viewer, private preview/download triggers
│   └── finance/                  # Dual-signature status, cheque register table, SOA summary
├── hooks/                        # Existing hooks + useReverbChannel, usePermissions (UI-only)
├── layouts/                      # Existing AppLayout, AuthLayout, SettingsLayout (preserved)
├── pages/
│   ├── auth/                     # Existing Fortify + Passkeys pages (preserved)
│   ├── settings/                 # Existing Profile/Security/Appearance pages (preserved)
│   ├── dashboards/               # Role-scoped dashboards (CAD, Finance, Collections, Compliance, Mgmt)
│   ├── applications/             # Origination, Credit Assessment, Committee, Signing
│   ├── loans/                    # Active loans, Disbursement, PDC Register
│   └── collections/              # AR Cycles, Pre-Due, Extensions, Post-Due, Legal Endorsements
├── routes/                       # Existing Wayfinder routes (preserved)
└── types/                        # Strict TypeScript interfaces for Inertia props & domain DTOs
```

## Related
- [[Domain Architecture]]
- [[Frontend Architecture]]
- [[Workflow Engine Design]]
