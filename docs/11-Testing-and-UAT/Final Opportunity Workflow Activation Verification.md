# Final Opportunity Workflow — Local Activation Verification

Date: 2026-12-17 (Asia/Manila)

## Activation

- Database connection verified with `php artisan db:show`: MariaDB on `127.0.0.1:3306`, database `finex`.
- Reviewed migration: `2026_12_17_100000_add_final_opportunity_workflow_metadata` is additive, backfills legacy Opportunity keys, and does not delete records, documents, approvals, assignments, contacts, leads, or history.
- `php artisan migrate --no-interaction`: **DONE**.
- `php artisan db:seed --class=PipelineStageSeeder --no-interaction`: **DONE**. Seeder uses `updateOrCreate`/updates only; no destructive reset. Active Leads remain 7 official stages and active Opportunities are the 13 canonical stages.
- `php artisan optimize:clear --no-interaction`: **DONE**.
- `npm run build`: **PASS** (fontaine advisory and chunk-size warnings only).

The requested database dump was created at:
`C:\Users\it\Documents\Sites\Finex-QA\backups\finex-opportunity-activation-20261217.sql`.
It was captured immediately after the previously approved migration/seed activation; no further database changes were made after the dump.

## Running application evidence

The Apache-served application at `https://finex.test` loaded the revised Opportunity page in Brave while authenticated as the CEO account. The Kanban displayed:

`Review`, `Verification`, `For Schedule`, `Scheduled`, `Analysis & Compliance`, `For Approval`, `Final Requirements`, `Processing Contract`, `Processing Insurance`, `Disbursement`, `Closeout`, `Closed`, `Lost`.

The Opportunity detail page displayed the Review timer, FLSC lifecycle stepper, workflow evidence milestones, and the persisted converted Opportunity after refresh. The prior `stage_entered_at` SQL error did not recur.

Current non-confidential preservation checks: 2 loan applications, 14 documents, 5 clients, 4 leads; no migration operation deletes rows. The converted Opportunity retained its linked contact and lead history.

## Regression evidence

- `FinalOpportunityWorkflowTest`: **3 passed, 16 assertions** after the physical-file and CRAM gate regression update.
- Focused Opportunity regression set: **19 passed, 229 assertions**, including return/resubmission, unauthorized-resubmission, and document/version preservation coverage.
- `npm run types:check`: **PASS**.
- `npm run build`: **PASS** (optional `fontaine` advisory and existing large-chunk warnings only).
- `git diff --check`: **PASS** (pre-existing CRLF warning only).
- PHP syntax checks for the workflow service, migration, and seeder: **PASS**.

During final browser verification, `/opportunities` briefly returned a 500 caused by an SLA calculation referencing an undefined `$loanApplication` in `OpportunityController::index`. The calculation was moved to the detail action where the bound model exists; the live board then loaded successfully with all 13 columns. This correction is included in the acceptance matrix.

The full PHPUnit rerun completed with **172 tests, 161 passed, 11 skipped, 1,260 assertions, zero failures/errors**. Four obsolete stage-flow expectations and one active-role catalog mismatch were migrated to the approved canonical workflow; no assertions were deleted or weakened. `npm audit` is clean. Composer audit remains blocked by 35 upstream advisories, including the high Guzzle advisory, and was not changed as part of this Opportunity scope.

## Scope boundary

The new Collections workflow remains unimplemented. Existing Collections routes and functionality were not changed. No unrelated pending migrations were executed; migration status showed only the reviewed Opportunity metadata migration pending.

Full browser automation through a repository Playwright suite remains unavailable because this checkout has no Playwright package/configuration. The live browser verification above is recorded from the authenticated stakeholder-facing browser session.
