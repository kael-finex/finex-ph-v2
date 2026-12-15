---
doc_id: DOC-P3-MIG-001
title: Database Migration Report
tags: [finex, phase-3, database, migrations]
status: active
version: 1.0
---

# Database Migration Report

Executed non-destructively on local MariaDB `11.8.10` (`finex` database):
1. `2026_12_15_124449_create_permission_tables` (Spatie `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`)
2. `2026_12_15_130000_add_account_lifecycle_columns_to_users_table` (`uuid`, `account_status`, `must_change_password`, `mfa_enforced`, `activation_token_hash`, `activation_expires_at`, `activated_at`, `suspended_at`, `disabled_at`, `last_login_at`, `failed_login_attempts`, `locked_until`)
3. `2026_12_15_130100_create_organization_tables` (`departments`, `positions`, `employee_profiles`, `department_memberships`, `department_assignment_histories`)
4. `2026_12_15_130200_create_governance_and_security_tables` (`approval_authorities`, `temporary_delegations`, `security_events`, `audit_logs`, `app_settings`, `notifications`)
5. `2026_12_15_130300_update_audit_user_fk_to_null_on_delete` (`nullOnDelete()` on `security_events.user_id` and `audit_logs.actor_id`)

## Related
- [[Database Schema Specification]]
- [[Phase 3 Completion Report]]
