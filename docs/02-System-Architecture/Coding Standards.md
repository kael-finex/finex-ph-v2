---
title: Coding Standards
tags: [finex, standards, engineering]
status: active
---

# Coding Standards

## Confirmed Project Rules
- Follow the approved technology stack ([[Technology Stack]]).
- Enforce Modular Monolith boundaries ([[Architecture Overview]]).
- Verify existing code before modifying it.
- Do not introduce unnecessary dependencies.
- Maintain documentation alongside source code.
- Keep Graphify knowledge graph updated on non-confidential changes.

## Proposed Tooling Standards
- *Proposed:* PHP formatting via `laravel/pint` and static analysis via `larastan/larastan` (`phpstan.neon`), both already present in `composer.json`.
- *Proposed:* TypeScript strict type-checking and ESLint/Prettier for React frontend code.

## Related
- [[Home]]
- [[Architecture Overview]]
- [[Security Principles]]
- [[Testing Strategy]]
