# Skipped PHPUnit Assessment

The isolated full suite currently reports 11 skipped Fortify starter tests. They are conditional skips, not successful tests and not evidence of a working mail provider. `config/fortify.php` has registration and email-verification features disabled for this application profile, so the test helper intentionally skips these cases.

| Scenario | Classification | Required evidence before closure |
|---|---|---|
| Email verification screen can be rendered | Environment/config blocked | Enable approved feature in an isolated profile and render through browser |
| Unverified users are redirected to email verification prompt | Environment/config blocked | Same isolated profile plus authenticated browser trace |
| Email can be verified | Environment/config blocked | Real signed verification URL and persisted `email_verified_at` |
| Email is not verified with invalid hash | Environment/config blocked | Browser/API negative test |
| Email is not verified with invalid user id | Environment/config blocked | Browser/API negative test |
| Verified user redirected to dashboard from verification prompt | Environment/config blocked | Browser trace |
| Already verified user visiting link redirects without event | Environment/config blocked | Browser trace and event assertion |
| Registration screen can be rendered | Environment/config blocked | Enable registration in isolated profile and render |
| New users can register | Environment/config blocked | Isolated registration flow and persisted user |
| Sends verification notification | Environment/provider blocked | Approved test mail transport capture |
| Does not send verification notification if email is verified | Environment/provider blocked | Approved test mail transport capture |

No skipped scenario is counted as passed in the independent acceptance decision.
