---
doc_id: DOC-TEST-AC-001
title: Preliminary Acceptance Test Register
tags: [finex, phase-1, testing]
status: proposed
version: 1.0
---

# Preliminary Acceptance Test Register

Maps directly to [[Preliminary Acceptance Criteria]] (`AC-0001`–`AC-0010`) for Phase 2+ PHPUnit feature tests.

| Test ID | Target AC | Verification Objective |
|---|---|---|
| `TEST-AC-01` | `AC-0001` | Verify Step 03 blocks progression & cost logging when Endorsement Pack is incomplete |
| `TEST-AC-02` | `AC-0002` | Verify Step 16 CRECOM agenda rejects files missing AML (`STEP-0009`) or Compliance Cert (`STEP-0015`) |
| `TEST-AC-03` | `AC-0003` | Verify Tuesday cutoff defers late applications to next Wednesday |
| `TEST-AC-04` | `AC-0004` | Verify Step 23 blocks loan document generation without Step 22 `APPROVED` evidence |
| `TEST-AC-05` | `AC-0005` | Verify Step 27 disbursement enforces idempotency key, atomic transaction, and maker-checker |
| `TEST-AC-06` | `AC-0006` | Verify Step 34 CAD closeout keeps Loan Account active |
| `TEST-AC-07` | `AC-0007` | Verify 4 monthly AR cycles & obligation-level reminder isolation |
| `TEST-AC-08` | `AC-0008` | Verify Step 42 Check Deposit Request rejects single-user or same-user dual signature |
| `TEST-AC-09` | `AC-0009` | Verify BP-003 -7d cutoff, 0 fee on decline, and -5d unpaid auto-lapse |
| `TEST-AC-10` | `AC-0010` | Verify BP-004 mandatory Notice of Dishonor, 2nd-bounce Legal notice, and 30d Legal endorsement gate |

## Related
- [[Preliminary Acceptance Criteria]]
- [[Workflow Test Requirements]]
- [[Security Test Requirements]]
