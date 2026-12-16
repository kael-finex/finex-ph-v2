# Phase 8.3.1 Functional Acceptance Matrix

**Branch:** `feature/phase-8.3.1-qa-remediation`

| Capability | Status | Verification Evidence |
|---|---|---|
| Leads 6-Stage Pipeline & Zero-Doc `Collect Requirements` Entry (`QA-006`) | **REGRESSION PASSED / AWAITING INDEPENDENT RETEST** | `LeadTransitionRegressionTest`, Browser pointer drag-and-drop |
| Shared `DocumentProgressService` (`QA-007`) | **REGRESSION PASSED / AWAITING INDEPENDENT RETEST** | `DocumentProgressServiceTest` (`2` tests, `9` assertions) |
| Kanban `DragOverlay` Portal, Scrollbars & Error Rollback (`QA-013`) | **REGRESSION PASSED / AWAITING INDEPENDENT RETEST** | Pointer drag & 6 responsive viewports (`0` console errors) |
| Disbursement Readiness Invariant (`QA-005`) | **REGRESSION PASSED / AWAITING INDEPENDENT RETEST** | `QaRemediationRegressionTest::test_qa005...` |
| Contract & Loan Documentation Workspace (`QA-012`) | **REGRESSION PASSED / AWAITING INDEPENDENT RETEST** | `opportunities/show.tsx`, `CreditAssessmentController::updateDocumentation`, Browser verified (`CAD`) |
| MariaDB Concurrent Appointment Locking & Mutation Auth (`QA-008`, `QA-009`) | **REGRESSION PASSED / AWAITING INDEPENDENT RETEST** | `QaRemediationRegressionTest::test_qa008...` + 2-job MariaDB concurrency test |
| `Asia/Manila` Calendar Date Handling & Scoping (`QA-010`, `QA-014`) | **REGRESSION PASSED / AWAITING INDEPENDENT RETEST** | `workflows/activities/index.tsx`, `CollaborationController.php`, Browser verified |
| EnvKit MinIO S3 Live Upload, Versioning & `403` Public Check | **REGRESSION PASSED / ENVIRONMENT BLOCKED (IAM)** | Live upload `v1`/`v2`, preview/download `200`; restricted IAM service account pending |
| Malware Scanning Integration (`QA-011`) | **ENVIRONMENT BLOCKED** | ClamAV not installed in EnvKit; fail-closed gate implemented & tested |
| Official Legal Templates & Unresolved Policy Questions | **POLICY BLOCKED** | Pending stakeholder sign-off per [[Master Open Questions Register]] |
