# Approval and Override Verification

The override service emits immutable evidence with actor, transition, required missing items, reason and timestamp. A pending override is matched to one exact transition and consumed transactionally. The override path is unavailable to non-CEO/COO users and does not relax unrelated workflow gates.

Committee decisions use CEO/COO role checks, permission checks, conditional/return reason validation and row locking. The test suite includes an archived committee-role rejection regression.
