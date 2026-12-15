---
doc_id: DOC-REG-OQ-001
title: Open Questions Register
tags: [finex, phase-1, open-questions]
status: active
version: 1.1
---

# Open Questions Register

All 65 unresolved questions are classified as: `Architecture blocker`, `Implementation blocker`, `Configuration decision`, `Stakeholder validation`, `Compliance validation`, or `Non-blocking`. **Do not resolve by guessing.**

| Q ID | Topic | Category | Classification | Status |
|---|---|---|---|---|
| Q-0001 | Exact Endorsement Pack contents by loan product and industry | Documents | Configuration decision | PENDING VERIFICATION |
| Q-0002 | Exact Completion Pack contents | Documents | Configuration decision | PENDING VERIFICATION |
| Q-0003 | Meaning and operation of CRAM (Step 04) | Operations | Stakeholder validation | PENDING VERIFICATION |
| Q-0004 | Credit provider names (CRIF, CIC, NFIS, BAP, LoanDex) & API availability | Integrations | Architecture blocker | PENDING VERIFICATION |
| Q-0005 | Credit report access authorization | Security / Compliance | Compliance validation | PENDING VERIFICATION |
| Q-0006 | Bank verification procedure (Step 10) | Operations | Stakeholder validation | PENDING VERIFICATION |
| Q-0007 | External CI requirements (Step 11) | Operations | Stakeholder validation | PENDING VERIFICATION |
| Q-0008 | Virtual CI eligibility criteria (outside Metro Manila) | Operations | Stakeholder validation | PENDING VERIFICATION |
| Q-0009 | Credit scoring methodology | Underwriting | Implementation blocker | PENDING VERIFICATION |
| Q-0010 | Financial analysis formulas (Step 14) | Underwriting | Implementation blocker | PENDING VERIFICATION |
| Q-0011 | Debt service capacity calculation (Step 13) | Underwriting | Implementation blocker | PENDING VERIFICATION |
| Q-0012 | Borrowing capacity calculation (Step 13) | Underwriting | Implementation blocker | PENDING VERIFICATION |
| Q-0013 | Credit risk classification thresholds | Underwriting | Implementation blocker | PENDING VERIFICATION |
| Q-0014 | Credit Committee quorum (Step 16) | Governance | Implementation blocker | PENDING VERIFICATION |
| Q-0015 | Credit Committee voting rules | Governance | Implementation blocker | PENDING VERIFICATION |
| Q-0016 | Approval limits by tier/role | Governance | Implementation blocker | PENDING VERIFICATION |
| Q-0017 | Committee rejection and reconsideration procedures | Governance | Stakeholder validation | PENDING VERIFICATION |
| Q-0018 | Exact Tuesday committee cutoff time | Governance / TAT | Configuration decision | PENDING VERIFICATION |
| Q-0019 | Committee waiting period and TAT interaction | Governance / TAT | Stakeholder validation | PENDING VERIFICATION |
| Q-0020 | Final loan requirements classification (Step 18) | Operations | Configuration decision | PENDING VERIFICATION |
| Q-0021 | Insurance approval conditions | Insurance | Stakeholder validation | PENDING VERIFICATION |
| Q-0022 | Insurance provider integration | Integrations | Architecture blocker | PENDING VERIFICATION |
| Q-0023 | Client approval email templates (Step 22) | Templates | Configuration decision | PENDING VERIFICATION |
| Q-0024 | Accepted client approval evidence formats | Compliance / Legal | Compliance validation | PENDING VERIFICATION |
| Q-0025 | Loan document templates (Step 23) | Templates | Configuration decision | PENDING VERIFICATION |
| Q-0026 | Signing requirements & CRO vs Finance Admin ownership (Step 24) | Operations | Stakeholder validation | PENDING VERIFICATION |
| Q-0027 | Disbursement authorization workflow (Step 27) | Finance / Controls | Implementation blocker | PENDING VERIFICATION |
| Q-0028 | Identity, title, and authority of `SK` (Step 27) | Roles | Stakeholder validation | PENDING VERIFICATION |
| Q-0029 | Payment and disbursement channels | Finance | Implementation blocker | PENDING VERIFICATION |
| Q-0030 | Interest computation methodology | Finance | Implementation blocker | PENDING VERIFICATION |
| Q-0031 | Repayment schedule computation | Finance | Implementation blocker | PENDING VERIFICATION |
| Q-0032 | Penalty calculation (BP-004) | Finance / Compliance | Implementation blocker | PENDING VERIFICATION |
| Q-0033 | Extension fee calculation (BP-003) | Finance | Implementation blocker | PENDING VERIFICATION |
| Q-0034 | Meaning and calculation of `PSM` (BP-003 E2) | Collections / Finance | Implementation blocker | PENDING VERIFICATION |
| Q-0035 | Restructured account eligibility for extensions | Collections | Stakeholder validation | PENDING VERIFICATION |
| Q-0036 | Interaction between 24h decision, 2-day payment window, and 5-day cutoff (BP-003 E5) | Collections / TAT | Implementation blocker | PENDING VERIFICATION |
| Q-0037 | Extension request exception conditions | Collections | Stakeholder validation | PENDING VERIFICATION |
| Q-0038 | Weekend and holiday handling for cycle dates & deadlines | Calendar / TAT | Configuration decision | PENDING VERIFICATION |
| Q-0039 | Banking day adjustments for deposit dates | Calendar / Finance | Configuration decision | PENDING VERIFICATION |
| Q-0040 | Business hours vs. calendar hours for all TATs | Calendar / TAT | Configuration decision | PENDING VERIFICATION |
| Q-0041 | TAT pause and resume rules (returned files, waiting for client) | Calendar / TAT | Implementation blocker | PENDING VERIFICATION |
| Q-0042 | SLA escalation rules and recipients | Governance / TAT | Configuration decision | PENDING VERIFICATION |
| Q-0043 | Partial payment allocation rules | Finance | Implementation blocker | PENDING VERIFICATION |
| Q-0044 | Payment reconciliation rules | Finance | Implementation blocker | PENDING VERIFICATION |
| Q-0045 | Cheque replacement procedure | Collections / Accounting | Stakeholder validation | PENDING VERIFICATION |
| Q-0046 | Cheque redeposit procedure | Collections / Finance | Stakeholder validation | PENDING VERIFICATION |
| Q-0047 | Definition of "progress" in post-due collections (BP-004 Step 10) | Collections / Legal | Compliance validation | PENDING VERIFICATION |
| Q-0048 | Thirty-day legal endorsement calculation | Legal / TAT | Compliance validation | PENDING VERIFICATION |
| Q-0049 | Legal endorsement reset conditions | Legal | Compliance validation | PENDING VERIFICATION |
| Q-0050 | Legal notification procedure (2nd bounce, Step 08) | Legal | Compliance validation | PENDING VERIFICATION |
| Q-0051 | Legal remedy selection criteria (BP 22, small claims, estafa) | Legal | Compliance validation | PENDING VERIFICATION |
| Q-0052 | Lawful collection communication & field visit policies | Legal / Compliance | Compliance validation | PENDING VERIFICATION |
| Q-0053 | Data retention requirements | Compliance / DR | Compliance validation | PENDING VERIFICATION |
| Q-0054 | Regulatory reporting responsibilities (Step 33) | Compliance | Compliance validation | PENDING VERIFICATION |
| Q-0055 | DST calculation and reporting deadlines (Step 34) | Accounting / Tax | Compliance validation | PENDING VERIFICATION |
| Q-0056 | AMLA reporting requirements and thresholds | Compliance | Compliance validation | PENDING VERIFICATION |
| Q-0057 | CIC reporting requirements and schedules | Compliance | Compliance validation | PENDING VERIFICATION |
| Q-0058 | Production database selection (MariaDB vs Oracle MySQL) | Architecture | Architecture blocker | PENDING VERIFICATION |
| Q-0059 | Production operating system | Architecture | Architecture blocker | PENDING VERIFICATION |
| Q-0060 | Redis PHP driver selection (`predis` vs `phpredis`) | Architecture | Configuration decision | PENDING VERIFICATION |
| Q-0061 | Final department and role hierarchy | Organization | Stakeholder validation | PENDING VERIFICATION |
| Q-0062 | Field-level and document-level data access restrictions | Security / RBAC | Compliance validation | PENDING VERIFICATION |
| Q-0063 | Maker-checker approval matrix across modules | Security / RBAC | Stakeholder validation | PENDING VERIFICATION |
| Q-0064 | Backup and recovery objectives (RPO / RTO) | Infrastructure / DR | Architecture blocker | PENDING VERIFICATION |
| Q-0065 | Availability of standardized email and document templates | Templates | Non-blocking | PENDING VERIFICATION |

## Related
- [[Home]]
- [[Compliance Validation Questions]]
- [[Requirements Traceability Matrix]]
