# Mobile Gateway Controlled-Integration Rollback Plan

This plan applies only after a separately approved deployment of the candidate. The current candidate has not been deployed.

1. Stop accepting new device pairings at the deployment boundary using the approved maintenance/change procedure.
2. Revert the application artifact to the previously approved running revision, not by resetting the shared checkout.
3. Restore the prior compiled asset artifact and clear only the deployment's application cache through the normal release mechanism.
4. Do not delete device records, pairing audit events, communication history, or security audit records.
5. Revoke any test device tokens issued during the failed window and generate fresh pairing codes after recovery.
6. Verify `GET /api/method/ping`, authenticated status, and notification feed access from a controlled client.
7. Record the incident, revision, time window, affected device IDs, and operator approvals.

If a database schema change is ever proposed, it requires a separate reviewed migration and backup/restore plan. This candidate introduces no database migration and no shared-database change.
