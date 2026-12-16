# Role-Based Access Matrix (Official 9 Roles)

| Capability / Workspace | Dev | CEO | COO | Sales Mgr | CRO | User | CAD | CI | HR |
|---|---|---|---|---|---|---|---|---|---|
| Admin / Users / Roles / Settings | Full | — | — | — | — | — | — | — | — |
| Industry Checklist Config | Edit/Draft | Approve/Publish | — | — | — | — | — | — | — |
| Executive Dashboard | — | Full | Full | — | — | — | — | — | — |
| Leads Pipeline (`/crm/leads`) | — | View | View | Team | Assigned/Team | Assigned Only | — | — | — |
| Lead-to-Opportunity Conversion | — | — | — | Yes | Yes | Assigned Only | — | — | — |
| Opportunities (`/opportunities`) | — | `For Approval` | `For Approval` | View | View | — | Schedule/Docs/Contract/Ins/Disb | Schedule/Docs | `Processing Insurance` |
| Document Verification (`documents.review`) | — | — | — | — | Upload Only | Upload Only | Verify/Reject | Verify | Upload Only |
| Business/Financial Approval Gates | Blocked | Yes | Yes | — | — | — | — | — | — |
