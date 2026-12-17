# Credit Review Verification

- Application checklist review supports issue date, expiry date, verification state, review notes and audit history.
- Checklist transitions continue to enforce document requirements, malware status and server-side authorization.
- Executive override is restricted to CEO/COO, requires the exact missing-item list and a reason of at least 20 characters, and is consumed once for one transition.
- An override does not bypass approval, task, authorization, compliance, insurance or financial gates.
- Return transitions record the reason, increment return count once, reassign the workflow to CRO and notify the assigned CRO.

Regression evidence is in `tests/Feature/Lending/Milestone1ControlsTest.php` and `tests/Feature/Lending/CreditAssessmentTest.php`.
