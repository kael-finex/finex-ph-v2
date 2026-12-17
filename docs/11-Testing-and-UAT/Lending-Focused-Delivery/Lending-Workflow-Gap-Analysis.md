# Lending Workflow Gap Analysis

| Area | Current evidence | Classification | Next verification |
|---|---|---|---|
| Opportunity workflow | `OpportunityController`, `LoanApplicationController`, `PipelineTransitionService`; stage transitions and return-to-leads routes exist | Implemented but unverified | Browser workflow with approved roles and requirement gates |
| Credit Review | CAD dashboard, checklist review and transition routes exist | Partially implemented | Verify Review, return reasons, invalid-file explanation and audit history |
| Credit Investigation | Verification/investigation creation and scheduling routes exist | Implemented but unverified | Assigned-investigator scope, site-visit report and concurrency |
| Compliance and AML | Compliance screening domain/controller routes exist | Partially implemented | Confirm AML cleared, compliance completion and approval blocking |
| Credit memo and approval | Credit memo/committee decision services and approval routes exist | Partially implemented | CEO/COO decision, segregation of duties and override record |
| Loan computation | `LoanComputationService` and calculation route exist | Implemented but unverified | Reconcile exact Gelmar term-sheet example and policy assumptions |
| Contracts and insurance | Contract and insurance routes/components exist | Implemented but unverified | Signed-document and policy-upload gates |
| Release and disbursement | Disbursement routes/services exist | Implemented but unverified | Release approval, idempotency, reference and loan-account handoff |
| Loan servicing | `LoanServicingService`, schedules, payment recording and servicing pages exist | Partially implemented | Persisted schedule/payment lifecycle and controlled reversals |
| PDC management | Cheque routes/models and collection controller exist | Partially implemented | Deposit-date rule, uniqueness, clearing and bounced status |
| Collections | Collection dashboard, projections, extensions and bounce routes exist | Partially implemented | Four deposit-date tabs, daily call list, cases and overdue states |
| Settlement | Servicing/collection primitives exist; complete closure evidence unavailable | Missing or unverified | Full-paid status, security-cheque return and audit trail |
| Basic lending accounting | Lending accounting, AR/AP and treasury routes/services exist | Implemented but unverified | Confirm shared authoritative payment/posting records |
| Full ERP accounting | GL administration, corporate statements and bank reconciliation exist in code | Deferred | Not a December 30 acceptance gate |
