# Credit Workflow Transition Matrix

| Transition concern | Server-side control | Evidence |
|---|---|---|
| CAD return to CRO | Existing handoff status and required reason | `LoanApplicationService::cadIntakeDecision` |
| Mandatory document gate | Existing workflow document verification | `WorkflowTransitionService` |
| Executive exception | Exact instance, step and transition match; CEO/COO only | `CreditWorkflowOverrideService`, `Milestone1ControlsTest` |
| Compliance/AML | Never permitted in override missing list | Protected requirement rejection test |
| Insurance/release | Never permitted in override target | Protected target rejection in service |
| Investigation scheduling | Active investigator, future Manila date, no overlap | `InvestigationSchedulingService` |
| Stale workflow card | Version lock and row lock | Existing workflow regression suite |
