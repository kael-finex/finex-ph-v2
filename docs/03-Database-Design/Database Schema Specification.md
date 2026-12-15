---
doc_id: DOC-P2-DB-SPEC
title: Database Schema Specification
tags: [finex, phase-2, database, schema]
status: proposed
version: 1.0
---

# Database Schema Specification (73 Proposed Tables)

> [!NOTE]
> Proposed physical design only. Includes the 66 core tables plus 7 justified Enterprise UX, View Preference, and Collaboration tables (`Section 9`). Monetary columns use `DECIMAL(15,2)` (never `FLOAT`/`DOUBLE`).

## 1. Identity, Organization & RBAC (9 Tables)
| Table | Purpose | Key Columns & Types | Constraints & Indexes | Class / Retention / Deletion |
|---|---|---|---|---|
| `users` | Existing Fortify/Passkey users | `id` BIGINT PK, `uuid` CHAR(36), `name`, `email`, `password`, `two_factor_*`, `is_active` TINYINT(1) | `UQ(email)`, `UQ(uuid)`, `IDX(is_active)` | Restricted PII / `Q-0053` / Deactivate only (no hard delete) |
| `departments` | Enterprise departments | `id` BIGINT PK, `code` VARCHAR(20), `name` VARCHAR(120), `is_active` TINYINT(1) | `UQ(code)`, `UQ(name)` | Internal / Indefinite / Deactivate only |
| `positions` | Job positions | `id` BIGINT PK, `department_id` FK, `title` VARCHAR(120) | `FK(department_id)` | Internal / Indefinite / Deactivate only |
| `department_memberships` | User-dept-position mapping | `id` BIGINT PK, `user_id` FK, `department_id` FK, `position_id` FK, `is_primary` TINYINT(1) | `UQ(user_id, department_id)` | Internal / Audit / Soft-end |
| `roles` / `permissions` / `model_has_roles` / `model_has_permissions` / `role_has_permissions` | Spatie RBAC tables | Standard Spatie `BIGINT` PKs + `guard_name` | Standard Spatie `UQ` & `IDX` | Internal / Audit / Audited changes |
| `temporary_delegations` | Time-bounded role delegation | `id` BIGINT PK, `delegator_id` FK, `delegate_id` FK, `role_id` FK, `starts_at`, `ends_at`, `revoked_at` | `CHECK(delegator_id <> delegate_id)`, `IDX(delegate_id, ends_at)` | Restricted / `Q-0053` / Immutable |

## 2. Clients, Businesses & Borrowers (4 Tables)
| Table | Purpose | Key Columns & Types | Constraints & Indexes | Class / Retention / Deletion |
|---|---|---|---|---|
| `clients` | Primary client accounts | `id` BIGINT PK, `uuid` CHAR(36), `client_type` VARCHAR(30), `display_name` VARCHAR(200), `email`, `phone` | `UQ(uuid)`, `IDX(display_name)` | Restricted PII / `Q-0053` / No hard delete |
| `businesses` | Business profiles | `id` BIGINT PK, `client_id` FK, `business_name` VARCHAR(200), `tin` VARCHAR(50), `address` TEXT | `FK(client_id)`, `IDX(business_name)` | Restricted PII / `Q-0053` / No hard delete |
| `borrowers` | Individual borrowers | `id` BIGINT PK, `uuid` CHAR(36), `full_name` VARCHAR(200), `address` TEXT, `outside_metro_manila` TINYINT(1) | `UQ(uuid)` | Restricted PII / `Q-0053` / No hard delete |
| `application_borrowers` | Application-to-borrower roles | `id` BIGINT PK, `loan_application_id` FK, `borrower_id` FK, `role_type` ENUM(`business`,`borrower_1`,`borrower_2`) | `UQ(loan_application_id, borrower_id)` | Restricted PII / `Q-0053` / Restricted |

## 3. Loan Applications, Endorsements & Documents (8 Tables)
| Table | Purpose | Key Columns & Types | Constraints & Indexes | Class / Retention / Deletion |
|---|---|---|---|---|
| `loan_applications` | Core application record | `id` BIGINT PK, `uuid` CHAR(36), `reference_no` VARCHAR(40), `client_id` FK, `business_id` FK NULL, `requested_amount` DECIMAL(15,2), `status` VARCHAR(40), `current_stage` TINYINT, `current_phase` CHAR(1), `current_step` SMALLINT, `cad_closed_at` DATETIME NULL | `UQ(uuid)`, `UQ(reference_no)`, `IDX(status, current_phase)` | Restricted / `Q-0053` / No hard delete |
| `endorsements` | CRO-to-CAD handoffs (`STEP-0001`) | `id` BIGINT PK, `loan_application_id` FK, `endorsed_by` FK, `received_by` FK NULL, `electronic_folder_path` VARCHAR(255), `endorsed_at`, `received_at` NULL | `FK(loan_application_id)`, `IDX(endorsed_at)` | Internal / Audit / Immutable |
| `document_types` | Configurable doc catalog | `id` BIGINT PK, `code` VARCHAR(40), `name` VARCHAR(150), `pack_type` ENUM(`endorsement`,`completion`,`closeout`,`collection`), `is_required` TINYINT(1) | `UQ(code)` | Internal / Indefinite / Deactivate |
| `application_documents` | Uploaded/tracked documents | `id` BIGINT PK, `uuid` CHAR(36), `loan_application_id` FK, `document_type_id` FK, `status` VARCHAR(30), `current_version_id` BIGINT NULL | `UQ(uuid)`, `IDX(loan_application_id, document_type_id)` | Restricted / `Q-0053` / No hard delete |
| `document_versions` | Immutable file versions | `id` BIGINT PK, `application_document_id` FK, `version_no` INT, `disk` VARCHAR(40), `storage_path` VARCHAR(255), `sha256_hash` CHAR(64), `mime_type` VARCHAR(100), `size_bytes` BIGINT, `uploaded_by` FK | `UQ(application_document_id, version_no)` | Restricted / `Q-0053` / Immutable |
| `document_reviews` | Checklist & review history (`STEP-0003`) | `id` BIGINT PK, `application_document_id` FK, `reviewer_id` FK, `decision` ENUM(`approved`,`returned`,`missing`), `remarks` TEXT | `FK(application_document_id)` | Internal / Audit / Immutable |
| `physical_file_locations` | CRAM & storage bins (`STEP-0004`,`0032`) | `id` BIGINT PK, `location_code` VARCHAR(50), `location_type` ENUM(`cram`,`storage`), `description` VARCHAR(200) | `UQ(location_code)` | Internal / Indefinite / Deactivate |
| `physical_file_movements` | Physical custody chain | `id` BIGINT PK, `loan_application_id` FK, `location_id` FK, `moved_by` FK, `custodian_id` FK, `moved_at` | `IDX(loan_application_id, moved_at)` | Internal / Audit / Immutable |

## 4. Assessment, Compliance, Committee & Insurance (10 Tables)
| Table | Purpose | Key Columns & Types | Constraints & Indexes | Class / Retention / Deletion |
|---|---|---|---|---|
| `credit_reports` | CRIF/CIC/NFIS/BAP/LoanDex pulls (`STEP-0006`) | `id` BIGINT PK, `loan_application_id` FK, `subject_type` VARCHAR(30), `provider` VARCHAR(50), `pulled_by` FK, `pulled_at`, `summary_document_id` FK NULL | `IDX(loan_application_id, provider)` | Restricted / `Q-0053` / Immutable |
| `credit_investigations` | Internal & External/Virtual CI (`STEP-0008`,`0011`) | `id` BIGINT PK, `loan_application_id` FK, `ci_type` ENUM(`internal`,`external_business`,`external_residence`,`virtual`), `assigned_to` FK, `status` VARCHAR(30), `scheduled_at` NULL, `completed_at` NULL | `IDX(loan_application_id, ci_type)` | Restricted PII / `Q-0053` / No hard delete |
| `verification_records` | Bank & BPLO/Barangay verifications (`STEP-0010`,`0011`) | `id` BIGINT PK, `loan_application_id` FK, `verification_type` VARCHAR(40), `verified_by` FK, `status` VARCHAR(30), `findings` TEXT | `IDX(loan_application_id)` | Restricted / `Q-0053` / Immutable |
| `compliance_screenings` | AML/PEP/Sanctions/Court (`STEP-0009`) | `id` BIGINT PK, `loan_application_id` FK, `screening_scope` VARCHAR(40), `reviewer_id` FK, `status` VARCHAR(30), `screened_at` | `IDX(loan_application_id, status)` | Restricted / `Q-0053` / Immutable |
| `compliance_certifications` | Step 15 Compliance sign-off | `id` BIGINT PK, `loan_application_id` FK, `certified_by` FK, `status` ENUM(`certified`,`held`), `certified_at` | `IDX(loan_application_id)` | Restricted / `Q-0053` / Immutable |
| `financial_assessments` | Bank stmt, Borrowing, DSCR, Ratio (`STEP-0012`–`0014`) | `id` BIGINT PK, `loan_application_id` FK, `assessment_type` VARCHAR(40), `assessed_by` FK, `notes` TEXT, `completed_at` | `IDX(loan_application_id)` | Restricted Financial / `Q-0053` / Immutable |
| `committee_meetings` | Weekly Wednesday CRECOM (`STEP-0016`) | `id` BIGINT PK, `meeting_date` DATE, `tuesday_cutoff_at` DATETIME, `status` VARCHAR(30) | `UQ(meeting_date)` | Internal / `Q-0053` / No hard delete |
| `committee_decisions` | CRECOM decisions & conditions | `id` BIGINT PK, `committee_meeting_id` FK, `loan_application_id` FK, `decision` ENUM(`approved`,`deferred`,`declined`), `conditions` TEXT, `decided_at` | `UQ(committee_meeting_id, loan_application_id)` | Restricted / `Q-0053` / Immutable |
| `insurance_applications` | Insurance check & quote (`STEP-0005`,`0017`) | `id` BIGINT PK, `loan_application_id` FK, `provider_name` VARCHAR(120), `quote_amount` DECIMAL(15,2) NULL, `status` VARCHAR(30) | `IDX(loan_application_id)` | Internal / `Q-0053` / No hard delete |
| `insurance_policies` | Confirmed policy (`STEP-0025`) | `id` BIGINT PK, `loan_application_id` FK, `insurance_application_id` FK, `policy_no` VARCHAR(80), `confirmed_by` FK, `confirmed_at` | `UQ(policy_no)` | Internal / `Q-0053` / Immutable |

## 5. Approval, Signing, Loans & Disbursements (8 Tables)
| Table | Purpose | Key Columns & Types | Constraints & Indexes | Class / Retention / Deletion |
|---|---|---|---|---|
| `loan_approvals` | NOA, LCPS, TILA, DRF (`STEP-0019`–`0021`) | `id` BIGINT PK, `loan_application_id` FK, `approved_amount` DECIMAL(15,2), `notified_cro_at` DATETIME NULL | `UQ(loan_application_id)` | Restricted Financial / `Q-0053` / Immutable |
| `client_acceptances` | Mandatory written `APPROVED` (`STEP-0022`) | `id` BIGINT PK, `loan_application_id` FK, `email_sent_at`, `accepted_at` NULL, `evidence_document_id` FK NULL, `status` VARCHAR(30) | `IDX(loan_application_id, status)` | Restricted / `Q-0053` / Immutable |
| `loan_documents` | Prepared/signed/notarized docs (`STEP-0023`,`0030`) | `id` BIGINT PK, `loan_application_id` FK, `status` VARCHAR(30), `prepared_by` FK, `notarized_at` NULL | `IDX(loan_application_id)` | Restricted / `Q-0053` / Immutable |
| `signing_records` | Client signing attendance (`STEP-0024`) | `id` BIGINT PK, `loan_application_id` FK, `coordinated_by` FK, `signed_at` | `IDX(loan_application_id)` | Restricted / `Q-0053` / Immutable |
| `loans` | Active LMS loan accounts (`STEP-0028`) | `id` BIGINT PK, `uuid` CHAR(36), `loan_application_id` FK, `loan_number` VARCHAR(40), `principal_amount` DECIMAL(15,2), `status` VARCHAR(30), `booked_at` | `UQ(uuid)`, `UQ(loan_application_id)`, `UQ(loan_number)` | Restricted Financial / `Q-0053` / Never delete |
| `disbursements` | Atomic fund release (`STEP-0027`) | `id` BIGINT PK, `loan_id` FK, `idempotency_key` VARCHAR(100), `amount` DECIMAL(15,2), `prepared_by` FK, `approved_by` FK, `disbursed_by` FK, `status` VARCHAR(30), `disbursed_at` NULL | `UQ(idempotency_key)`, `CHECK(prepared_by <> approved_by)`, `IDX(loan_id, status)` | Restricted Financial / `Q-0053` / Never delete |
| `repayment_schedules` | Loan repayment schedule header | `id` BIGINT PK, `loan_id` FK, `version_no` INT, `is_active` TINYINT(1) | `UQ(loan_id, version_no)` | Restricted Financial / `Q-0053` / Immutable |
| `repayment_obligations` | Individual due installments | `id` BIGINT PK, `repayment_schedule_id` FK, `loan_id` FK, `due_date` DATE, `amount_due` DECIMAL(15,2), `amount_paid` DECIMAL(15,2) DEFAULT 0.00, `status` VARCHAR(30) | `IDX(loan_id, due_date)`, `IDX(status, due_date)` | Restricted Financial / `Q-0053` / Never delete |

## 6. Cheques, AR Projections & Deposit Requests (7 Tables)
| Table | Purpose | Key Columns & Types | Constraints & Indexes | Class / Retention / Deletion |
|---|---|---|---|---|
| `cheques` | PDC Master Register (`STEP-0029`, `E9`) | `id` BIGINT PK, `uuid` CHAR(36), `loan_id` FK, `repayment_obligation_id` FK NULL, `cheque_number` VARCHAR(40), `bank_name` VARCHAR(100), `amount` DECIMAL(15,2), `scheduled_deposit_date` DATE, `status` VARCHAR(30) | `UQ(uuid)`, `IDX(scheduled_deposit_date, status)`, `IDX(loan_id)` | Restricted Financial / `Q-0053` / Never delete |
| `cheque_custody_records` | Physical cheque custody & holds | `id` BIGINT PK, `cheque_id` FK, `custodian_id` FK, `action` VARCHAR(30), `acted_at` | `IDX(cheque_id, acted_at)` | Restricted / Audit / Immutable |
| `cheque_deposits` | Clearing submissions (`BP-002 STEP-0043`) | `id` BIGINT PK, `cheque_id` FK, `deposit_request_id` FK, `deposit_date` DATE, `clearing_status` VARCHAR(30), `cleared_at` NULL | `IDX(deposit_date, clearing_status)` | Restricted Financial / `Q-0053` / Immutable |
| `cheque_returns` | Bounced cheque events (`BP-004 STEP-0053`) | `id` BIGINT PK, `cheque_id` FK, `cheque_deposit_id` FK, `return_reason` VARCHAR(150), `returned_at` DATE | `UQ(cheque_deposit_id)`, `IDX(returned_at)` | Restricted Financial / `Q-0053` / Immutable |
| `ar_projection_cycles` | 4 monthly cycles (`2nd, 10th, 17th, 25th`) | `id` BIGINT PK, `cycle_month` CHAR(7), `deposit_date` DATE, `projection_report_date` DATE, `status` VARCHAR(30) | `UQ(deposit_date)` | Internal Financial / `Q-0053` / Immutable |
| `ar_projection_items` | Cheques/obligations in cycle | `id` BIGINT PK, `ar_projection_cycle_id` FK, `cheque_id` FK, `disposition` ENUM(`pending`,`deposit`,`hold`,`extended`) | `UQ(ar_projection_cycle_id, cheque_id)` | Internal Financial / `Q-0053` / No hard delete |
| `deposit_requests` & `deposit_request_approvals` | Dual-signature deposit request (`STEP-0042`) | `deposit_requests`: `id` PK, `ar_projection_cycle_id` FK, `prepared_by` FK, `countersigned_by` FK NULL, `status`; `deposit_request_approvals`: `id` PK, `deposit_request_id` FK, `signer_id` FK, `signature_order` TINYINT, `signed_at` | `CHECK(prepared_by <> countersigned_by)`, `UQ(deposit_request_id, signer_id)` | Restricted Financial / Audit / Immutable |

## 7. Extensions, Payments, Penalties & Collections (11 Tables)
| Table | Purpose | Key Columns & Types | Constraints & Indexes | Class / Retention / Deletion |
|---|---|---|---|---|
| `extension_requests` | Written requests (`BP-003 E1`) | `id` BIGINT PK, `uuid` CHAR(36), `cheque_id` FK, `loan_id` FK, `received_at` DATETIME, `cutoff_at` DATETIME, `status` VARCHAR(30) | `UQ(uuid)`, `IDX(cheque_id, status)` | Internal Financial / `Q-0053` / No hard delete |
| `extension_decisions` | Finance Mgr 24h decision (`E3`) | `id` BIGINT PK, `extension_request_id` FK, `decided_by` FK, `decision` ENUM(`approved`,`declined`), `decided_at` | `UQ(extension_request_id)` | Internal Financial / `Q-0053` / Immutable |
| `extension_fees` | Fee settlement (`E5`) | `id` BIGINT PK, `extension_request_id` FK, `idempotency_key` VARCHAR(100), `amount` DECIMAL(15,2), `due_at` DATETIME, `paid_at` NULL, `status` VARCHAR(30) | `UQ(idempotency_key)`, `UQ(extension_request_id)` | Restricted Financial / `Q-0053` / Never delete |
| `cheque_hold_requests` | Pull-out & hold confirmation (`E6`,`E8`) | `id` BIGINT PK, `extension_request_id` FK, `cheque_id` FK, `confirmed_by` FK NULL, `confirmed_at` NULL | `UQ(extension_request_id)` | Internal Financial / `Q-0053` / Immutable |
| `payments` | Borrower payments (`STEP-0056`,`0059`) | `id` BIGINT PK, `uuid` CHAR(36), `loan_id` FK, `idempotency_key` VARCHAR(100), `amount` DECIMAL(15,2), `payment_channel` VARCHAR(40), `status` VARCHAR(30), `paid_at` | `UQ(uuid)`, `UQ(idempotency_key)`, `IDX(loan_id, paid_at)` | Restricted Financial / `Q-0053` / Never delete (use reversals) |
| `payment_allocations` | Allocation to principal/penalty/fee | `id` BIGINT PK, `payment_id` FK, `repayment_obligation_id` FK NULL, `allocation_type` VARCHAR(30), `amount` DECIMAL(15,2) | `IDX(payment_id)` | Restricted Financial / `Q-0053` / Never delete |
| `penalties` | Bounced cheque / late penalties | `id` BIGINT PK, `loan_id` FK, `cheque_return_id` FK NULL, `amount` DECIMAL(15,2), `status` VARCHAR(30) | `IDX(loan_id, status)` | Restricted Financial / `Q-0053` / Never delete |
| `repayment_arrangements` | Agreed partial-payment schedules (`BP-004`) | `id` BIGINT PK, `loan_id` FK, `collection_case_id` FK, `agreed_by` FK, `status` VARCHAR(30) | `IDX(loan_id, status)` | Restricted Financial / `Q-0053` / Immutable |
| `collection_cases` | Post-due cases (`BP-004`) | `id` BIGINT PK, `uuid` CHAR(36), `loan_id` FK, `cheque_return_id` FK, `track` ENUM(`A`,`B`), `bounce_count` INT, `assigned_to` FK, `first_bounce_at` DATE, `status` VARCHAR(30) | `UQ(uuid)`, `IDX(track, status)`, `IDX(first_bounce_at)` | Restricted / `Q-0053` / No hard delete |
| `collection_activities` | Notice of Dishonor, calls, field, LBC | `id` BIGINT PK, `collection_case_id` FK, `activity_type` VARCHAR(40), `performed_by` FK, `performed_at`, `notes` TEXT | `IDX(collection_case_id, performed_at)` | Restricted / Audit / Immutable |
| `legal_notifications` & `legal_endorsements` | 2nd bounce notice (`STEP-0060`) & 30d endorsement (`STEP-0062`) | `legal_notifications`: `id` PK, `collection_case_id` FK, `notified_at`; `legal_endorsements`: `id` PK, `collection_case_id` FK, `endorsed_by` FK, `endorsed_at`, `counsel_remedy` VARCHAR(50) NULL | `UQ(collection_case_id)` on `legal_endorsements` | Restricted Legal / `Q-0053` / Immutable |

## 8. Workflow Engine, Notifications & Audit (9 Tables)
| Table | Purpose | Key Columns & Types | Constraints & Indexes | Class / Retention / Deletion |
|---|---|---|---|---|
| `workflow_definitions` & `workflow_versions` | Versioned workflow templates | `workflow_definitions`: `id`, `code` (`WF-001`–`004`), `name`; `workflow_versions`: `id`, `workflow_definition_id` FK, `version_no` INT, `is_published` TINYINT(1) | `UQ(code)`, `UQ(workflow_definition_id, version_no)` | Internal / Indefinite / Never delete published |
| `workflow_steps` | 62 canonical step definitions | `id` BIGINT PK, `workflow_version_id` FK, `step_code` (`STEP-0001`–`0062`), `stage`, `phase`, `is_mandatory_gate` TINYINT(1) | `UQ(workflow_version_id, step_code)` | Internal / Indefinite / Immutable |
| `workflow_instances` | Active workflow executions | `id` BIGINT PK, `workflow_version_id` FK, `subject_type` VARCHAR(80), `subject_id` BIGINT, `current_step_id` FK, `status` VARCHAR(30) | `IDX(subject_type, subject_id)` | Internal / `Q-0053` / No hard delete |
| `workflow_tasks` | User/dept task inbox & TAT | `id` BIGINT PK, `workflow_instance_id` FK, `workflow_step_id` FK, `assigned_user_id` FK NULL, `assigned_department_id` FK, `due_at` DATETIME NULL, `status` VARCHAR(30) | `IDX(assigned_user_id, status)`, `IDX(due_at, status)` | Internal / `Q-0053` / No hard delete |
| `workflow_transitions` | Immutable step transition log | `id` BIGINT PK, `workflow_instance_id` FK, `from_step_id` FK NULL, `to_step_id` FK, `actor_id` FK, `transitioned_at` | `IDX(workflow_instance_id, transitioned_at)` | Audit / `Q-0053` / Immutable |
| `notifications` & `communication_logs` | In-app, email, Viber/WhatsApp logs | `notifications`: Laravel UUID PK; `communication_logs`: `id` PK, `channel`, `recipient_type`, `status`, `sent_at` | `IDX(created_at)`, `IDX(channel, status)` | Internal / `Q-0053` / Immutable |
| `audit_logs` | Immutable security & financial log | `id` BIGINT PK, `actor_id` FK NULL, `event_type` VARCHAR(80), `auditable_type` VARCHAR(80), `auditable_id` BIGINT, `old_values` JSON NULL, `new_values` JSON NULL, `ip_address` VARCHAR(45), `created_at` | `IDX(auditable_type, auditable_id)`, `IDX(actor_id, created_at)` | Restricted Audit / `Q-0053` / Append-only |

## 9. Enterprise UX, Preferences & Collaboration (7 Tables — Phase 4+)
| Table | Purpose | Key Columns & Types | Constraints & Indexes | Class / Retention / Deletion |
|---|---|---|---|---|
| `user_view_preferences` | Personal default views & collapsed columns | `id` BIGINT PK, `user_id` FK, `module_key` VARCHAR(60), `default_view` VARCHAR(30), `group_by` VARCHAR(60) NULL, `collapsed_columns` JSON NULL | `UQ(user_id, module_key)` | Internal / User-owned |
| `saved_filters` | Personal & shared filter presets | `id` BIGINT PK, `user_id` FK, `module_key` VARCHAR(60), `name` VARCHAR(100), `filter_payload` JSON, `is_favorite` TINYINT(1), `is_shared` TINYINT(1) | `IDX(user_id, module_key)` | Internal / User-owned |
| `record_followers` | Chatter followers per record | `id` BIGINT PK, `followable_type` VARCHAR(80), `followable_id` BIGINT, `user_id` FK | `UQ(followable_type, followable_id, user_id)` | Internal / Audit |
| `record_comments` | Sanitized chatter comments & mentions | `id` BIGINT PK, `commentable_type` VARCHAR(80), `commentable_id` BIGINT, `author_id` FK, `body` TEXT, `mentions` JSON NULL, `created_at` | `IDX(commentable_type, commentable_id)` | Internal / `Q-0053` / No hard delete |
| `record_activities` | Scheduled follow-up activities | `id` BIGINT PK, `activitable_type` VARCHAR(80), `activitable_id` BIGINT, `assigned_to` FK, `activity_type` VARCHAR(40), `summary` VARCHAR(255), `due_at` DATETIME, `status` VARCHAR(30) | `IDX(assigned_to, status, due_at)` | Internal / `Q-0053` / No hard delete |
| `tags` | Reusable operational tags | `id` BIGINT PK, `name` VARCHAR(60), `color` VARCHAR(20) | `UQ(name)` | Internal / Indefinite |
| `taggables` | Polymorphic tag assignments | `tag_id` FK, `taggable_type` VARCHAR(80), `taggable_id` BIGINT | `UQ(tag_id, taggable_type, taggable_id)` | Internal / Cascade |

## Related
- [[Logical Data Model]]
- [[Proposed Physical Data Model]]
- [[Database Indexing Strategy]]
- [[Database Migration Plan]]
