---
doc_id: DOC-DD-PRE-001
title: Preliminary Data Dictionary
tags: [finex, phase-1, data-dictionary]
status: proposed
version: 1.0
---

# Preliminary Data Dictionary

> [!NOTE]
> Conceptual attributes only; physical column types and constraints will be defined in Phase 2 database design.

| Entity | Key Conceptual Attributes | Classification |
|---|---|---|
| `Loan Application` | `application_id`, `client_id`, `business_id`, `workflow_version`, `current_stage`, `current_phase`, `current_step`, `endorsement_pack_status`, `completion_pack_status` | Internal / Restricted |
| `Loan` | `loan_id`, `application_id`, `principal_amount`, `status`, `disbursed_at`, `cad_closed_at` | Restricted Financial |
| `Disbursement` | `disbursement_id`, `loan_id`, `idempotency_key`, `amount`, `approved_by`, `disbursed_by`, `status` | Restricted Financial |
| `Cheque (PDC)` | `cheque_id`, `loan_id`, `cheque_number`, `bank`, `amount`, `scheduled_deposit_date`, `custody_status`, `disposition` | Restricted Financial |
| `Extension Request` | `extension_id`, `cheque_id`, `received_at`, `decision_status`, `decided_at`, `fee_status`, `new_deposit_date` | Internal / Financial |
| `Collection Case` | `case_id`, `loan_id`, `cheque_return_id`, `track` (`A`\|`B`), `bounce_count`, `legal_notified_at`, `legal_endorsed_at` | Restricted |

## Related
- [[Data Entity Register]]
- [[Conceptual Data Model]]
- [[Data Classification]]
