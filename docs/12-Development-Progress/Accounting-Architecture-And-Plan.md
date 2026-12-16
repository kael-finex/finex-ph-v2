# FINEX.PH — Accounting, Financial Management & Executive Intelligence Architecture & Implementation Plan

> **Branch:** `feature/accounting-financial-management-executive-intelligence`  
> **Baseline Commit:** `f718e57` (`122` PHPUnit tests: `111` passed, `11` skipped; `tsc --noEmit` & `vp build` passed)  
> **Status:** Active Implementation (Phases A–G)

## 1. Phase A Audit Summary
- **Existing Database Structures:** `chart_of_accounts`, `journal_entries`, `journal_entry_lines` (created in `2026_12_15_160500_create_accounting_legal_privacy_and_ops_tables.php`).
- **Existing Services & UI:** `App\Domain\Accounting\AccountingGovernanceService` (centavo-balanced draft/post), `OperationsController::accountingIndex`, `resources/js/pages/accounting/index.tsx`.
- **Lending Integration Gap:** `LoanServicingService` (`LoanAccount`, `LoanInstallment`, `DisbursementRequest`, `PaymentReceipt`) does not yet emit idempotent double-entry postings or subledger reconciliation rows.
- **Organizational Baseline:** 9 active official roles preserved (`Developer`, `Chief Executive Officer`, `Chief Operating Officer`, `Sales Manager`, `Client Relations Officer`, `User`, `Credit Assessment Department`, `Credit Investigator`, `Human Resources`). No new official roles or extra IT department will be added.
- **Accounting Department:** Idempotently provision `ACC` (`Accounting`) in `departments` and grant `CEO` & `COO` organization-wide read/export/intelligence access without requiring `ACC` membership, while enforcing maker-checker and SoD on posting/release/approvals.

## 2. Architecture & Milestones
1. **Phase B (Foundation):** `ACC` department, granular `accounting.*` permissions, `fiscal_years`, `accounting_periods`, enhanced `chart_of_accounts` (classifications, normal balance, control flags, reconciliation eligibility, opening balances), `accounting_journals`, enhanced `journal_entries` (workflow: `draft -> for_review -> approved -> posted`, `returned`, `rejected`, `cancelled`, `reversed`, period lock checks, reversal engine, `bcmath`/integer-centavo `Money` value object), `accounting_settings`, `accounting_posting_rules`.
2. **Phase C (Financial Operations):** Customers (`accounting_customers` linked to `clients`), Suppliers (`accounting_suppliers`), Customer Invoices & Credit Notes, Supplier Bills & Debit Notes (duplicate invoice detection), Payments & Allocations, Bank Accounts (masked numbers, no banking credentials), Bank Transactions, Internal Transfers (excluded from company-wide inflow/outflow), Bank Reconciliation (CSV/statement import, matching, adjustments), Petty Cash & Cash Advances, Operating Expenses & Cost Centers.
3. **Phase D (Lending Integration):** Event-driven idempotent posting rules for Disbursements (`DR Loan Principal Receivable / CR Cash in Bank`), Principal Repayments (`DR Cash in Bank / CR Loan Principal Receivable`), Interest Accruals & Collections, Fees & Penalties, Loan Subledger Entries, and Subledger-vs-GL Reconciliation Exception Reports.
4. **Phase E (Tax, Assets & Budgets):** Configurable Philippine Tax Codes & Rates (VAT, Percentage Tax, EWT, Compensation/Final WHT, CIT — marked configurable pending Accounting/Compliance approval, BIR 2307/1601-EQ/2550Q/2551Q/1702Q summary views), Fixed Assets & Period-Guarded Depreciation JEs, Department/Account Budgets with variance alerts, and Accounting Period Closing Checklist & Lock/Reopen with audit justification.
5. **Phase F (Analytics, Statements & Executive Intelligence):** Real-time Accounting Dashboard (`/accounting/dashboard`) with 24 KPIs & charts, Executive Financial Intelligence (`/executive/financial-intelligence`) for CEO & COO with MoM/QoQ/YoY and Budget vs Actual & clearly-labeled Projections, Financial Statements (Balance Sheet, Income Statement, Cash Flow, Changes in Equity, Trial Balance, General Ledger, Journal Register), Aging Reports, Financial Ratios (with safe zero-denominator handling), and CSV/Print exports.
6. **Phase G (Verification & Documentation):** Comprehensive PHPUnit tests (double-entry, SoD, CEO/COO access, lending idempotency, statements, ratios), Playwright multi-viewport verification (`1920px` to `390px`), Obsidian documentation suite, and Graphify rebuild.

## 3. Open Decisions Register (Pending Accounting / Compliance Approval)
- **OD-ACC-01:** Official approval of the proposed Philippine Chart of Accounts template (`config_status = pending_accounting_policy`).
- **OD-ACC-02:** Official lending revenue recognition policy (accrual vs cash-basis for interest/fees/penalties and PFRS 9 ECL provisioning rates).
- **OD-ACC-03:** Applicable BIR tax classifications, withholding tax rates, and official invoice/OR numbering authority.
- **OD-ACC-04:** Delegation-of-authority monetary thresholds for invoice/bill/expense/payment approvals.
