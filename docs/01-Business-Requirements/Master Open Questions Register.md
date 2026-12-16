# Master Open Questions Register

Related: [[Master Source Register]], [[Enterprise Redesign Roadmap & Status]], [[Home]]

All unresolved business, legal, financial, and compliance questions remain explicitly **BLOCKED** or **CONFIGURABLE (Inactive)** until stakeholder sign-off:

1. **Industry & Checklist Rules (SRC-013):**
   - `Q-IND-01`: Whether Financial Services and Nonprofit clients are eligible for lending.
   - `Q-IND-02`: Which V01–V08 items are required before CAD acceptance.
   - `Q-IND-03`: Threshold/conditions when audited financial statements are required instead of in-house statements.
   - `Q-IND-04`: Whether missing industry licenses block endorsement.
   - `Q-IND-05`: How clients with multiple businesses across industries should be classified.
   - `Q-IND-06`: Missing complete `00 File Checklist` and industry workbook contents.
2. **Organization & Governance (SRC-004, SRC-008, SRC-012):**
   - `Q-ORG-01`: Updated Legal & Compliance role assignments (`Atty. Melchor Aranas` / `Ivy Morales` in `REV. 2026.13` vs `Atty. Camille` in `REV. 2026.09`).
   - `Q-ORG-02`: Approval authority threshold amounts (`Credit Head`, `Credit Committee`, `President / CEO`).
   - `Q-ORG-03`: Credit Committee quorum and voting rules.
   - `Q-ORG-04`: Privacy review for sensitive family/children/health observation fields in Residence Validation V2.
3. **Loan Computation & Financial Formulas (SRC-003, SRC-010, SRC-011):**
   - `Q-FIN-01`: First-period interest formula and day-count convention (reconciling PHP 102,666.67 on 27-Nov-2026 to 10-Jan-2027).
   - `Q-FIN-02`: DST computation basis (reconciling PHP 8,630.14 on PHP 2,000,000 @ 6 months).
   - `Q-FIN-03`: Official Financial Ratio & Debt Sustainability Score formulas.
   - `Q-FIN-04`: Legal/compliance validation of PHP 10,000 + 5%/day extension charge, 5%/mo penalty interest, and 5% pre-termination fee.
   - `Q-FIN-05`: Payment allocation priority, restructuring policy, and early settlement policy.
   - `Q-FIN-06`: Business-day vs calendar-day SLA/collection deadline rules (7 business days vs D-7).
4. **Accounting, Templates & Compliance (SRC-003, SRC-008, SRC-009):**
   - `Q-ACC-01`: Approved Chart of Accounts and double-entry posting rules.
   - `Q-DOC-01`: Official TILA, NOA, Loan Agreement, Promissory Note, Funding Closing Form, Disbursement Request Form, SOA, Check Pull Out Request Form, and Collection Notice templates.
   - `Q-COMP-01`: AMLA, CIC, and DST regulatory reporting formats/frequencies, retention schedules, and e-signature legal requirements.
   - `Q-INT-01`: External integration credentials (CRIF, CIC, NFIS, BAP, LoanDex, Banking APIs, SMS/Viber/WhatsApp).


- **OQ-PIPELINE-01 (Provisional Leads Stages):** The 7 Leads stages (`Lead`, `Contacted`, `Follow-up`, `Interested`, `Qualified`, `Converted`, `Lost`) in `pipeline_stages` (`pipeline_key = 'leads_provisional'`) are marked `is_provisional = true` pending final FINEX.PH Sales/CRM stakeholder confirmation.


## Phase 8 Addendum — Industry Checklist Open Questions
- **OQ-066 (Compliance / Stakeholder Validation):** Formal management approval and activation of the 375 industry-specific proposed Completion Pack items across the 75 industry templates in `FINEX_Document_Report_Only(1).docx` (`SRC-016`). Currently marked `provisional_draft` / `draft_internal_approval` and non-blocking.


## Phase 8.2 — Official Leads Pipeline Update (`OQ-PIPELINE-01`)
- **OQ-PIPELINE-01 (Updated):** The 6 official visible Leads Kanban stages (`New`, `Contacted`, `Qualified`, `Requirements Collected`, `Complete`, `Converted / Won`) are now active in `PipelineStageSeeder`. Pending stakeholder confirmation: (1) formal sign-off on `Complete` as the Lead-to-Opportunity conversion gate, (2) exact Endorsement Pack completeness rules (currently `E01, E02, E03, E26` mandatory + `E04–E25` `if_applicable`), and (3) keeping `Lost` as a filterable outcome (`Active` / `Converted / Won` / `Lost` / `All`) rather than a 7th Kanban column.


## Role Simplification Open Questions (`TARGET.docx`)
- **OQ-ROLE-01 (Downstream Accounting Access):** `TARGET.docx` notes `Disbursement` as "Done and ready for accounting" without defining an `Accounting` login role or permissions. Confirm whether an `Accounting` role should be added later and what disbursement/servicing/GL permissions it requires.
- **OQ-ROLE-02 (Archived Compliance/Legal/Collections Ownership):** Confirm which of the 9 official roles (`CEO`, `COO`, `CAD`, `HR`) will own regulatory Compliance, Data Privacy, Legal Demand, and Collections actions previously mapped to archived specialist roles.


## Phase 8.3 Open Questions & Environment Gaps
- **OQ-P83-01 (`Ongoing` Transition):** `TARGET.docx` references an `Ongoing` transition after `Scheduled` without defining a separate stage between `Scheduled` and `Gather Complete Documents`; currently `Scheduled` transitions directly to `Gather Complete Documents` (`ongoing` key). Confirm with stakeholders.
- **OQ-P83-02 (Official Templates):** Official LTR, Credit Memo, and legally binding Contract templates are pending approved source documents.
- **OQ-P83-03 (Malware Scanner):** Automated malware scanning (ClamAV) is not installed on Windows EnvKit; `DocumentVersion::scan_status` remains explicitly marked `scanner_unavailable`.


## Phase 8.3.2 implementation update (2026-12-16)

Authoritative current unresolved decision register: [[Phase 8.3.2 Stakeholder Decision Register]], D01–D18. No decision is approved by the implementation. Eligibility/conversion, ongoing/lost, executive/joint authority, official LTR/memo/contract, signed/conditional evidence, legacy industry, Accounting/regulatory ownership, financial calculations, retention, malware and role combinations remain explicit.
