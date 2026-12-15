---
doc_id: DOC-P3-QUE-001
title: Queue Worker Configuration
tags: [finex, phase-3, queues]
status: active
version: 1.0
---

# Queue Worker Configuration

- **Windows Dev:** Native Laravel queue worker via `scripts/start-queue.cmd`:
  `php artisan queue:work redis --queue=high,notifications,default --tries=3 --backoff=30 --timeout=90`
- **Production / Linux:** Laravel Horizon on compatible Linux/WSL2/Docker (requires `ext-pcntl`, `ext-posix`).
- **Scheduler:** `scripts/start-scheduler.cmd` (`php artisan schedule:work`).

## Related
- [[Queue Architecture]]
- [[Development Startup Guide]]
