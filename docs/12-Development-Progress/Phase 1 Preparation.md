---
title: Phase 1 Preparation
tags: [finex, phase-1, planning]
status: pending_approval
---

# Phase 1 Preparation

## Prerequisites Before Starting Phase 1
1. **Explicit User Approval:** Do not proceed to Phase 1 without user sign-off.
2. **Restart Antigravity (Recommended):** To load the newly configured Graphify MCP server from `mcp_config.json`.
3. **Open Obsidian Vault:** Open `C:\Users\it\Documents\Sites\Finex\docs` in Obsidian `1.15.1` to verify Graph View and Backlinks.
4. **Git Identity & Initial Commit:** Configure local `git config user.name` and `git config user.email` (if not set globally) and create the initial baseline commit on `main`.

## Proposed Architectural Decisions for Phase 1
- **Horizon Runtime:** Decide between WSL2/Docker for Laravel Horizon workers (due to missing `ext-pcntl`/`ext-posix` on Windows PHP).
- **Redis Driver:** Install `predis/predis` or enable `php_redis.dll` for `envkit` PHP `8.5.13`.
- **Database Engine Alignment:** Confirm whether staging/production will use MariaDB `11.8` or Oracle MySQL `8.4`.
- **Application Packages (Phase 1+):** Install Laravel Sanctum, Spatie Laravel Permission, Laravel Reverb, and Laravel Horizon.

## Related
- [[Home]]
- [[Development Roadmap]]
- [[Dependency Compatibility Report]]
- [[Decision Log]]
