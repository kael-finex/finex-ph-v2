---
doc_id: DOC-P2-QUE-001
title: Queue Architecture
tags: [finex, phase-2, architecture, queues, redis]
status: proposed
version: 1.0
---

# Queue, Scheduler & Redis Architecture

- **Redis Client:** `predis/predis` as the initial PHP Redis client (since `ext-redis` is absent in `envkit` PHP `8.5.13`; `phpredis` remains an optional future upgrade).
- **Worker Strategy:**
  - **Windows Dev (`envkit`):** Standard `php artisan queue:work redis --queue=high,notifications,default` (because `ext-pcntl`/`ext-posix` required by Horizon are unavailable on native Windows PHP).
  - **Linux / WSL2 / Docker / Production:** **Laravel Horizon** supervising balanced Redis worker pools.
- **Queue Separation:**
  - `high`: Post-commit workflow notifications, SLA alerts, approval requests.
  - `notifications`: Repayment reminder emails (-11d), conditional/confirmation extension emails.
  - `default`: Document hash verification, report generation, archival tasks.
- **Reliability & Concurrency Controls:**
  - Exponential backoff retries (`$tries = 3`, `$backoff = [30, 120, 300]`) + `failed_jobs` table alerting.
  - `ShouldBeUnique` + Redis distributed locks (`Cache::lock()`) for scheduled cycle generation and extension auto-lapse.
  - Laravel Scheduler `withoutOverlapping()` on AR Projection prep, reminder dispatch, -5d extension lapse sweep, and TAT SLA monitors.
  - **Redis is never the authoritative financial database**; MariaDB/MySQL remains the sole source of truth.

## Related
- [[WebSocket Architecture]]
- [[Dependency Compatibility Report]]
- [[Deployment Architecture]]
