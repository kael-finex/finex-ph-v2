---
doc_id: DOC-P2-DB-LOG
title: Logical Data Model
tags: [finex, phase-2, database, logical-model]
status: proposed
version: 1.0
---

# Logical Data Model

Extends [[Conceptual Data Model]] and [[Data Entity Register]] into normalized 3NF logical entities with explicit missing relationships resolved:

1. **Identity & Organization:** `User` *--* `Department` (via `DepartmentMembership` with `Position`), `User` *--* `Role` / `Permission` (Spatie), `TemporaryDelegation` (grantor -> grantee with validity window).
2. **Origination & Parties:** `Client` 1--* `Business`, `Client` 1--* `LoanApplication`, `LoanApplication` *--* `Borrower` (via `ApplicationBorrower` distinguishing Primary/Co-Borrower/Business).
3. **Documents & Physical Custody:** `DocumentType` 1--* `ApplicationDocument` 1--* `DocumentVersion` 1--* `DocumentReview`; `PhysicalFileLocation` (CRAM/Storage) 1--* `PhysicalFileMovement`.
4. **Assessment, Compliance & Committee:** `LoanApplication` 1--* `Endorsement`, `CreditReport`, `CreditInvestigation`, `VerificationRecord`, `ComplianceScreening`, `FinancialAssessment`, `InsuranceApplication`; `CommitteeMeeting` 1--* `CommitteeDecision`.
5. **Approval, Booking & Disbursement:** `LoanApplication` 1--1 `LoanApproval` 1--1 `ClientAcceptance`, 1--* `LoanDocument` 1--* `SigningRecord`, 1--0..1 `Loan` 1--* `Disbursement` (with unique `idempotency_key`).
6. **Schedules, Cheques & Pre-Due:** `Loan` 1--* `RepaymentSchedule` 1--* `RepaymentObligation`, `Loan` 1--* `Cheque` 1--* `ChequeCustodyRecord` / `ChequeDeposit` / `ChequeReturn`; `ArProjectionCycle` 1--* `ArProjectionItem`; `DepositRequest` 1--* `DepositRequestApproval` (2 distinct signers).
7. **Extensions, Payments & Collections:** `Cheque` 1--* `ExtensionRequest` 1--0..1 `ExtensionDecision` / `ExtensionFee` / `ChequeHoldRequest`; `Loan` 1--* `Payment` 1--* `PaymentAllocation`; `ChequeReturn` 1--1 `CollectionCase` 1--* `CollectionActivity`, `LegalNotification`, 0..1 `LegalEndorsement`.
8. **Workflow, Comms & Audit:** `WorkflowDefinition` 1--* `WorkflowVersion` 1--* `WorkflowStep` / `WorkflowInstance` 1--* `WorkflowTask` / `WorkflowTransition`; `Notification`, `CommunicationLog`, `AuditLog` (append-only).

## Related
- [[Conceptual Data Model]]
- [[Proposed Physical Data Model]]
- [[Database Schema Specification]]
