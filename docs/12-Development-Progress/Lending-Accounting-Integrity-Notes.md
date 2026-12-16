# Lending accounting integrity notes

Related: [[Full-System-Functional-Completion-Checklist]], [[Accounting-Architecture-And-Plan]].

The reported synthetic variance of PHP 1,955,000 was caused by positional chart-account selection in `SyntheticDemoDataSeeder`. The demo loan subsidiary ledger held PHP 2,100,000, while the disbursement journal was assigned to the second chart row rather than the `1110` principal control account. The PHP 145,000 expense figure was a separate journal and did not represent loan principal. The seeder now selects account codes explicitly and posts interest accrual to `1120` rather than principal. The regression test runs the seeder twice on isolated SQLite, checks principal and GL at PHP 2,100,000 each, and confirms zero variance and no duplicate demo journal.

The reporting query now includes original entries marked `reversed` because their posted contra entries must offset them. Archived chart accounts remain in the historical trial balance. The GL reconciliation converts the database decimal sum directly to integer centavos rather than through a floating-point intermediate.

This focused check is **not** full financial acceptance. Existing synthetic bank balances, released payments without linked journal postings, fixed-asset carrying values, fees, and other control accounts still require event-level posting and reconciliation. The seeder no longer creates document rows that claim verified status while pointing at nonexistent files. Demo attachments must be generated as actual files and passed through the configured scanner workflow before acceptance. Production treatments for fees, tax, impairment, PDC clearing, and effective interest remain subject to approved Accounting policy.

The proposed `loan_provision` rule now credits the separate `1190` allowance for credit losses, while the proposed write-off uses allowance against loan principal. Both remain pending Accounting approval and must not auto-post. `AccountingEnterpriseSeeder` leaves existing approved rules untouched and rejects chart-code collisions instead of rewriting historical account identity or classification.
