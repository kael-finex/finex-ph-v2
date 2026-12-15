---
title: Phase 0 Installation Report
tags: [finex, phase-0, report]
status: complete
---

# Phase 0 Installation Report

## Component Verification Table

| Component | Required Version | Installed Version | Status | Installation Path | Remarks |
|---|---|---|---|---|---|
| Git | Latest stable | 2.55.0.windows.1 | VERIFIED | System PATH | `git init -b main` verified |
| Python (system) | 3.12+ | 3.14.6 | VERIFIED | `envkit` / PATH | Pre-installed |
| Python (Graphify) | 3.12 | 3.12.16 | INSTALLED | `uv` managed | Installed via `uv python install 3.12` |
| uv | Latest stable | 0.13.15 | VERIFIED | System PATH | Pre-installed |
| Graphify | Latest (`graphifyy`) | 0.9.130 | VERIFIED | `C:\Users\it\.local\bin\graphify.exe` | Installed via `uv tool install --python 3.12 graphifyy` |
| Antigravity Integration | Official | 0.9.130 | VERIFIED | `.agents/rules/graphify.md`, `.agents/workflows/graphify.md`, `~/.gemini/config/skills/graphify/` | Installed via `graphify antigravity install` |
| Obsidian Desktop | Latest stable | 1.15.1 | VERIFIED | `C:\Users\it\AppData\Local\Programs\Obsidian\Obsidian.exe` | Installed via `winget`; open `docs/` as vault |
| Graphify MCP | `graphify.serve` | 0.9.130 | CONFIGURED | `C:\Users\it\.gemini\antigravity\mcp_config.json` | Pinned `--python 3.12`; restart Antigravity to load |
| Obsidian Vault | Core features | — | CONFIGURED | `C:\Users\it\Documents\Sites\Finex\docs\.obsidian\` | Core plugins enabled; community plugins disabled |
| PHP | Laravel 13 compatible | 8.5.13 | VERIFIED | `C:\Users\it\AppData\Local\envkit\services\php\8.5.13\php.exe` | Pre-installed via `envkit` |
| Composer | Latest stable | 2.11.3 | VERIFIED | System PATH | Pre-installed |
| Node.js | LTS / compatible | v26.4.0 | VERIFIED | `C:\Users\it\AppData\Local\envkit\services\nodejs\26.4.0\` | Pre-installed via `envkit` |
| npm | Compatible | 11.17.0 | VERIFIED | `C:\Users\it\AppData\Local\envkit\services\nodejs\26.4.0\npm.cmd` | Use `npm.cmd` in PowerShell (`.ps1` blocked by ExecutionPolicy) |
| Apache HTTP Server | 2.4.x | 2.4.68 (Win64) | VERIFIED | `C:\Users\it\AppData\Local\envkit\services\apache\2.4.68\Apache24\bin\httpd.exe` | Listening on ports 80 & 443 |
| MySQL / MariaDB | MySQL-compatible | 11.8.10-MariaDB | VERIFIED | `C:\Users\it\AppData\Local\envkit\services\mysql\11.8.10\bin\mysql.exe` | Listening on `127.0.0.1:3306` |
| Redis | Redis-compatible | 7.4.2 | VERIFIED | `C:\Users\it\AppData\Local\envkit\services\redis\7.4.2\redis-server.exe` | Listening on `127.0.0.1:6379` |
| Knowledge Graph | Initial build | 77 nodes, 104 edges | VERIFIED | `C:\Users\it\Documents\Sites\Finex\graphify-out\` | Includes `graph.json`, `graph.html`, `GRAPH_REPORT.md`, and `obsidian/` export |

## Related
- [[Home]]
- [[Phase 0 Checklist]]
- [[Development Environment]]
