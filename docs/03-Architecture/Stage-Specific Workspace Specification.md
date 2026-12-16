# Stage-Specific Workspace Specification

## Design Principle
- **Two Primary Commercial Kanban Boards:** `Leads` (`/crm/leads`) and `Opportunities` (`/opportunities`).
- **Single Canonical Detail Workspace:** Clicking any Lead or Opportunity card opens `/crm/leads/{id}` or `/opportunities/{id}`, prioritizing a **Current Stage Focus** banner and contextual actions while preserving all historical tabs.
- **Stage-Filtered Navigation:** Role-specific sidebar links (`Investigations`, `Contracts`, `Insurance`, `Disbursement`) filter `/opportunities?stage=...` without duplicating records.
