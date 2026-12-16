# Phase 8.3.2 Document Security Report

Implementation verification, 16 December 2026. Branch `feature/phase-8.3.2-final-qa-remediation`; starting committed baseline `0d3dcc44c8c6b9af0f283f6cbd791ff2c66d28f4`. Original independent baseline `5948bdcad5da4cb53e376817bb347fcdf47514f0`; prior retest target `a6dce5610cb3b9066e1139de3f8b2ee1486b6d01`. This is implementation evidence, **not independent acceptance**. Original reports in `C:/Users/it/Documents/Sites/Finex-QA` are preserved.

`DocumentAuthorizationService` uses one query predicate for document enumeration, metadata, versions, preview, download and review. Assigned CRO/User scope applies to Leads. Converted Lead evidence remains attached to its original subject and file; access through Opportunity requires both conversion links and the checklist document link, followed by role-category scope. Tests preserve original document/version/path/hash identity and reject invalid links/unrelated categories.

`PrivateDocumentService` accepts only clean current/historical content for delivery/review; all other scan states are rejected. Native S3 version identifiers are captured on upload. Nested rollback callbacks remove the newly written object and suppress pre-commit broadcasts; cleanup errors are logged. Versioned object deletion can leave noncurrent native objects/delete markers subject to retention policy; this is not irreversible erasure certification.

DOMPurify permits necessary formatting and tables but removes links, style, images, forms, scripts and embedded/external resources from DOCX HTML. Preview maximum 10 MiB; converted HTML 2 MiB; ZIP count 1000 and expanded limit 32 MiB; PDF 100 pages; workbook 20 sheets / 100,000 cells; CSV 10,000 rows / 256 columns / 100,000 cells. Formulas render as values, never executable spreadsheet code. PDF loading/render cancellation is explicit. Historical endpoints retain parent/version matching.

The full image/PDF search/rotation/gallery/XLSX/history/fullscreen/mobile/dark rendering matrix was not executed. Existing UI features remain in source; source presence earns no runtime acceptance credit. Live clean preview/download is scanner-blocked. Generic Client/workflow-subject coverage remains incomplete and deny-by-default. Evidence: tests, browser.json, minio.json and lifecycle.json.

Related: [[Phase 8.3.2 Finding Closure Matrix]], [[Phase 8.3.2 Independent Retest Handoff]].
