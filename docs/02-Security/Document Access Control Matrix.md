# Document Access Control Matrix

| Action | CRO / User | Sales Mgr | CAD | Credit Investigator | HR | CEO / COO | Dev | Outsider |
|---|---|---|---|---|---|---|---|---|
| Upload Attachment (`documents.upload`) | Lead (Own/Assigned) | Lead | Opportunity | Opportunity | Insurance | — | — | 403 |
| Preview / Download (`documents.view` / `download`) | Lead (Own/Assigned) | Lead | Opportunity | Opportunity | Insurance | Yes | Inspect | 403 |
| Verify / Reject / N/A (`documents.review`) | **Blocked** | **Blocked** | Yes | Yes | **Blocked** | — | **Blocked** | 403 |


## Phase 8.3.2 implementation update (2026-12-16)

This update supersedes any earlier Dev Inspect/blanket business-access entry: Developer is denied borrower document content. CRO/User require assigned Lead ownership. Opportunity and carried Lead evidence require canonical parent and role category access; both conversion links plus checklist link must agree. Content/review requires clean scan. Generic Client/workflow-subject runtime coverage is incomplete and unknown paths deny by default. See [[Phase 8.3.2 Document Security Report]].
