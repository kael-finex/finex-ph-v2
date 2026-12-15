---
doc_id: DOC-P3-SRCH-001
title: Advanced Search Architecture
tags: [finex, search, filtering]
status: proposed
version: 1.0
---

# Advanced Search Architecture

- **Server-Side Execution:** All search, filtering, grouping, sorting, and pagination execute server-side in MariaDB with indexed queries (never loading full borrower datasets into the browser).
- **Filter Dimensions:** Reference number, authorized record attributes, department, assigned user, workflow stage/phase, date ranges, priority, SLA status, approval status, and document completeness.
- **Authorization:** Every query applies `DepartmentMembership` and record-level Policy scopes **before** computing result rows, counts, or autocomplete suggestions.

## Related
- [[Saved Filters and Preferences]]
- [[Database Indexing Strategy]]
