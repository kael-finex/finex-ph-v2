---
doc_id: DOC-P2-EVT-001
title: Event Register
tags: [finex, phase-2, events]
status: proposed
version: 1.0
---

# Event Register

All broadcastable domain events implement `ShouldBroadcastAfterCommit` (dispatched **only after** `DB::commit()`) and carry **minimal non-confidential payloads** (UUIDs, status codes, timestamps).

| Event ID | Event Class | Domain | Broadcast? | Audit Logged? |
|---|---|---|---|---|
| `EVT-0001` | `ApplicationEndorsed` | Loan Application | Yes (CAD private channel) | Yes |
| `EVT-0002` | `ApplicationReturnedToCro` | Loan Application | Yes (CRO private channel) | Yes |
| `EVT-0003` | `AmlScreeningCompleted` | Compliance | Yes (CAD/Compliance) | Yes |
| `EVT-0004` | `ComplianceFileCertified` | Compliance | Yes (CAD/CRECOM) | Yes |
| `EVT-0005` | `CommitteeDecisionRecorded` | Credit Committee | Yes (CAD/CRO) | Yes |
| `EVT-0006` | `ClientAcceptanceRecorded` | Credit Committee | Yes (Loan Doc) | Yes |
| `EVT-0007` | `LoanDisbursed` | Finance & Disbursement | Yes (Loan Doc/Mgmt) | Yes |
| `EVT-0008` | `DepositRequestCountersigned` | Repayment & Cheques | Yes (Finance) | Yes |
| `EVT-0009` | `ExtensionDecisionRecorded` | Extension Management | Yes (Collections) | Yes |
| `EVT-0010` | `ExtensionRequestLapsed` | Extension Management | Yes (Finance/Collections) | Yes |
| `EVT-0011` | `ChequeReturnedBounced` | Repayment & Cheques | Yes (Collections) | Yes |
| `EVT-0012` | `SecondBounceLegalNotified` | Legal Endorsement | Yes (Legal/CCO) | Yes |
| `EVT-0013` | `CaseEndorsedToLegal` | Legal Endorsement | Yes (Legal/Mgmt) | Yes |
| `EVT-0014` | `SlaBreachDetected` | Workflow & Task | Yes (Dept/Mgmt) | Yes |

## Related
- [[Queue Architecture]]
- [[WebSocket Architecture]]
- [[Domain Architecture]]
