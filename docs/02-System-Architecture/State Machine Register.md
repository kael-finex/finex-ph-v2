---
doc_id: DOC-P2-SM-REG
title: State Machine Register
tags: [finex, phase-2, state-machines]
status: proposed
version: 1.0
---

# State Machine Register (12 Core State Machines)

All state transitions execute inside `DB::transaction()` via backed PHP 8.5 Enums and backend guard checks. **CAD closeout (`loan_applications.cad_closed`) is strictly independent of `loans.status`.**

| # | Entity / Machine | States | Key Guards & Terminal States |
|---|---|---|---|
| 1 | **Loan Application** | `draft`, `endorsed`, `returned_incomplete`, `in_verification`, `in_analysis`, `compliance_certified`, `committee_pending`, `approved`, `declined`, `client_accepted`, `documenting`, `booked`, `cad_closed` | `returned_incomplete` loops to `endorsed`; `cad_closed` does not close `Loan` |
| 2 | **Credit Assessment** | `pending_intake`, `checklist_passed`, `pulling_data`, `investigating`, `analyzing`, `assessment_complete` | Blocks `analyzing` if `STEP-0003` incomplete |
| 3 | **Credit Committee Decision** | `queued_for_tuesday`, `deferred_next_week`, `on_agenda`, `approved`, `approved_with_conditions`, `declined` | Requires AML (`STEP-0009`) & Compliance (`STEP-0015`) |
| 4 | **Client Acceptance** | `pending_email`, `sent_awaiting_reply`, `accepted_written`, `expired_or_withdrawn` | Blocks `STEP-0023` until `accepted_written` |
| 5 | **Loan Documentation** | `pending_prep`, `prepared`, `signed`, `notarized`, `uploaded_archived` | Cannot enter `prepared` without `accepted_written` |
| 6 | **Disbursement** | `draft`, `pending_approval`, `approved`, `releasing`, `disbursed`, `reversed`, `failed` | Maker != Checker; `UQ(idempotency_key)` |
| 7 | **Loan Account** | `booked`, `active`, `past_due`, `restructured`, `fully_paid`, `legal_endorsed`, `written_off` | Independent of `LoanApplication.cad_closed` |
| 8 | **Repayment Obligation** | `scheduled`, `reminded`, `due`, `paid`, `partially_paid`, `overdue`, `extended` | Updated atomically on payment allocation |
| 9 | **Cheque (PDC)** | `collected`, `encoded`, `in_custody`, `deposit_requested`, `deposited`, `cleared`, `returned_bounced`, `held_extended`, `pulled_out`, `replaced` | Requires 2-signature `DepositRequest` for `deposit_requested` |
| 10 | **Collection Case** | `opened_track_a`, `repayment_arranged`, `penalties_cleared`, `resolved_normal_cycle`, `escalated_track_b`, `legal_notified_2nd_bounce`, `legal_endorsed` | Mandatory `NoticeOfDishonor`; 30d no-progress gate |
| 11 | **Extension Request** | `submitted`, `under_screening`, `rejected_screening`, `pending_finance_approval`, `declined`, `conditionally_approved`, `awaiting_fee`, `fee_confirmed`, `pull_out_requested`, `client_confirmed`, `hold_confirmed`, `records_updated`, `completed`, `lapsed` | -7d cutoff; 0 fee on decline; auto-lapses at -5d if unpaid |
| 12 | **Legal Endorsement** | `pending_endorsement`, `endorsed_to_legal`, `under_counsel_review`, `remedy_selected`, `closed` | Counsel determines BP 22 / small claims / estafa |

## Related
- [[Workflow Engine Design]]
- [[Database Schema Specification]]
