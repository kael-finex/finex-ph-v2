# Official Roles and Responsibilities (`TARGET.docx` Baseline)

**Status:** Active (Supersedes the previous 22-role enterprise architecture)
**Authoritative Source:** `TARGET.docx`

## Active Official Roles (9)
| # | Role | Primary Workspace | Core Responsibilities |
|---|---|---|---|
| 1 | **Developer** (`Dev`) | `/admin` | Technical owner & maintainer: system settings, user/role/permission admin, workflows, industry checklists, diagnostics, queues, WebSockets, logs. Does **not** bypass business/financial approval gates. |
| 2 | **Chief Executive Officer** (`CEO`) | `/executive/dashboard` | Enterprise oversight, `For Approval` Opportunity review & decision, executive governance & policy approvals. |
| 3 | **Chief Operating Officer** (`COO`) | `/executive/dashboard` | Enterprise oversight, `For Approval` Opportunity review & decision, operational governance. |
| 4 | **Sales Manager** | `/crm/leads` | Supervises Sales/CRO team, reviews Lead progress, manages Leads across `New` → `Converted / Won` / `Lost`. |
| 5 | **Client Relations Officer** (`CRO`) | `/crm/leads` | Lead intake, client communication, qualification, collecting initial Endorsement Pack requirements, and Lead-to-Opportunity conversion. |
| 6 | **User** | `/crm/leads` | Restricted operational intake role scoped strictly to Leads assigned to them (`assigned_cro_id = user.id`). |
| 7 | **Credit Assessment Department** (`CAD`) | `/opportunities` | `For Schedule`, `Scheduled`, `Gather complete documents`, `Processing Contract`, `Processing Insurance`, and `Disbursement` preparation for Accounting. |
| 8 | **Credit Investigator** | `/opportunities` | `For Schedule`, `Scheduled`, and `Gather complete documents` (CI scheduling, verification, remaining document collection, LTR/Memo support). |
| 9 | **Human Resources** (`HR`) | `/opportunities` | `Processing Insurance` alongside CAD, plus HR administration. |

## Related Notes
- [[Old-to-New Role Migration Report]]
- [[Role-Based Access Matrix]]
- [[Workflow Authorization Matrix]]
- [[Organization Structure]]
