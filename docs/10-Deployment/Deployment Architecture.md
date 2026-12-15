---
doc_id: DOC-P2-DEP-ARCH
title: Deployment Architecture
tags: [finex, phase-2, deployment, infrastructure]
status: proposed
version: 1.0
---

# Deployment Architecture

## Local Development (`envkit` on Windows)
- **Web:** Apache `2.4.68` (`finex.test`, `DocumentRoot C:/Users/it/Documents/Sites/Finex/public`, HTTPS `:443`).
- **App:** PHP `8.5.13`, `php artisan queue:work redis`, `php artisan reverb:start` (`:8080`), `npm.cmd run dev` (`:5173`).
- **Data:** MariaDB `11.8.10` (`127.0.0.1:3306`), Redis `7.4.2` (`127.0.0.1:6379`).

## Production Target (Linux / WSL2 / Docker — Pending `Q-0058`, `Q-0059`)
- **Web / Proxy:** Apache (or Nginx) TLS termination -> PHP-FPM (`8.5+`) + reverse proxy `/app` WebSocket traffic to Laravel Reverb.
- **Workers & Scheduler:** **Laravel Horizon** supervised by `systemd` / `supervisord` on Linux (enabling `ext-pcntl`/`ext-posix`), plus cron `* * * * * php artisan schedule:run`.
- **Backup & Recovery:** Daily encrypted DB snapshots + incremental private document storage sync to off-host encrypted storage, with quarterly restore verification (`Q-0064`).

## Related
- [[Development Environment]]
- [[Queue Architecture]]
- [[Multi-Layer Security Architecture]]
