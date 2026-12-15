---
doc_id: DOC-P2-DIAG-001
title: Architecture Diagrams
tags: [finex, phase-2, diagrams, mermaid]
status: proposed
version: 1.0
---

# Architecture Diagrams (21 Obsidian-Compatible Mermaid Diagrams)

## 1. System Context
```mermaid
flowchart LR
    U[Internal Staff: CRO, CAD, CCO, Finance, Collections, Legal] -->|HTTPS| FINEX[Finex Modular Monolith]
    B[Borrowers / Clients] -->|Email / Approved Messaging| FINEX
    FINEX --> EXT[Credit Bureaus, Insurance, Banking, Regulatory]
```

## 2. Application Containers
```mermaid
flowchart TD
    APACHE[Apache 2.4.68 HTTPS] --> PHP[Laravel 13 + Inertia v3]
    APACHE --> REVERB[Laravel Reverb :8080]
    PHP --> DB[(MariaDB 11.8.10)]
    PHP --> REDIS[(Redis 7.4.2)]
    QUEUE[Queue Worker / Horizon] --> DB
    QUEUE --> REDIS
    QUEUE --> REVERB
```

## 3. Modular Monolith Architecture
```mermaid
flowchart TD
    UI[React 19 + Inertia Pages] --> CTRL[Thin Controllers + FormRequests]
    CTRL --> ACT[Actions & Domain Services]
    ACT --> POL[Policies, Gates & SoD]
    ACT --> MOD[Eloquent Models -> MariaDB]
    ACT --> EVT[Post-Commit Events -> Queue / Reverb]
```

## 4. Domain Dependencies
```mermaid
flowchart LR
    ID[1-2 Identity & Org] --> ORIG[3-4 Client & App]
    ORIG --> CAD[5-7 CAD, Compliance, CRECOM]
    CAD --> BOOK[8-11 Insurance, Docs, Booking, Disbursement]
    BOOK --> COL[12-15 Cheques, Collections, Extensions, Legal]
    ID --> PLAT[16-20 Docs, Workflow, Comms, Reports, Audit]
```

## 5. Master Database ERD
```mermaid
erDiagram
    USERS ||--o{ DEPARTMENT_MEMBERSHIPS : belongs
    CLIENTS ||--o{ LOAN_APPLICATIONS : submits
    LOAN_APPLICATIONS ||--o| LOANS : books
    LOANS ||--o{ REPAYMENT_OBLIGATIONS : schedules
    LOANS ||--o{ CHEQUES : secured_by
    CHEQUES ||--o{ EXTENSION_REQUESTS : requests
    CHEQUES ||--o{ CHEQUE_RETURNS : bounces
    CHEQUE_RETURNS ||--o| COLLECTION_CASES : opens
```

## 6. Credit Assessment ERD
```mermaid
erDiagram
    LOAN_APPLICATIONS ||--o{ ENDORSEMENTS : has
    LOAN_APPLICATIONS ||--o{ CREDIT_REPORTS : pulls
    LOAN_APPLICATIONS ||--o{ CREDIT_INVESTIGATIONS : conducts
    LOAN_APPLICATIONS ||--o{ COMPLIANCE_SCREENINGS : screens
    LOAN_APPLICATIONS ||--o{ FINANCIAL_ASSESSMENTS : analyzes
    COMMITTEE_MEETINGS ||--o{ COMMITTEE_DECISIONS : records
```

## 7. Loan and Repayment ERD
```mermaid
erDiagram
    LOANS ||--o{ DISBURSEMENTS : releases
    LOANS ||--o{ REPAYMENT_SCHEDULES : has
    REPAYMENT_SCHEDULES ||--o{ REPAYMENT_OBLIGATIONS : contains
    LOANS ||--o{ PAYMENTS : receives
    PAYMENTS ||--o{ PAYMENT_ALLOCATIONS : allocates
```

## 8. Collections ERD
```mermaid
erDiagram
    AR_PROJECTION_CYCLES ||--o{ AR_PROJECTION_ITEMS : includes
    AR_PROJECTION_CYCLES ||--o{ DEPOSIT_REQUESTS : generates
    DEPOSIT_REQUESTS ||--o{ DEPOSIT_REQUEST_APPROVALS : signs
    COLLECTION_CASES ||--o{ COLLECTION_ACTIVITIES : logs
    COLLECTION_CASES ||--o| LEGAL_ENDORSEMENTS : escalates
```

## 9. Workflow Engine ERD
```mermaid
erDiagram
    WORKFLOW_DEFINITIONS ||--o{ WORKFLOW_VERSIONS : versions
    WORKFLOW_VERSIONS ||--o{ WORKFLOW_STEPS : defines
    WORKFLOW_VERSIONS ||--o{ WORKFLOW_INSTANCES : runs
    WORKFLOW_INSTANCES ||--o{ WORKFLOW_TASKS : assigns
    WORKFLOW_INSTANCES ||--o{ WORKFLOW_TRANSITIONS : logs
```

## 10. RBAC ERD
```mermaid
erDiagram
    USERS ||--o{ MODEL_HAS_ROLES : assigned
    ROLES ||--o{ ROLE_HAS_PERMISSIONS : grants
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : granted_to
    USERS ||--o{ TEMPORARY_DELEGATIONS : delegates
```

## 11. Document Management ERD
```mermaid
erDiagram
    DOCUMENT_TYPES ||--o{ APPLICATION_DOCUMENTS : classifies
    APPLICATION_DOCUMENTS ||--o{ DOCUMENT_VERSIONS : versions
    APPLICATION_DOCUMENTS ||--o{ DOCUMENT_REVIEWS : reviews
    PHYSICAL_FILE_LOCATIONS ||--o{ PHYSICAL_FILE_MOVEMENTS : tracks
```

## 12. Authentication Sequence
```mermaid
sequenceDiagram
    User->>Fortify: Login + Passkey / 2FA
    Fortify->>DB: Verify credentials & session
    DB-->>User: Authenticated Inertia session
```

## 13. Authorization Sequence
```mermaid
sequenceDiagram
    Request->>Controller: Action request
    Controller->>Policy: authorize(user, record)
    Policy->>SoD: Check role, dept, record & SoD
    SoD-->>Controller: Allow or 403 Forbidden
```

## 14. Financial Approval Sequence
```mermaid
sequenceDiagram
    Maker->>DB: Create pending financial record
    Checker->>Policy: Validate Maker != Checker
    Policy->>DB: Commit approval + AuditLog
```

## 15. Disbursement Sequence
```mermaid
sequenceDiagram
    SK->>Service: Release with idempotency_key
    Service->>DB: BEGIN + SELECT FOR UPDATE + UQ(idempotency_key)
    DB-->>Service: COMMIT + AuditLog
    Service-->>Reverb: ShouldBroadcastAfterCommit(LoanDisbursed)
```

## 16. Concurrent Payment Handling
```mermaid
sequenceDiagram
    Req1->>DB: INSERT payment (idempotency_key K)
    Req2->>DB: INSERT payment (idempotency_key K)
    DB-->>Req1: Committed
    DB-->>Req2: UQ constraint rejects duplicate
```

## 17. Dual-Signature Approval
```mermaid
sequenceDiagram
    FinanceAdmin->>DB: Prepare DepositRequest (Signer 1)
    CollectionsAcct->>DB: Countersign (CHECK prepared_by <> countersigned_by)
    DB-->>Finance: Approved for Due-Date Deposit
```

## 18. Redis Queue Architecture
```mermaid
flowchart LR
    APP[Laravel App] -->|Dispatch| REDIS[(Redis Queues: high, notifications, default)]
    REDIS --> WIN[Windows: queue:work]
    REDIS --> LIN[Linux: Laravel Horizon]
    WIN --> MAIL[Idempotent Jobs & Mail]
```

## 19. WebSocket Architecture
```mermaid
sequenceDiagram
    DB->>Event: DB::afterCommit()
    Event->>Reverb: Broadcast minimal payload
    Reverb->>Channel: Authorize routes/channels.php
    Channel-->>Echo: Push UUID & status to authorized client
```

## 20. Deployment Topology
```mermaid
flowchart TD
    EXT[HTTPS Client] --> APACHE[Apache TLS Reverse Proxy]
    APACHE --> FPM[PHP-FPM Laravel 13]
    APACHE --> REV[Reverb :8080]
    FPM --> DB[(MariaDB / MySQL)]
    FPM --> RD[(Redis)]
    HOR[Linux Horizon] --> RD
```

## 21. Backup and Recovery Architecture
```mermaid
flowchart LR
    DB[(MariaDB)] -->|Daily Encrypted Dump| BKP[(Off-Host Encrypted Backup)]
    PRIV[Private Document Disk] -->|Incremental Encrypted Sync| BKP
    BKP -->|Quarterly Restore Drill| VER[Verified Recovery]
```

## Related
- [[Domain Architecture]]
- [[Database Schema Specification]]
- [[Deployment Architecture]]
