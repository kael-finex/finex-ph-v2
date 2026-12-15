---
doc_id: DOC-DATA-CDM-001
title: Conceptual Data Model
tags: [finex, phase-1, data-model]
status: proposed
version: 1.0
---

# Conceptual Data Model

> [!NOTE]
> Conceptual entities only. No database migrations or physical tables are created in Phase 1.

```mermaid
erDiagram
    CLIENT ||--o{ BUSINESS : owns
    CLIENT ||--o{ LOAN_APPLICATION : submits
    LOAN_APPLICATION ||--o{ APPLICATION_BORROWER : includes
    LOAN_APPLICATION ||--o{ APPLICATION_DOCUMENT : contains
    LOAN_APPLICATION ||--o{ WORKFLOW_INSTANCE : tracks
    LOAN_APPLICATION ||--o| LOAN : "books into"
    LOAN ||--o{ REPAYMENT_OBLIGATION : schedules
    LOAN ||--o{ CHEQUE : "secured by"
    AR_PROJECTION_CYCLE ||--o{ AR_PROJECTION_ITEM : lists
    CHEQUE ||--o{ EXTENSION_REQUEST : "may request"
    CHEQUE ||--o{ CHEQUE_RETURN : "may bounce"
    CHEQUE_RETURN ||--o{ COLLECTION_CASE : opens
    COLLECTION_CASE ||--o| LEGAL_ENDORSEMENT : "may endorse"
```

## Related
- [[Data Entity Register]]
- [[Financial Data Integrity Requirements]]
- [[Preliminary Data Dictionary]]
