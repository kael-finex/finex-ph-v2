---
doc_id: DOC-P3-RED-001
title: Redis Configuration
tags: [finex, phase-3, redis]
status: active
version: 1.0
---

# Redis Configuration

- **Client:** `predis/predis` `v3.8.1` (`REDIS_CLIENT=predis` in `.env`).
- **Service:** `envkit` Redis `7.4.2` bound to `127.0.0.1:6379`.
- **Isolation:** `REDIS_PREFIX=finex_` and `CACHE_PREFIX=finex_cache_` prevent collisions with other `envkit` projects.
- **Usage:** `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=database` (database sessions enable instant `User::revokeAllSessions()` on suspension).
- **Verified:** `Cache::store('redis')->put/get` returned `ok`.

## Related
- [[Queue Worker Configuration]]
- [[Reverb Configuration]]
