---
doc_id: DOC-P2-DOM-001
title: Domain Architecture
tags: [finex, phase-2, architecture, domains]
status: proposed
version: 1.0
---

# Domain Architecture (20 Consolidated Domains)

Consolidates the 45 Phase 1 logical modules (`MOD-01`–`MOD-45`) into **20 acyclic bounded domains** inside the Laravel 13 + Inertia.js v3 modular monolith. Cross-domain communication uses explicit Application Services/Actions and Domain Events—never direct cross-domain Eloquent writes or circular dependencies.

| # | Domain | Consolidated Modules | BRs & Steps | Core Entities | App Services | AuthZ Boundary | Dependencies | Events & Integrations | Financial Tx Boundary | AC |
|---|---|---|---|---|---|---|---|---|---|---|
| 1 | **Identity & Access Management** | `MOD-01`, `MOD-03` | `BR-0016` | `User`, `Role`, `Permission`, `Delegation` | `AuthService`, `RoleAssignmentService` | `users.manage`, `roles.manage` | None (Core) | `UserRoleChanged`, Fortify/Passkeys/2FA | None | `SEC-0003`, `0004` |
| 2 | **Organization & Department Management** | `MOD-02` | `BR-0016` | `Department`, `Position`, `DepartmentMembership` | `DepartmentService` | `departments.manage` | Domain 1 | `DepartmentMembershipUpdated` | None | `SEC-0004` |
| 3 | **Client & Borrower Management** | `MOD-04`–`06` | `BR-0001`, `0005` | `Client`, `Business`, `Borrower`, `ApplicationBorrower` | `ClientProfileService` | `clients.view/manage`, PII masking | Domains 1–2 | `ClientProfileUpdated` | None | `AC-0001` |
| 4 | **Loan Application Management** | `MOD-07`, `09` | `BR-0001`–`0003`, `STEP-0001`–`0004` | `LoanApplication`, `Endorsement`, `PhysicalFileCustody` | `EndorsementService`, `ApplicationService` | `loan-applications.*`, dept scope | Domains 1–3, 16–17 | `ApplicationEndorsed`, `ApplicationReturned` | Blocks cost logging until `STEP-0003` | `AC-0001` |
| 5 | **Credit Assessment** | `MOD-10`–`15`, `17` | `BR-0005`, `STEP-0006`–`0008`, `0010`–`0014` | `CreditReport`, `CreditInvestigation`, `VerificationRecord`, `FinancialAssessment` | `CreditPullService`, `InvestigationService`, `AnalysisService` | `credit-assessment.review`, CI privacy | Domains 3–4, 16–17 | `InvestigationCompleted`, Credit Bureaus/eKYC | None | `AC-0002`, `0003` |
| 6 | **Compliance & Risk** | `MOD-16` | `BR-0006`, `STEP-0009`, `0015`, `0033` | `ComplianceScreening`, `ComplianceCertification`, `RegulatoryReport` | `AmlScreeningService`, `ComplianceReviewService` | `compliance.screen` (SoD from CAD) | Domains 3–5, 16–17 | `AmlScreened`, `ComplianceCertified`, AMLA/CIC | None | `AC-0002`, `0003` |
| 7 | **Credit Committee & Approvals** | `MOD-18`, `20` | `BR-0007`–`0008`, `STEP-0016`, `0018`–`0022` | `CommitteeMeeting`, `CommitteeDecision`, `LoanApproval`, `ClientAcceptance` | `CommitteeAgendaService`, `ClientAcceptanceService` | `credit-committee.approve` | Domains 4–6, 17–18 | `CommitteeDecided`, `ClientAccepted` | None | `AC-0004`, `0005` |
| 8 | **Insurance Management** | `MOD-19` | `BP-001 STEP-0005`, `0017`, `0025` | `InsuranceApplication`, `InsurancePolicy` | `InsuranceTrackingService` | `insurance.manage` | Domains 4, 7, 16 | `InsurancePolicyConfirmed`, Brokers | None | `AC-0001`, `0006` |
| 9 | **Loan Documentation** | `MOD-21`–`22`, `36` | `BR-0008`–`0010`, `STEP-0020`–`0024`, `0030`–`0032` | `LoanDocument`, `SigningRecord`, `PhysicalFileMovement` | `LoanDocumentService`, `NotarizationService` | `loan-documents.prepare` | Domains 4, 7, 16–17 | `LoanDocumentsSigned`, `FileArchived` | None | `AC-0005`, `0007` |
| 10 | **Loan Booking & Servicing** | `MOD-23`, `25`–`26` | `BR-0009`–`0010`, `STEP-0028`, `0034` | `Loan`, `RepaymentSchedule`, `RepaymentObligation` | `LoanBookingService`, `ScheduleService` | `loans.view/manage` | Domains 4, 7, 9, 11 | `LoanBooked`, `LoanClosed` | Schedule creation in atomic tx | `AC-0006`, `0007` |
| 11 | **Finance & Disbursement** | `MOD-24`, `28` | `BR-0009`, `0011`, `STEP-0021`, `0026`–`0027`, `0035`, `0042`–`0043` | `Disbursement`, `ArProjectionCycle`, `ArProjectionItem`, `DepositRequest` | `DisbursementService`, `ArProjectionService` | `disbursements.prepare/approve/release` (SoD) | Domains 7–10, 12, 20 | `LoanDisbursed`, `ArCycleGenerated`, `DepositRequested` | **Atomic DB tx + idempotency + maker-checker** | `AC-0006`, `0008` |
| 12 | **Repayment & Cheque Management** | `MOD-27`, `32`–`33` | `BR-0009`, `0013`–`0015`, `STEP-0029`, `0043`, `0053`, `0056`, `0059` | `Cheque`, `ChequeCustody`, `ChequeDeposit`, `ChequeReturn`, `Payment`, `PaymentAllocation`, `Penalty` | `ChequeRegisterService`, `PaymentPostingService` | `cheques.*`, `deposit-requests.*` (2-sig SoD) | Domains 10–11, 20 | `ChequeReturned`, `PaymentPosted` | **Atomic DB tx + idempotency + controlled reversals** | `AC-0008`, `0010` |
| 13 | **Collections Management** | `MOD-29`, `31` | `BR-0012`–`0015`, `STEP-0036`–`0041`, `0053`–`0061` | `CollectionCase`, `CollectionActivity`, `RepaymentArrangement` | `CollectionReminderService`, `PostDueService` | `collections.assign/service` | Domains 10–12, 14, 18 | `CollectionCaseOpened`, `NoticeOfDishonorIssued` | Schedule updates synced to AR | `AC-0008`, `0010` |
| 14 | **Extension Management** | `MOD-30` | `BR-0014`, `STEP-0044`–`0052` | `ExtensionRequest`, `ExtensionDecision`, `ExtensionFee`, `ChequeHoldRequest` | `ExtensionScreeningService`, `ExtensionApprovalService` | `extensions.screen/approve` (SoD) | Domains 11–13, 18, 20 | `ExtensionApproved`, `ExtensionLapsed` | **Atomic fee settlement & hold confirmation** | `AC-0009` |
| 15 | **Legal Endorsement** | `MOD-34` | `BR-0015`, `STEP-0060`, `0062` | `LegalNotification`, `LegalEndorsement` | `LegalEscalationService` | `legal-endorsements.endorse` | Domains 6, 13, 16, 20 | `LegalNotified`, `LegalEndorsed` | None (counsel determines remedy) | `AC-0010` |
| 16 | **Document Management** | `MOD-08`, `35` | `BR-0002`, `0003` | `DocumentType`, `ApplicationDocument`, `DocumentVersion`, `DocumentReview` | `PrivateDocumentService`, `ChecklistService` | `documents.download`, private disk | Domains 1–2, 20 | `DocumentUploaded`, `DocumentDownloaded` | None | `AC-0001` |
| 17 | **Workflow & Task Management** | `MOD-37`–`39` | `BR-0001`, `0016` | `WorkflowDefinition`, `WorkflowVersion`, `WorkflowInstance`, `WorkflowTask`, `WorkflowTransition` | `WorkflowEngineService`, `TatMonitorService` | Backend gate enforcement | Domains 1–2, 18, 20 | `StepTransitioned`, `SlaBreached` | None | `AC-0001`–`0010` |
| 18 | **Notifications & Communications** | `MOD-40`–`41` | `BR-0012` | `Notification`, `CommunicationLog` | `NotificationDispatcher`, `CommunicationLogService` | Private Reverb channel auth | Domains 1–2 | Email / Viber / WhatsApp / Reverb | None | `AC-0008` |
| 19 | **Reporting & Analytics** | `MOD-42` | `STEP-0033`–`0034` | Read-only SQL views / projections | `DashboardQueryService`, `ReportExportService` | `reports.export` (audited) | Domains 4–15, 20 | `ReportExported` | Read-only | — |
| 20 | **Audit & Security Administration** | `MOD-43`–`45` | `BR-0016` | `AuditLog`, `SecurityEvent` | `AuditLogger`, `SecurityMonitorService` | `audit-logs.view` (append-only) | Domain 1 | `SecurityAlertRaised` | Immutable append-only log | `SEC-0009` |

## Related
- [[Home]]
- [[Proposed Module Register]]
- [[Application Directory Structure]]
- [[Architecture Traceability Matrix]]
