# Lost Stage Verification Report

Baseline source: `9e76e20700998900225e56ad7c9097ab9c249c1b9`  
Correction commit: `560d3993cfecdd1d48e11e483ed32c33b3d28597`

The canonical `leads_provisional/lost` row already exists in `PipelineStageSeeder` with sort order 7, protected status and the existing allowed recovery transitions. The defect was the Leads controller explicitly excluding `lost` from the active stage collection. The isolated correction removes only that exclusion and adds a regression test asserting all seven official stages are returned, including an empty Lost column.

Evidence:

- Isolated regression: 9 tests passed, 54 assertions.
- TypeScript check: passed.
- Production Vite build: passed.
- Shared browser at `https://finex.test/crm/leads` (after the database reset) showed six columns and no Lost column; this is the shared checkout, not the correction commit.
- Shared Opportunities browser showed its existing empty Lost column.
- Isolated browser deployment was started, but login could not be completed because this checkout has no Quick Login control and the browser focus changed to the user’s ChatGPT tab. No shared record was changed.

No duplicate Lost stage was created. Record transitions, loss-reason enforcement, audit logging, conversion rules and record authorization were not changed by the correction.

Status: **implementation corrected; isolated browser acceptance pending controlled credentials/session**.
