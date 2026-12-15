---
title: Development Environment
tags: [finex, environment, devops]
status: active
---

# Development Environment

## Local Workspace
- **Project Root:** `C:\Users\it\Documents\Sites\Finex`
- **Obsidian Vault:** `C:\Users\it\Documents\Sites\Finex\docs`
- **Scripts:** `scripts/setup-windows.ps1`, `scripts/verify-environment.ps1`

## Local Service Ports (Proposed Defaults)
| Service | Proposed Port | Local Binding |
|---|---|---|
| Apache HTTP | 80 | 0.0.0.0:80 (envkit) |
| Apache HTTPS | 443 | 0.0.0.0:443 (envkit) |
| MySQL / MariaDB | 3306 | 127.0.0.1:3306 (envkit) |
| Redis | 6379 | 127.0.0.1:6379 (envkit) |
| React Vite | 5173 | On-demand |
| Laravel Dev Server | 8000 | On-demand |
| Laravel Reverb | 8080 | On-demand |

## Related
- [[Home]]
- [[Technology Stack]]
- [[Installation Guide]]
- [[Phase 0 Installation Report]]
