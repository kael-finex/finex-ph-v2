---
title: Architecture Overview
tags: [finex, architecture]
status: confirmed
---

# Architecture Overview

## Confirmed Architectural Style
- **Modular Monolith:** Single deployable Laravel + React/Inertia application organized into cleanly bounded domain modules.

## Proposed Architectural Decisions
- *Proposed:* Domain modules will communicate through explicit service/contract boundaries rather than direct cross-module database queries.
- *Proposed:* Real-time events will use Laravel Reverb; background queues and scheduled jobs will use Redis + Laravel Horizon; API/session auth will use Laravel Sanctum.
- *Proposed:* All financial mutations will execute inside database transactions with idempotency protection and immutable audit logging.

## Related
- [[Home]]
- [[Technology Stack]]
- [[Security Principles]]
- [[RBAC Principles]]
- [[Decision Log]]
