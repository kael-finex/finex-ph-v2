---
doc_id: DOC-P3-DEPT-001
title: Department Management
tags: [finex, phase-3, organization, departments]
status: active
version: 1.0
---

# Department Management

- **Tables:** `departments`, `positions`, `employee_profiles`, `department_memberships`, `department_assignment_histories`.
- **Seeded Departments (10 via `DepartmentSeeder`):** `DEPT-EXEC`, `DEPT-CR`, `DEPT-CAD`, `DEPT-COMP`, `DEPT-FIN`, `DEPT-LDOC`, `DEPT-COL`, `DEPT-LEG`, `DEPT-ADM`, `DEPT-IT`.
- **Deletion Protection:** `Department::deleting` and `Position::deleting` throw `LogicException` if dependent records exist, backed by `restrictOnDelete()` FKs.

## Related
- [[Department Register]]
- [[RBAC Implementation]]
