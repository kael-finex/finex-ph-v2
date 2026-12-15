---
doc_id: DOC-P3-CHAT-001
title: Chatter and Collaboration Architecture
tags: [finex, collaboration, chatter]
status: proposed
version: 1.0
---

# Chatter and Collaboration Architecture

- **Capabilities:** Internal comments, authorized `@mentions`, record followers (`record_followers`), activity scheduling, task assignment, workflow transition messages, document review summaries, and approval events.
- **Separation from Audit:** Chatter (`record_comments`) is for operational collaboration and **never** replaces the immutable `audit_logs` subsystem.
- **Security:** Record-level Policy checks gate all reads/posts; user-generated content is sanitized against XSS; WebSocket broadcasts omit confidential borrower/financial text.

## Related
- [[Record Detail Architecture]]
- [[Activity Scheduling Architecture]]
- [[Audit Logging Implementation]]
