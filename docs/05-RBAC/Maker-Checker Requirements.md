---
doc_id: DOC-RBAC-MC-001
title: Maker-Checker Requirements
tags: [finex, phase-1, rbac, maker-checker]
status: proposed
version: 1.0
---

# Maker-Checker Requirements

1. **Check Deposit Request (`BP-002 STEP-0042`):** Requires Preparer (Maker: Finance Admin) and Countersigner (Checker: Collections Accounting Officer) — enforced on backend with two distinct `user_id` signatures.
2. **Loan Disbursement (`BP-001 STEP-0027`):** Proposed Maker (Funding Closing Form / DRF preparer) and Checker (Disbursement Authorizer `SK`) before atomic fund release.
3. **Extension Fee & Hold (`BP-003 E5/E8`):** Proposed independent Finance confirmation before cheque hold and Master Check Register update.
4. **Financial Reversals & Permission Changes:** Require secondary reviewer approval and immutable audit logging.

## Related
- [[Segregation of Duties]]
- [[Financial Transaction Security]]
- [[Open Questions Register]]
