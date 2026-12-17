# CRM Independent QA Defect Register

Baseline remediation revision: `a132fb2f9d8be17ec166ac6c92e272c63bcfd72c`

| ID | Root cause / correction | Automated evidence | Browser / independent retest |
|---|---|---|---|
| CRM-001 | Date inputs now require `Y-m-d\\TH:i` where applicable and backend calendar parsing rejects malformed dates. | Lead validation regression covers invalid calendar input. | Not independently closed; browser evidence pending. |
| CRM-002 | Follow-up scheduling uses server-time `after_or_equal:now`; historical activities remain separate. | Lead validation regression covers invalid scheduling. | Not independently closed; browser evidence pending. |
| CRM-003 | Monetary values are normalized for commas, reject scientific notation/symbols, and enforce two-decimal/range rules. | Lead validation regression covers `1e6` rejection. | Not independently closed; browser evidence pending. |
| CRM-004 | Names/emails/phones are trimmed and validated; legitimate Unicode names remain allowed. | Focused CRM suite passes. | Not independently closed; full contact browser matrix pending. |
| CRM-005 | Existing checklist evidence/status model remains authoritative; filter UI still requires independent document-workspace verification. | No closure claim. | Open. |
| CRM-006 | Lead show now exposes actionable conversion blockers and disables conversion until stage/requirements are eligible. | Focused CRM suite passes existing conversion gates. | Not independently closed; browser evidence pending. |
| CRM-007 | Canonical `lost` stage remains visible and mandatory loss reason/version locking are preserved. | CRM suite passes Lost visibility and reason coverage. | Not independently closed; running-app revision must be reconciled. |
| CRM-008 | Lead deletion requires `crm.delete`, a reason, record authorization, blocks converted leads, soft-deletes with `deleted_by`, audits and supports restoration. | Focused CRM suite passes archive/restore and authorization path. | Not independently closed; browser evidence pending. |

## Verification baseline

- Full PHPUnit: 183 tests, 172 passed, 11 skipped, 1,286 assertions (last complete run before this CRM package; rerun required after final changes).
- Composer audit: clean after Guzzle 8.8.1.
- npm audit: clean.
- TypeScript, Pint and production build pass after the current changes.

Cloudflare-tunnel application revision, document root, compiled asset manifest and migration state were not changed or assumed to match this isolated worktree. No shared application/database switch was performed.
