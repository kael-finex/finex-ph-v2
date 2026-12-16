# Phase 8.3.1 Codex Independent Retest Handoff

**Workspace:** `C:\Users\it\Documents\Sites\Finex`  
**Branch:** `feature/phase-8.3.1-qa-remediation`  
**Base Commit:** `ceaa4a8`  

## Instructions for Codex Independent Audit
1. Inspect the remediation branch and commit history:
   - `git status`
   - `git log --oneline -n 10`
   - `git diff 5948bdc..HEAD`
2. Run isolated automated verification:
   - `php artisan test --filter=QaRemediationRegressionTest`
   - `php artisan test --filter=LeadTransitionRegressionTest`
   - `php artisan test --filter=DocumentProgressServiceTest`
   - `php artisan test`
   - `npm.cmd run types:check` and `npm.cmd run build`
   - `composer audit` and `npm.cmd audit`
3. Verify `QA-001` through `QA-016` against [[Phase 8.3.1 QA Finding Closure Matrix]].
4. Stakeholder UAT and production deployment remain **NO-GO** until Codex independent retesting and environment/policy blockers (`QA-011` ClamAV, MinIO IAM, official templates) are resolved.
