# Phase 8.1 Source Reconciliation Report

**Source Document:** `FINEX_Document_Report_Only(1).docx` (`SRC-016`, 150 pages, 825 tables)
**Verification Method:** Automated XML extraction (`zipfile` + `xml.etree.ElementTree`) compared 1:1 against MariaDB tables (`industries`, `industry_checklist_templates`, `requirement_catalog_items`, `industry_requirement_mappings`).

## Reconciliation Summary
| Check | Source Count | Database Count | Mismatches | Status |
|---|---:|---:|---:|---|
| Industry Templates (`IND-01`..`IND-75`) | 75 | 75 (`+13` legacy unmapped) | 0 | **PASS** |
| Common Endorsement Pack (`E01`–`E26`) | 26 | 26 (canonical, no duplicates) | 0 | **PASS** |
| Common Completion Pack (`C01`–`C22`) | 22 | 22 (canonical, no duplicates) | 0 | **PASS** |
| Industry-Specific Proposed Items (`IND01-P01`..`IND75-P05`) | 375 | 375 | 0 | **PASS** |
| Exact Industry & Document Titles | 75 × 53 = 3,975 mappings | 3,975 mappings | 0 | **PASS** |
| Draft / Approval Status Protection | `Draft for internal approval` | `draft_internal_approval` / `provisional_draft` | 0 | **PASS** |

## Findings
- All 75 industry names, 26 Endorsement Pack titles, 22 Completion Pack titles, and 375 industry-specific proposed titles match the DOCX source verbatim.
- 13 legacy `industries` records from earlier seeders do not have `IndustryChecklistTemplate` rows; `IndustryChecklistPreview.tsx` now explicitly displays an **"Unmapped Industry"** warning when `template === null`.
