# Frappe-to-Laravel Requirement Mapping

The supplied guide is a business workflow reference. FINEX remains Laravel/Inertia; no Frappe or ERPNext installation is authorized.

| Guide concept | FINEX mapping | Rule |
|---|---|---|
| CRM Lead / Deal | `Lead`, `LoanApplication`, `PipelineTransitionService` | Keep the existing CRM conversion boundary |
| Before-save gate | Domain transition services and server-side controller authorization | Never enforce only in React |
| CRM Uploaded Document | Lead/application checklist and private document services | Preserve scan and authorization gates |
| Return reason and count | Opportunity return-to-leads service, activities and audit logs | Reason required; no silent mutation |
| Site visit report | Investigation models/services and calendar scheduling | Restrict to assigned investigator |
| CRM Approval / Gate Override | Existing committee/approval infrastructure | CEO/COO only; immutable evidence; policy approval required |
| CRM Loan | Loan account and servicing models | Create only at authorized release |
| Loan Payment child rows | Repayment schedules and payment transactions | Use authoritative persisted records |
| Post-Dated Cheque | Cheque/custody models and collection services | Unique active cheque; automatic deposit date |
| Collection Case | Collection/cheque bounce domain | Open on confirmed bounce; notify authorized collections |
| Notifications and daily lists | Notifications, queues and calendar services | External messages remain disabled during QA |
