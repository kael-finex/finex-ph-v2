# Android Physical-Device Test Checklist

This checklist is an operator procedure, not a claim that physical testing has passed. Use fictional contacts and a company-controlled test device only. Never reuse an exposed or expired pairing code.

## Controlled setup

- [ ] Obtain explicit operator approval for the test window.
- [ ] Confirm the public HTTPS hostname and that it points to the approved candidate deployment.
- [ ] Confirm no real borrower numbers, bulk messaging, or collection reminders will be used.
- [ ] Prepare one authorized test device and a fictional contact.

## Pairing

1. [ ] Open FINEX **Integrations Administration → Mobile Gateway**.
2. [ ] Enter a test device name, company mobile number, and assigned department.
3. [ ] Generate a fresh pairing code and record its expiry time (five minutes).
4. [ ] Open the existing Contact Hub Mobile Gateway Android application.
5. [ ] Enter the approved public server URL and pairing code.
6. [ ] Select **Test Connection**. Require the safe JSON ping response.
7. [ ] Select **Register Device**. Confirm the app displays **Paired**.
8. [ ] Confirm FINEX lists the registered device and assigned department/company number.
9. [ ] Confirm heartbeat and device status timestamps update.
10. [ ] Attempt the same pairing code again; it must be rejected.

## SMS acceptance (only after pairing and explicit authorization)

- [ ] Create one outbound test command to a company-controlled test number.
- [ ] Confirm command retrieval, transmission, acknowledgement, and sent/failed status.
- [ ] Send one inbound test SMS and verify contact matching, employee attribution where supported, notification recipient, and communication history.
- [ ] Replay the same provider event; no duplicate record may be created.
- [ ] Revoke the device, verify offline rejection, then pair again with a new code if authorized.

## Call acceptance

- [ ] Verify supported dialer command and incoming/outgoing/missed history.
- [ ] Verify duration, contact matching, attribution, and duplicate-event protection.
- [ ] Do not interpret this as browser voice streaming; Dinstar/Asterisk/SIP.js is a separate integration.

## Safe diagnostics

| Result | Check |
| --- | --- |
| DNS/TLS error | Hostname, certificate, and Cloudflare connectivity. |
| 404 | Wrong origin/vhost or route not deployed. |
| 401 | Missing/invalid device token. |
| 403 | Token/device binding or authorization mismatch. |
| 419 | CSRF/session route used instead of device API route. Do not disable CSRF globally. |
| 422 | Invalid/expired/consumed pairing code or request validation. |
| 429 | Rate limit; wait and investigate abuse/clock skew. |
| 500 | Inspect server-side logs privately; never expose diagnostics to the device. |

Physical pairing, SMS transmission, and calls remain **NOT TESTED** until all boxes have operator evidence.
