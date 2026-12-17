# Full-System Functional Completion Checklist — Milestone 1

Status date: 2026-12-17  
Branch: `feature/lending-workflow-dec30`  
Scope: downstream lending workflow only; CRM and Unified Conversations remain frozen.

> The checklist named by the delivery request was absent from both the isolated and shared checkout at the start of this work. This isolated checklist records only verified work and does not replace the missing historical checklist.

## Milestone 1 controls

- [x] CEO/COO-only executive override with exact transition scope, reason length and one-time consumption.
- [x] Immutable override evidence and audit event.
- [x] Checklist review metadata, issue/expiry dates and malware-aware document verification.
- [x] Return tracking with return count, reason, CRO reassignment and notification.
- [x] Manila-date investigation scheduling validation.
- [x] Required site-visit report, photo, Barangay and BPLO evidence capture.
- [x] CAD verification with separation of investigator and verifier.
- [x] AML state model: Pending, Cleared and On hold.
- [x] CEO/COO-only committee decision with conditional/return reason validation and row locking.
- [x] Official Gelmar term-sheet calculation and centavo-safe repayment schedule.
- [x] Calculation policy version persisted with each saved calculation.
- [x] Guarded isolated QA seeder; no Quick Login or production bypass.

## Verification gates

- [x] Focused lending regression tests passed (12 tests, 92 assertions).
- [x] Full PHPUnit suite — 177 tests, 166 passed, 11 skipped, 1,237 assertions, zero errors.
- [x] TypeScript compilation, Vite production build and targeted Pint passed.
- [x] Composer audit clean after Symfony 8.2.2 update.
- [x] npm audit clean in the prior baseline.
- [x] Isolated synthetic CRO login and Applications workspace browser smoke test.
- [ ] Redis/Reverb, MinIO and malware scanner integration — not exercised in the isolated SQLite/array-queue browser environment.
- [ ] Full role-by-role browser acceptance — requires seeded records and service-backed infrastructure.

## Explicitly deferred or blocked

- Contract, insurance, release, collections and full accounting expansion remain outside this Milestone 1 checkpoint.
- The exact original persistent checklist and the source DOCX acceptance sign-off are not present in the checkout.
- Production accounting policies for minus-15-day treatment, first-payment selection and late/extension/early-payoff charges remain pending stakeholder approval.
- No shared database, shared checkout, merge, push or deployment was modified.
