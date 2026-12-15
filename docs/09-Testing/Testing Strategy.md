---
title: Testing Strategy
tags: [finex, testing, quality]
status: draft
---

# Testing Strategy

## Phase 0 Verification
- Environment health verification via `scripts/verify-environment.ps1`.
- Verification of Git, Python, `uv`, Graphify, PHP, Composer, Node.js, `npm`, Apache, MySQL/MariaDB, Redis, and Obsidian vault configuration.

## Proposed Application Testing (Phase 1+)
- *Proposed:* PHPUnit feature/unit tests for domain services, RBAC policies, SoD rules, and financial transaction idempotency.
- *Proposed:* Static analysis with Larastan (`phpstan.neon`) and code style checks with Laravel Pint (`pint.json`).

## Related
- [[Home]]
- [[Coding Standards]]
- [[Security Principles]]
