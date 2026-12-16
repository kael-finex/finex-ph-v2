# Document Access Control Matrix

| Action | CRO / User | Sales Mgr | CAD | Credit Investigator | HR | CEO / COO | Dev | Outsider |
|---|---|---|---|---|---|---|---|---|
| Upload Attachment (`documents.upload`) | Lead (Own/Assigned) | Lead | Opportunity | Opportunity | Insurance | — | — | 403 |
| Preview / Download (`documents.view` / `download`) | Lead (Own/Assigned) | Lead | Opportunity | Opportunity | Insurance | Yes | Inspect | 403 |
| Verify / Reject / N/A (`documents.review`) | **Blocked** | **Blocked** | Yes | Yes | **Blocked** | — | **Blocked** | 403 |
