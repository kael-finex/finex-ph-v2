# Finex — Integrated Lending Management System

Finex is an enterprise-grade Integrated Lending Management System built as a **Modular Monolith** with multi-layer security (RBAC, record-level permissions, field-level permissions, and segregation of duties).

## Project Structure

- `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/` — Laravel 13 + React/TypeScript (Inertia) application workspace
- `docs/` — Obsidian Knowledge Base Vault (`00-Project-Overview` through `15-Templates`)
- `infrastructure/` — Local and deployment configuration (`apache/`, `mysql/`, `redis/`, `websocket/`, `deployment/`)
- `scripts/` — Repeatable Windows setup (`setup-windows.ps1`) and verification (`verify-environment.ps1`) scripts
- `tests/` — Automated test suites
- `graphify-out/` — Graphify knowledge graph artifacts (ignored by Git)

## Quick Links

- Project Rules: [AGENTS.md](AGENTS.md)
- Knowledge Base Home: [docs/00-Project-Overview/Home.md](docs/00-Project-Overview/Home.md)
- Phase 0 Installation Report: [docs/12-Development-Progress/Phase 0 Installation Report.md](docs/12-Development-Progress/Phase%200%20Installation%20Report.md)
