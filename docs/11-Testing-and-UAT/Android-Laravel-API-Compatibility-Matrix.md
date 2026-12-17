# Android ↔ Laravel Mobile Gateway Compatibility Matrix

| Android operation | Legacy Android path | Isolated Laravel compatibility path | Authentication | Canonical delegate |
| --- | --- | --- | --- | --- |
| Test connection | `GET/POST /api/method/ping` | Same | None | `ping` |
| Pair/register | `POST /api/method/contact_hub.mobile_gateway.register_device` | Same | Single-use pairing code | `pairDevice` |
| Heartbeat | `POST /api/method/contact_hub.mobile_gateway.heartbeat` | Same | `X-MG-Token` + optional device ID | `heartbeat` |
| Poll commands | `POST /api/method/contact_hub.mobile_gateway.poll_commands` | Same | Device token | `heartbeat` |
| Acknowledge | `POST /api/method/contact_hub.mobile_gateway.ack_command` | Same | Device token | `ackCommand` |
| Device status | `POST /api/method/contact_hub.mobile_gateway.device_status` | Same | Device token | Device lookup |
| Deregister | `POST /api/method/contact_hub.mobile_gateway.deregister_device` | Same | Device token | Revocation transaction |
| SMS sync | `POST /api/method/contact_hub.mobile_gateway.sync_sms` | Same | Device token | `inboundSms` per event |
| Call sync | `POST /api/method/contact_hub.mobile_gateway.sync_calls` | Same | Device token | `syncCall` per event |

The compatibility response uses a Frappe-style `message` envelope. SMS and call batches retain the existing provider-event idempotency behavior. The canonical Laravel endpoints under `/api/v1/mobile` remain the preferred contract for new clients.
