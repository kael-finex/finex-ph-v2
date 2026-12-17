# Final Opportunity Functional Acceptance Matrix

Date: 2026-12-17 (Asia/Manila)

Authoritative source: `Modification of Opportunity.docx`, reconciled against the activated local workflow and existing FINEX permissions. Collections remains explicitly deferred.

## Acceptance matrix

| Area | Evidence | Status |
|---|---|---|
| Canonical Opportunity stages | PipelineStageSeeder and live `/opportunities` display all 13 stages: Review, Verification, For Schedule, Scheduled, Analysis & Compliance, For Approval, Final Requirements, Processing Contract, Processing Insurance, Disbursement, Closeout, Closed, Lost. | VERIFIED |
| FLSC phase metadata and SLA | Migration/seeder metadata; live detail displays phase stepper and `SLA: 3h` for Review. | VERIFIED |
| Conversion and `stage_entered_at` | Focused lifecycle test and live `/opportunities/2` refresh; conversion starts at Review and no SQL column error recurs. | VERIFIED |
| Review handover gate | Server-side transition requires physical-file receipt, CRAM stacking, and verified required Endorsement Pack evidence. | VERIFIED IN CODE / BROWSER NOT FULLY EXERCISED |
| Verification, CI, analysis, approval and final-requirement gates | `PipelineTransitionService` enforces evidence, screening, investigation, analysis, compliance, memo and committee conditions. | VERIFIED IN CODE / BROWSER NOT FULLY EXERCISED |
| Returned-to-CRO visibility | `outcome=returned` filter, Returned to CRO button, return count/reason/invalid-file summary, audit-backed data. Live filter displayed two returned Leads. | VERIFIED |
| Returned Lead presentation | Returned Leads are visibly marked, cards use `Review & Resubmit`, the detail view removes `Open Opportunity` and conversion CTAs, and the next action is correction/resubmission. Historical audit events remain immutable. | VERIFIED LIVE |
| Role and segregation controls | Server-side permissions and committee/disbursement SoD retained; COO `disbursements.approve` permission added through reviewed migration. | VERIFIED IN CODE; ROLE MATRIX NEEDS STAKEHOLDER SIGN-OFF |
| Disbursement prepare/approve/release | Idempotent controller routes, authorization checks and frontend actions exist; no external bank transfer is performed. | PARTIALLY FIXED / NOT END-TO-END BROWSER TESTED |
| Documentation and closeout evidence UI | Contract form now exposes PDC collection, custody location, physical transfer, AMLA, CIC, DST, approval-notice and insurance-confirmation controls. | VERIFIED BUILD; PERSISTENCE NOT BROWSER-SUBMITTED |
| Committee calendar and Tuesday cutoff | Backend accepts meeting/cutoff fields, but the authoritative override/cutoff policy and complete UI are not present in the supplied documents. | POLICY BLOCKED |
| Borrower APPROVED evidence and generated legal templates | Existing fields/routes support recording status, but authoritative templates/email-copy requirements are incomplete. | PARTIALLY FIXED / POLICY BLOCKED |
| Field CI scheduling and role-scoped access | Existing scheduling service/routes remain; complete browser proof for on-site/virtual flows is outstanding. | NOT TESTED END-TO-END |
| Closeout six-item evidence | Backend gate covers notarization, physical transfer/custody, AMLA, CIC and DST; no claim of regulatory filing submission is made. | PARTIALLY FIXED |
| Existing records and integrations | Migration was additive; live detail retained client/lead history. No Collections, Contacts, email, SMS, Mobile Gateway, Redis/Reverb, MinIO or Accounting redesign was performed. | VERIFIED PRESERVATION; INTEGRATION REGRESSION SUITE NOT RUN |
| Collections exclusion | New Collections workflow was not implemented or activated. | VERIFIED |

## Regression evidence

- Focused Opportunity regression set: **19 passed, 229 assertions**. This includes canonical handover, all return/resubmission assertions, no duplicate Opportunity creation, invalid-requirement carryover, immutable history, assigned-CRO activity, document/version preservation, and restricted-user resubmission rejection.
- Full PHPUnit rerun: **172 tests, 161 passed, 11 skipped, 1,260 assertions, zero failures/errors**. The five prior failures/errors were resolved as follows: (1) conversion now expects the approved `Review` handover stage; (2) the pipeline test now asserts thirteen canonical active Opportunity columns; (3) the CAD test uses the canonical Review→Verification→For Schedule→Scheduled→Analysis path with synthetic test evidence; (4) the unified lifecycle test now ends at the approved Disbursement/loan-booking handoff because Collections is explicitly deferred; and (5) the active official-role catalog is restored to nine, while the Accounting compatibility role remains permissioned but archived rather than deleted.
- `npm run types:check`: **PASS**.
- `npm run build`: **PASS**; optional `fontaine` advisory and existing large-chunk warnings only.
- `vendor/bin/pint` on modified PHP files: **PASS** after applying only file-scoped formatting.
- `npm audit --audit-level=high`: **PASS** (`0 vulnerabilities`). The targeted Composer remediation upgraded `guzzlehttp/guzzle` 8.7.0 → 8.8.1 and the affected Symfony components 8.2.1 → 8.2.2; `composer audit --no-interaction`: **PASS**, no advisories reported. No TLS or audit suppression was used.
- PHP syntax checks for changed controllers/services/migration: **PASS**.
- Live browser initially exposed an index regression (`$loanApplication` undefined); it was removed from `index()` and the SLA calculation was kept in `show()`. Live `/opportunities` then loaded successfully with all 13 columns.
- Repository Playwright harness is now present (`playwright.config.ts`, `tests/Browser/login-shell.spec.ts`) and `npm run test:e2e` passes against the running `https://finex.test` host. The live authenticated browser also displayed the returned Lead state without an `Open Opportunity` action and displayed all 13 Opportunity columns.

## Stabilization and role baseline

- Active-role baseline remains the nine official TARGET roles: Developer, Chief Executive Officer, Chief Operating Officer, Sales Manager, Client Relations Officer, User, Credit Assessment Department, Credit Investigator, and Human Resources. The legacy Accounting role remains permissioned and archived for compatibility; it is not part of the active official catalog.
- Responsibility mapping remains policy-controlled: the supplied Opportunity document names operational responsibilities that are not all one-to-one with the nine official roles. No new role or permission was invented. Any unresolved assignment or approval conflict remains a stakeholder decision recorded in the Open Questions Register.
- The 11 skipped PHPUnit tests are intentional optional-Fortify coverage: registration (2), email verification (7), and verification notification (2) are disabled in `config/fortify.php`. Two-factor and security tests run and pass. These skips are not Opportunity acceptance evidence.
- Runtime evidence: Envkit Apache serves `C:\Users\it\Documents\Sites\Finex\public` for `finex.test`; the configured Reverb proxy maps `/app` to `ws://127.0.0.1:8080/app` and `/apps` to the Reverb HTTP endpoint.

## Genuine blockers and next acceptance steps

1. Obtain authoritative Setup A/C/4/F/G, Section 2/3/4, FLSC CAD chart, override policy, approved document templates, and deposit/loan-calculation policy before implementing policy-sensitive behavior.
2. Run the full authenticated Playwright Opportunity workflows against a non-shared QA database. The harness is configured and the login-shell smoke test passes, but no credentials or QA auth state is stored in the repository.
3. Obtain authoritative Setup A/C/4/F/G, Section 2/3/4, FLSC CAD chart, override policy, approved document templates, and deposit/loan-calculation policy before implementing policy-sensitive behavior.
4. Obtain stakeholder sign-off for role-to-responsibility mappings and complete browser evidence for all seven FLSC phases.

The current checkout remains the shared local checkout at HEAD `9e76e20700998900225e56ad7c9097ab9c249c1b` with pre-existing and current uncommitted changes. No merge, push or deployment was performed.
