# Workflow Authorization Matrix (`TARGET.docx`)

## Leads Pipeline
| Stage | Internal Key | Authorized Roles | Notes |
|---|---|---|---|
| New | `new` | CRO, Sales Manager, User | `User` scoped to `assigned_cro_id = user.id` |
| Contact Ongoing | `contacted` | CRO, Sales Manager, User | — |
| Qualified | `qualified` | CRO, Sales Manager, User | — |
| Collect Requirements | `requirements_collected` | CRO, Sales Manager, User | Industry checklist attached; incomplete docs allowed at intake |
| Initial Requirements completed | `complete` | CRO, Sales Manager, User | Validates core Endorsement Pack (`E01`, `E02`, `E03`, `E26`) |
| Converted / Won | `converted` | CRO, Sales Manager, User | Triggered via `Convert to Opportunity` transaction only |
| Lost | `lost` | CRO, Sales Manager, User | Requires `lost_reason` |

## Opportunities Pipeline
| Stage | Internal Key | Authorized Roles |
|---|---|---|
| For Schedule | `new` | CAD, Credit Investigator |
| Scheduled | `scheduled` | CAD, Credit Investigator |
| Gather complete documents | `ongoing` | CAD, Credit Investigator |
| For Approval | `for_approval` | CEO, COO |
| Processing Contract | `contracted` | CAD |
| Processing Insurance | `awaiting_insurance` | CAD, HR |
| Disbursement | `for_disbursement` | CAD (prepares completed records for Accounting) |
| Lost | `lost` | Authorized stage owner (`PipelineTransitionService`) |
