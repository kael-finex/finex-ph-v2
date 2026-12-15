---
doc_id: DOC-RBAC-RACI-001
title: Responsibility Assignment Matrix
tags: [finex, phase-1, raci, rbac]
status: proposed
version: 1.0
---

# Responsibility Assignment Matrix (RACI)

> [!NOTE]
> Assignments marked `(Proposed)` are inferred for software modeling and require stakeholder validation.

| Activity / Gate | R (Responsible) | A (Accountable) | C (Consulted) | I (Informed) |
|---|---|---|---|---|
| `BP-001` Intake & Checklist (`01`–`05`) | CRO (`01`), Internal CAD (`02`–`04`), Office Admin (`05`) | CAD Manager *(Proposed)* | CRO | CAD, Admin |
| `BP-001` Verification & AML (`06`–`11`) | Internal CAD (`06`–`08`,`10`), CCO (`09`), External CAD (`11`) | CAD Manager / CCO | CRO (Virtual CI) | Compliance |
| `BP-001` Analysis & Compliance (`12`–`15`) | CAD Manager (`12`–`14`), CCO (`15`) | CAD Manager / CCO | Internal/External CAD *(Proposed)* | CRECOM |
| `BP-001` Decision & Insurance (`16`–`19`) | CRECOM (`16`), Office Admin (`17`), CAD Mgr (`19`) | CRECOM | CCO, CRO | CRO, Finance |
| `BP-001` Docs & Signing (`20`–`24`) | CRO (`20`,`22`), Finance Admin (`21`,`24`), Loan Doc (`23`) | Loan Doc / Finance *(Proposed)* | Client | Internal CC |
| `BP-001` Book & Release (`25`–`29`) | Office Admin (`25`), Finance Admin (`26`,`29`), `SK` (`27`), Loan Doc (`28`) | Finance Manager / `SK` *(Proposed)* | Accounting | Collections |
| `BP-001` Closeout (`30`–`34`) | Loan Doc (`30`–`32`), CCO/DPO (`33`), AP (`34`) | CCO / DPO *(Proposed)* | Finance Admin | Management |
| `BP-002` Pre-Due Collection (`01`–`09`) | Finance Admin (`01`,`08`), Collection Officer (`02`–`05`), Collections Acct (`05`,`07`,`08`) | Collections / Finance *(Proposed)* | Finance | Client |
| `BP-003` Extension Request (`E1`–`E9`) | Collections Acct (`E1`,`E2`,`E4`,`E6`,`E7`,`E9`), Finance Mgr (`E3`,`E8`), Finance Admin (`E8`,`E9`) | Finance Manager | Client | Finance, Collections |
| `BP-004` Post-Due & Legal (`01`–`10`) | Finance Admin (`01`), Collection Officer (`02`–`07`,`09`), Collections (`08`,`10`) | Collections / Legal *(Proposed)* | CCO / Legal | Finance |

## Related
- [[Business Role Register]]
- [[Segregation of Duties]]
- [[Department Handoff Matrix]]
