# Phase 8.3.1 QA Finding Closure Matrix

**Branch:** `feature/phase-8.3.1-qa-remediation`  
**Note:** No finding is marked `VERIFIED CLOSED` prior to independent Codex retesting.

| ID | Severity | Status | Root Cause | Files Changed | Regression Tests / Evidence | Remaining Blockers |
|---|---|---|---|---|---|---|
| QA-001 | P1 | **AWAITING INDEPENDENT RETEST** | `DocumentController` used global permissions without subject/parent checks | `DocumentAuthorizationService.php`, `DocumentController.php` | `QaRemediationRegressionTest::test_qa001_and_qa015...` | Independent Codex retest |
| QA-002 | P1 | **AWAITING INDEPENDENT RETEST** | `OpportunityController` & `LoanApplicationPolicy` omitted HR/CI record & field scoping | `LoanApplicationPolicy.php`, `OpportunityController.php` | `QaRemediationRegressionTest::test_qa002_and_qa010...` | Independent Codex retest |
| QA-003 | P1 | **AWAITING INDEPENDENT RETEST** | Lead checklist mutations omitted `authorizeLeadRecord` | `CrmLeadController.php`, `IndustryChecklistService.php` | `QaRemediationRegressionTest::test_qa003...` | Independent Codex retest |
| QA-004 | P1 | **AWAITING INDEPENDENT RETEST** | `User` `HasRoles` evaluated archived roles (`is_active=false`) | `User.php`, `LoanApplicationPolicy.php` | `QaRemediationRegressionTest::test_qa004...` | Independent Codex retest |
| QA-005 | P1 | **AWAITING INDEPENDENT RETEST** | `for_disbursement` only checked insurance from `awaiting_insurance` | `PipelineTransitionService.php` | `QaRemediationRegressionTest::test_qa005...` | Independent Codex retest |
| QA-006 | P1 | **AWAITING INDEPENDENT RETEST** | `requirements_collected` ran `assertEndorsementPackCollected` on entry | `PipelineTransitionService.php` (`1066789`) | `LeadTransitionRegressionTest`, Browser drag test | Independent Codex retest |
| QA-007 | P2 | **AWAITING INDEPENDENT RETEST** | Inline progress included N/A & provisional/optional items | `DocumentProgressService.php` (`1066789`) | `DocumentProgressServiceTest` (`2` tests, `9` assertions) | Independent Codex retest |
| QA-008 | P1 | **AWAITING INDEPENDENT RETEST** | `scheduleAppointment` lacked row-level serialization lock | `InvestigationSchedulingService.php` | `QaRemediationRegressionTest::test_qa008...`, MariaDB 2-job race test | Independent Codex retest |
| QA-009 | P1 | **AWAITING INDEPENDENT RETEST** | Appointment mutation lacked assignment, active CI, `HH:mm`, and state checks | `InvestigationSchedulingService.php`, `CreditAssessmentController.php` | `QaRemediationRegressionTest::test_qa008_and_qa009...` | Independent Codex retest |
| QA-010 | P1 | **AWAITING INDEPENDENT RETEST** | `CollaborationController::activitiesIndex` exposed scheduling lists & all investigations | `CollaborationController.php` | `QaRemediationRegressionTest::test_qa002_and_qa010...` | Independent Codex retest |
| QA-011 | P2 | **ENVIRONMENT BLOCKED** | Unscanned files served without scan-status gate; ClamAV absent in EnvKit | `PrivateDocumentService.php` | `QaRemediationRegressionTest::test_qa011...` (fail-closed verified) | ClamAV scanner integration before production |
| QA-012 | P2 | **AWAITING INDEPENDENT RETEST** | `Loan Documentation` tab exposed only LCPS/TILA inputs | `opportunities/show.tsx`, `CreditAssessmentController.php` | Vite build + Browser verification (`CAD`) | Official contract templates (`POLICY BLOCKED`) |
| QA-013 | P2 | **AWAITING INDEPENDENT RETEST** | Cards transformed inside `overflow-hidden` columns without `DragOverlay` portal | `KanbanBoard.tsx`, `leads/index.tsx`, `opportunities/index.tsx` (`ceaa4a8`) | Pointer drag-and-drop across 6 viewports (`0` errors) | Independent Codex retest |
| QA-014 | P2 | **AWAITING INDEPENDENT RETEST** | `toISOString().slice(0, 10)` shifted local midnight in `Asia/Manila` | `workflows/activities/index.tsx` | Vite build + Browser Calendar check (`2026-12-16`) | Independent Codex retest |
| QA-015 | P2 | **AWAITING INDEPENDENT RETEST** | `DocumentController::store` passed `$instance->id` instead of `$instance->subject_id` | `DocumentController.php` | `QaRemediationRegressionTest::test_qa001_and_qa015...` | Independent Codex retest |
| QA-016 | P2 | **AWAITING INDEPENDENT RETEST** | `RoleController` allowed arbitrary role names and financial grants to `Developer` | `RoleController.php` | `QaRemediationRegressionTest::test_qa016...` | Independent Codex retest |
