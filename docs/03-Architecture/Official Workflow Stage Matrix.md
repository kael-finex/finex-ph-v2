# Official Workflow Stage Matrix (`TARGET.docx`)

## 1. Leads Pipeline (`leads_provisional`)
| Order | Internal Key | Official Display Name | Authorized Roles | Notes |
|---|---|---|---|---|
| 1 | `new` | New | CRO, Sales Manager, User | Default stage; incomplete docs allowed |
| 2 | `contacted` | Contact Ongoing | CRO, Sales Manager, User | Comms logs & follow-ups |
| 3 | `qualified` | Qualified | CRO, Sales Manager, User | Preliminary qualification |
| 4 | `requirements_collected` | Collect Requirements | CRO, Sales Manager, User | 75-industry dynamic checklist |
| 5 | `complete` | Initial Requirements Completed | CRO, Sales Manager, User | Core Endorsement Pack (`E01`, `E02`, `E03`, `E26`) check |
| 6 | `converted` | Converted / Won | CRO, Sales Manager, User | Triggered only via transactional `Convert to Opportunity` |
| 7 | `lost` | Lost | CRO, Sales Manager, User | Filterable outcome with mandatory `lost_reason` |

## 2. Opportunities Pipeline (`opportunities`)
| Order | Internal Key | Official Display Name | Authorized Roles |
|---|---|---|---|
| 1 | `new` | For Schedule | CAD, Credit Investigator |
| 2 | `scheduled` | Scheduled | CAD, Credit Investigator |
| 3 | `ongoing` | Gather Complete Documents | CAD, Credit Investigator |
| 4 | `for_approval` | For Approval | CEO, COO |
| 5 | `contracted` | Processing Contract | CAD |
| 6 | `awaiting_insurance` | Processing Insurance | CAD, HR |
| 7 | `for_disbursement` | Disbursement | CAD (prepares completed records for Accounting) |
| 8 | `lost` | Lost | Authorized stage owner |


## Phase 8.3.2 implementation update (2026-12-16)

Current labels and stable keys are retained. New records must begin new; converted only through transactional conversion. Qualified → Collect Requirements allows zero documents, but exit/conversion requires applicable clean evidence. No new stage/pipeline or authority policy was invented. See [[Phase 8.3.2 Workflow Integrity Report]].
