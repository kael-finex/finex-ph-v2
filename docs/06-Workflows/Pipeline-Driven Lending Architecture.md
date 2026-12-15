---
title: Pipeline-Driven Lending Architecture
tags: [finex, pipeline, leads, opportunities, kanban]
date: 2026-12-15
---

# Pipeline-Driven Lending Architecture

## 1. Canonical Record Lifecycle
`Lead` (`/crm/leads`) -> transactional, idempotent conversion (`PipelineTransitionService::convertLeadToOpportunity`) -> `Client` + canonical `LoanApplication` / Opportunity (`/opportunities`, `/opportunities/{id}`) -> `DisbursementRequest` -> `LoanAccount` (`disbursed_outcome = 'disbursed'`).

## 2. Provisional Leads Stages (`pipeline_key = 'leads_provisional'`)
Configurable in `pipeline_stages` (`is_provisional = true`, awaiting final stakeholder confirmation):
1. `lead` (Lead)
2. `contacted` (Contacted)
3. `follow_up` (Follow-up)
4. `interested` (Interested)
5. `qualified` (Qualified)
6. `converted` (Converted)
7. `lost` (Lost — requires `lost_reason`)

## 3. Canonical Opportunities Stages (`pipeline_key = 'opportunities'`)
Exact company-provided order:
1. `new` (New)
2. `scheduled` (Scheduled)
3. `ongoing` (Ongoing)
4. `for_approval` (For approval)
5. `contracted` (Contracted — requires approval authority or approved CAM)
6. `awaiting_insurance` (Awaiting insurance)
7. `for_disbursement` (For disbursement — requires insurance if coming from `awaiting_insurance`)
8. `lost` (Lost — blocked if `disbursed_outcome !== null`)

Disbursed opportunities use `disbursed_outcome = 'disbursed'` and appear under the `Disbursed` filter without adding a 9th stage.
