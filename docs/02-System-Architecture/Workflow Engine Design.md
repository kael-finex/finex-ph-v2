---
doc_id: DOC-P2-WF-DES
title: Workflow Engine Design
tags: [finex, phase-2, architecture, workflow-engine]
status: proposed
version: 1.0
---

# Workflow Engine Design

Supports all **62 canonical steps** (`STEP-0001`–`STEP-0062`) across `WF-001`–`WF-004` via versioned definitions (`workflow_definitions`, `workflow_versions`, `workflow_steps`) and runtime tracking (`workflow_instances`, `workflow_tasks`, `workflow_transitions`).

## Non-Bypassable Hardcoded Guards
Ordinary workflow configuration **cannot bypass** mandatory financial and compliance controls; these are enforced in dedicated backend Policy/Guard classes:
1. `STEP-0003`: 100% Endorsement Pack completeness before cost logging.
2. `STEP-0009`: AML/PEP/Sanctions/Court screening before any credit decision.
3. `STEP-0015`: Compliance File Review Certification before CRECOM (`STEP-0016`).
4. `STEP-0016`: Tuesday readiness cutoff for Wednesday CRECOM.
5. `STEP-0022` -> `STEP-0023`: Client written `APPROVED` before loan document preparation.
6. `STEP-0027`: Maker-checker + atomic transaction + idempotency on disbursement.
7. `STEP-0042`: Two distinct authorized signatures on Check Deposit Request (-2d).
8. `BP-003 E1/E3/E5`: -7d cutoff, 24h decision (0 fee on decline), -5d fee cutoff/lapse.
9. `BP-004 STEP-0054/0060/0062`: Mandatory Notice of Dishonor, 2nd-bounce Legal notice (retaining Collections ownership), 30d no-progress Legal endorsement gate.

## Related
- [[Workflow Engine Requirements]]
- [[State Machine Register]]
- [[Authorization Architecture]]
