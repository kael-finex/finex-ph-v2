---
doc_id: DOC-WF-XD-TAT
title: TAT and SLA Matrix
tags: [finex, phase-1, tat, sla]
status: active
version: 1.0
---

# TAT and SLA Matrix

| ID | Scope | Source Timing | Timing Basis | Escalation / SLA |
|---|---|---|---|---|
| `TAT-0001`–`0007` | BP-001 Phases A–G | 3h, 24–48h, 48h, 24h, 24–48h, 24–48h, 48–72h | `PENDING VERIFICATION` (`Q-0040`) | `SLA-0001` (`Q-0042` `PENDING VERIFICATION`) |
| `TAT-0008` | BP-001 Step 01 & Step 19 | Same day | Event-relative | `SLA-0002` |
| `TAT-0009` | BP-001 Step 16 | Wednesday weekly / Tuesday ready | Fixed weekly calendar | `Q-0018`, `Q-0019` |
| `TAT-0010` | BP-002 AR Projection | 20th, 28th, 5th, 12th | Fixed calendar dates | `Q-0038`, `Q-0039` |
| `TAT-0011` | BP-002 Pre-Due Steps | -12d, -11d, -9d, -8d, -7d, -5d, -2d, 0d | Event-relative (Deposit Date) | `SLA-0003` |
| `TAT-0012` | BP-003 E3 Decision | Within 24 hours of receipt | Event-relative | `Q-0036` |
| `TAT-0013` | BP-003 E5 Fee Settlement | 5 days before deposit (2-day window noted) | Fixed cutoff / Event-relative | Auto-lapse if unpaid (`Q-0036`) |
| `TAT-0014` | BP-004 Step 05 Field Visit | Within 48 hours of bounced cheque | Event-relative | `Q-0040` |
| `TAT-0015` | BP-004 Step 10 Legal Endorsement | 30 days from 1st bounce with no progress | Event-relative | `Q-0047`–`Q-0049` |

## Related
- [[Credit Assessment TAT Matrix]]
- [[Collection Cycle Calendar]]
- [[Open Questions Register]]
