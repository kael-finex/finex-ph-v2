---
doc_id: DOC-P3-DEV-001
title: Development Startup Guide
tags: [finex, phase-3, development, scripts]
status: active
version: 1.0
---

# Development Startup Guide (Windows `envkit`)

All `.cmd` scripts work under Windows PowerShell `Restricted` ExecutionPolicy without bypassing security:

- `scripts\verify-environment.cmd` — Verify installed binaries and workspace files
- `scripts\start-dev.cmd` — Launch Vite, Queue Worker, Reverb, and Scheduler windows
- `scripts\start-vite.cmd` — Run `npm.cmd run dev` (`:5173`)
- `scripts\start-queue.cmd` — Run Redis queue worker (`high,notifications,default`)
- `scripts\start-reverb.cmd` — Start Reverb (`127.0.0.1:8080`)
- `scripts\start-scheduler.cmd` — Run `php artisan schedule:work`
- `scripts\run-tests.cmd` — Run `php artisan test`
- **Web URL:** `https://finex.test`

## Related
- [[Development Environment]]
- [[Queue Worker Configuration]]
- [[Reverb Configuration]]
