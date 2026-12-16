# Old-to-New Role Migration Report

**Migration:** `2026_12_16_010000_add_is_active_and_archived_at_to_roles_table.php`
**Seeder:** `OfficialRolesSeeder.php`

## Summary
- **Non-Destructive Archival:** Added `is_active` and `archived_at` columns to `roles`. All 9 official roles are `is_active = true`, `archived_at = null`. All obsolete roles from the superseded 22-role structure are marked `is_active = false`, `archived_at = <timestamp>`.
- **Zero Data Loss:** No historical user accounts, `model_has_roles`, `role_has_permissions`, `audit_logs`, or business records were deleted. No users were automatically escalated to higher privileges.
- **Operational Guard:** Obsolete roles are excluded from Quick Login (`FortifyServiceProvider`), User Provisioning, and Role Assignment (`UserManagementController` validates `is_active = true`).

## Role Mapping Reference
| Previous Role (Archived) | New Official Role / Disposition | Notes |
|---|---|---|
| `System Administrator`, `Security Administrator`, `IT Technician`, `Admin2` | **Developer** | Consolidated technical administration under Dev without business approval powers |
| `Chief Executive Officer`, `Executive Approver` | **Chief Executive Officer** | Retains executive oversight and `For Approval` decision authority |
| `Chief Operating Officer` | **Chief Operating Officer** | Retains executive oversight and `For Approval` decision authority |
| `Client Relations Officer`, `Marketing Associate` | **Client Relations Officer** / **Sales Manager** | Consolidated under Sales & Lead workflow |
| `CAD Manager`, `Internal CAD Officer`, `External CAD Officer`, `Credit Analyst`, `Loan Documentation Officer` | **Credit Assessment Department** / **Credit Investigator** | Mapped to CAD and Credit Investigator per `TARGET.docx` |
| `HR Manager` | **Human Resources** | Retains HR + `Processing Insurance` stage authority |
| `Finance Manager`, `Finance Approver`, `Collection Officer`, `Collections Accounting Officer`, `Compliance Officer`, `Legal Counsel`, `Credit Committee Approver`, `Office Admin` | **Archived** | Historical records preserved; downstream Accounting/Compliance/Legal ownership flagged in [[Master Open Questions Register]] |
