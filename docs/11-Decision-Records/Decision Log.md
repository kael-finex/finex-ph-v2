---
title: Decision Log
tags: [finex, adr, decisions]
status: active
---

# Decision Log

| ID | Date | Decision | Rationale | Status |
|---|---|---|---|---|
| ADR-001 | 2026-12-15 | Use `C:\Users\it\Documents\Sites\Finex` as Project Root | Active workspace already contains the Laravel 13 + React starter kit; confirmed by user | Accepted |
| ADR-002 | 2026-12-15 | Reuse existing `envkit` services (PHP 8.5.13, Node v26.4.0, Apache 2.4.68, MariaDB 11.8.10, Redis 7.4.2) | Avoids reinstalling or conflicting with working local services | Accepted |
| ADR-003 | 2026-12-15 | Install `graphifyy` v0.9.130 via `uv` with Python 3.12 | Follows official Graphify installation method without polluting system Python | Accepted |
| ADR-004 | 2026-12-15 | Keep Git initialized locally on `main` without remote | Respects Phase 0 boundary; no remote push without approval | Accepted |
| ADR-005 | 2026-12-15 | Pin `--python 3.12` for Graphify MCP in `mcp_config.json` | Prevents `uv run` from building `tree-sitter` from source on Python 3.14/3.15 | Accepted |
| ADR-006 | 2026-12-15 | Provide `scripts/verify-environment.cmd` alongside `.ps1` | Compatible with Windows PowerShell `Restricted` ExecutionPolicy without bypassing security | Accepted |

## Related
- [[Home]]
- [[Architecture Overview]]
- [[Development Environment]]
