# Master Source Register (Enterprise Architecture Redesign)

Related: [[Master Open Questions Register]], [[Enterprise Redesign Roadmap & Status]], [[Home]]

| Source ID | Filename / Source | Document Title | Revision / Date | Approval Status | Confidentiality | Key Discrepancies / Notes |
|---|---|---|---|---|---|---|
| SRC-001 | `FLSC Loan Application Form - 4-page DRAFT.pdf` | Loan Application & KYC Form (Business Loan + Surety) | `v.12152026 DRAFT` | Draft | Confidential (PII) | Lists >=10% owners, all directors/partners, 2 IDs per signatory, conditional Secondary Signatory, 11 AML/PEP/Background questions, 4 Consents, Page 4 Surety/Guarantor. |
| SRC-002 | `FLSC Insurance Form - Pioneer.pdf` | Pioneer Individual Application & Statement of Health + PEP Questions | Unspecified | External Partner Form | Restricted (Health/PII) | Beneficiary pre-filled `Finex.Ph Lending Solutions Corp`. Health responses restricted to authorized insurance/compliance roles only. |
| SRC-003 | `FLSC Loan Computation Payment Schedule 11.25.26.pdf` | Loan Term Sheet & Payment Schedule (Sample) | `14-Dec-2026` | Sample / Unverified Formula | Internal | PHP 2,000,000 @ 3.50%/mo, 6 mos, semi-monthly (12 payments), 5% processing fee, 1% Insurance+DST allowance, DST PHP 1.50/200; extension penalty PHP 10,000 + 5%/day (requires legal review). |
| SRC-004 | `FLSC Credit Approval Memo.pdf` | Credit Approval Memo | Unspecified | Template (Thresholds Unset) | Confidential | Approval authority thresholds (`Credit Head`, `Credit Committee`, `President / CEO`) are blank; must remain configurable until approved. |
| SRC-005 | `FLSC Physical Business Validation Report.docx.pdf` | Physical Business Validation Report (External CI) | `v2-062026` (6 pages) | Operational Template | Confidential | Contains sample investigator name (`Louie G. Balingit`) — must NOT be hardcoded; covers 11 sections including BPLO/Barangay/Neighbor checking & field checklist. |
| SRC-006 | `FLSC BPLO & Barangay Verification.docx.pdf` | BPLO, Barangay Business & Barangay Residential Verification | Unspecified | Operational Template | Confidential | 3 separate verification forms + email confirmation request. |
| SRC-007 | `FLSC Physical Residence Validation Report V2.docx.pdf` | Physical Residence Validation Report (External CI) | `v2-062026` (4 pages) | Operational Template | Restricted (PII/Health) | Contains sensitive family/children/observed health fields; apply data minimization & privacy review before collection. |
| SRC-008 | `FLSC_CAD_File_Process_8.pdf` | Credit Assessment Department — File Process (34 Steps, Phases A–G) | `REV. 2026.09I` | Confirmed Operational | Internal | TAT: A=3h, B=24-48h, C=48h, D=24h, E=24-48h, F=24-48h, G=48-72h. Lists `Atty. Camille` as CCO and `SK` for Step 27 Disbursement. |
| SRC-009 | `FLSC_Collection_Process_Flow_4.pdf` | Collection Process — Pre-Due, Extension Sub-Process (E1–E9) & Post-Due (Tracks A–B) | `REV. 2026.09` (2 sheets) | Confirmed Operational | Internal | 4 monthly deposit cycles (`2nd`, `10th`, `17th`, `25th`); E1–E9 extension cutoff D-7/D-5 (`<= PHP 5M`, non-restructured); Track A vs Track B (48h visit, 2nd bounce legal notice, 30-day legal endorsement). |
| SRC-010 | `2 - LTR - Three Francis (AI-built).pdf` | Large Transaction Report (LTR) — Three Francis | `11/30/2026` | AI-Assisted Draft Reference | Confidential | Sample only; `Total Debt`, `Non-bank Debt`, `Debt-to-Sales Ratio`, `Debt Sustainability Score` marked `Pending`. |
| SRC-011 | `3 - LTR - Cleantech Oct 26 (analyst sample).pdf` | Large Transaction Report (LTR) — Cleantech Group | `11/26/2026` | Analyst Sample | Confidential | Sample only; do not derive proprietary scoring formula from single sample (`37.73%`). |
| SRC-012 | Organizational Chart Photo | FINEX.PH Organizational Chart (28 Positions, 10 Departments) | `REV. 2026.13` | Confirmed Latest Org | Internal | Splits Legal & Compliance into 2 departments (`Atty. Melchor Aranas` in Legal; `Ivy Morales` as Director/Compliance Manager/DPO). Conflicts with `Atty. Camille` in SRC-008/SRC-009. |
| SRC-013 | Industry Requirements Reference | Applicant Requirements by Industry Group (E01–E26, C01–C14, V01–V08) | Unspecified | Pending CAD Review | Internal | 48 total checklist items (26 Endorsement + 14 Completion + 8 CRO/CI) + 5 open CAD questions. |


## Phase 8 Addendum — Dynamic Industry Document Requirements Source
| Source ID | Filename | Document Title | Scope | Approval Status |
|---|---|---|---|---|
| SRC-016 | `FINEX_Document_Report_Only(1).docx` | FINEX File Checklists — 75 Industries (150 pages) | 26 Endorsement Pack + 22 Completion Pack common items + 5 proposed industry-specific Completion items × 75 industries (`IND-01`..`IND-75`) | Draft for internal approval (`draft_internal_approval` / `provisional_draft`) |
