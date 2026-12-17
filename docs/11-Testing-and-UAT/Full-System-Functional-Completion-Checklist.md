# Full-System Functional Completion Checklist

Branch: `feature/full-system-functional-completion`  
Last committed baseline at this update: `d645390fea66af644ea8875f0aad971577b34caa`

## Completed

- [x] CRM Kanban exposes the canonical Lost column without creating a duplicate lifecycle stage
- [x] Lost transitions require a reason and retain the lead record/history
- [x] Authorized custom lead stages can be created, configured, archived and restored through audited endpoints
- [x] Protected official stages are marked immutable and populated custom stages cannot be archived destructively
- [x] Developer-only populated-stage migration and transactional archival endpoint
- [x] Developer-only Administration → CRM → Pipelines overview
- [x] Guzzle upgraded to 8.8.1 and Composer audit is clean
- [x] Lending lifecycle regression fixtures use explicitly approved synthetic posting rules without changing production policy defaults

- [x] FS-001 approved ratio formulas and explanations
- [x] FS-002 analytics period/as-of propagation
- [x] Wayfinder generation in TypeScript check
- [x] Composer security advisories cleared at current lockfile
- [x] Chart of Accounts create/edit/archive lifecycle
- [x] Draft journal editing with balance validation
- [x] Draft invoice and supplier bill editing with populated frontend forms
- [x] Bank reconciliation creation and difference calculation
- [x] Expense approve/reject, asset retirement and budget approval actions
- [x] Invoice/bill cancellation with journal reversal
- [x] Posted credit/debit notes with balance guards
- [x] Invoice/bill draft editor frontend persistence
- [x] Customer and supplier statement CSV exports
- [x] Receivable/payable payment allocation forms with over-allocation guards
- [x] Bank statement CSV import with duplicate hash protection
- [x] Bank statement line amount/account matching endpoint
- [x] Reversal reporting includes both the original entry and posted contra entry; regression covered in `AccountingEnterpriseTest`
- [x] Archived chart accounts remain visible in historical trial balances
- [x] Synthetic loan principal journal maps to control account `1110`; interest accrual maps to `1120`; focused test reconciles PHP 2,100,000 to PHP 2,100,000 with zero variance on isolated SQLite
- [x] Demo seeder no longer backfills unrelated contacts or fabricates verified documents and missing file versions
- [x] Proposed impairment rules use a distinct allowance control account; rerunning the Accounting seeder preserves approved posting rules and rejects conflicting account-code identities
- [x] Demo command requires an exact isolated database designation and rejects non-demo operational records; isolated SQLite command seeding and reseeding passed
- [x] Customer/supplier statement summary download links added; permission regression, TypeScript check and production build passed
- [x] Payment HTTP path now retains idempotency keys; service rejects changed-payload key reuse, wrong-direction allocation, unapproved targets and missing funds source
- [x] Approved invoice, supplier bill and unapplied receipt payments create linked posted GL journals atomically; unsupported unallocated outflows are blocked
- [x] Payment reversal restores bank/cash and invoice/bill balances through a posted contra journal with audit logging
- [x] Payment service supports atomic multi-invoice or multi-bill allocations whose amounts must equal the payment total
- [x] Payment posting rejects closed-period dates before creating payment or changing cash
- [x] Treasury workspace exposes draft reconciliation balances and imported statement lines with authorized match actions
- [x] Bank CSV import and matching endpoints execute in isolated HTTP regressions; duplicate file, duplicate match and wrong-direction match are rejected
- [x] Equal bank statement and book balances no longer auto-label a reconciliation complete
- [x] New budgets start as drafts and require a different authorized approver; expense makers cannot decide their own submissions
- [x] Depreciation refuses to mark a schedule posted when category journal mappings are absent
- [x] Asset retirement UI captures an actual reason instead of submitting a hardcoded phrase
- [x] Primary Philippine lending, EOPT/BIR, and SEC reportorial references recorded as proposed requirements, with 2026 invoice changes flagged for policy review
- [x] Accounting baseline seeder no longer reopens closed periods or overwrites approved tax rates, policy settings, journal definitions and category mappings
- [x] ROA/ROE return null with an explicit non-positive denominator explanation
- [x] Supplier bill posting splits net expense, input VAT, withholding tax payable and AP
- [x] Loan servicing rejects overpayments before creating a receipt
- [x] Executive dashboard uses canonical scheduled/logged workflow statuses
- [x] Pint formatting applied to the audited implementation and test files

## In progress

- [ ] Customer/supplier summary CSV links implemented in workspaces; TypeScript, build, and download authorization regression passed; actual browser download and payment-level statement detail remain to verify
- [ ] Verify actual browser statement download and payment allocation; current CSVs only show invoice/bill summaries, not payment-level history
- [ ] Payment recording must post reconciled GL entries through approved rules, enforce period and maker-checker controls, and prove concurrent duplicate protection before financial acceptance
- [ ] Add concurrent payment tests; implement refunds and loan repayment cash-source integration
- [ ] Browser-verify Treasury reconciliation detail and statement-line matching UI
- [ ] Actual browser Treasury workflow, full reconciliation finalization, statement line validation, match uniqueness constraints and bank/GL agreement remain open
- [ ] Expense/asset/budget posting, revision and disposal workflows
- [ ] Expense approval posting, asset acquisition/disposal journals, budget revisions and full maker-checker disposal workflow remain open
- [ ] Remaining accounting configuration and reporting actions
- [ ] Guarded twelve-month demo generation and isolated reconciliation
- [ ] Expand the guarded demo from its current one-loan snapshot to twelve months of event-linked transactions; the existing `--dataset` option is only an operator label, not dataset ownership metadata
- [ ] Demo bank, fee, repayment, fixed-asset, and trade control balances require event-level posting and independent reconciliation; the focused principal check does not establish overall financial integrity
- [ ] Approved lending accounting policies, configurable control-account mappings, tax applicability, PFRS framework, and official printable templates
- [ ] Full non-accounting CRUD/lifecycle completion
- [ ] Security role matrix and Phase 8.3.2 integration verification
- [ ] Browser, MinIO/scanner, WebSocket, concurrency and external integration evidence

## Not claimed as passed

No external mailbox, mobile device, malware scanner, stakeholder policy or production readiness claim is accepted without actual evidence.

Latest financial integrity evidence: full isolated PHPUnit run passed 181 tests (170 passed, 11 skipped; 1,269 assertions) after closed-period payment coverage. `npm run types:check` passed. `graphify update` rebuilt the local code graph with 4,911 nodes and 14,271 edges.

Skipped-test reconciliation: all 11 skipped tests are Fortify email-verification and registration lifecycle scenarios. They are conditional because those Fortify features are disabled in this application profile; the two notification cases additionally require an approved test mail transport. See `Skipped-Test-Assessment.md`. They are not counted as passed.

## Exact next task

`AccountingOperationsService::recordPayment` now requires an approved `customer_invoice_payment`, `supplier_bill_payment`, or explicitly approved `unapplied_receipt` rule, creates and posts a linked journal atomically, and refuses unsupported unallocated outflows. Isolated regressions cover posted journal traceability, rollback when the rule is pending, supplier payments, unapplied receipt clearing, and idempotency. Remaining work: closed-period and concurrent payment tests, refunds/reversals, multi-target allocations, and bank/trade GL reconciliation. Keep loan repayment in its canonical servicing ledger; its event rules remain policy-gated.
