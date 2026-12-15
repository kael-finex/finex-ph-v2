# Finex — Project Instructions & Permanent Rules

## Project Identity
- **Project Name:** Finex (Integrated Lending Management System)
- **Architecture:** Modular Monolith
- **Application Type:** Multi-user enterprise web application
- **Project Root:** `C:\Users\it\Documents\Sites\Finex`
- **Knowledge Base:** Obsidian Vault at `docs/`
- **Knowledge Graph:** Graphify output at `graphify-out/`

## Approved Technology Stack
- **Backend:** PHP 8.5+, Laravel 13, Composer, Laravel Reverb, Laravel Horizon, Laravel Sanctum, Spatie Laravel Permission
- **Frontend:** React, TypeScript, Node.js, npm, Vite, Inertia.js
- **Infrastructure & Data:** Apache HTTP Server, MySQL / MariaDB, Redis
- **Tooling & Knowledge:** Git, Python 3.12+, uv, Graphify, Obsidian

## Permanent Engineering & Security Rules
1. **Follow the approved technology stack.** Do not introduce unapproved frameworks or services.
2. **Use modular monolith architecture.** Keep domain modules cleanly bounded with explicit interfaces.
3. **Apply secure-by-default development practices.** Validate all inputs, escape outputs, and enforce least privilege.
4. **Enforce backend authorization.** Every endpoint, action, record, and sensitive field must be authorized server-side (RBAC, record-level, field-level, and segregation of duties).
5. **Never hardcode employee names or credentials.** All identities, roles, secrets, and keys must come from configuration or database records.
6. **Never bypass workflow approval gates.** Loan origination, underwriting, approval, and disbursement state transitions must obey configured approval workflows.
7. **Maintain comprehensive audit trails.** Log security-relevant and financial state changes immutably with actor, timestamp, and context.
8. **Use database transactions for financial operations.** Wrap ledger, repayment, fee, and disbursement mutations in atomic database transactions.
9. **Prevent duplicate financial transactions.** Enforce idempotency keys and database uniqueness constraints on financial operations.
10. **Maintain documentation alongside source code.** Update relevant Markdown notes in `docs/` whenever architecture, schemas, APIs, or workflows change.
11. **Maintain Graphify knowledge graph relationships.** Keep `graphify-out/` current via `graphify update` on non-confidential code and docs.
12. **Use Obsidian as the central project knowledge base.** Link related notes using `[[Wiki Links]]`.
13. **Verify existing code before modifying it.** Inspect files, tests, and schemas before proposing or applying edits.
14. **Do not introduce unnecessary dependencies.** Prefer built-in framework capabilities and approved packages.
15. **Do not perform destructive operations without approval.** Never drop databases, delete production-like data, or force-push without explicit user approval.
16. **Never expose confidential borrower information to external AI services.** Exclude PII, borrower records, and financial statements from external prompts and indexing.
17. **Never index secrets, credentials, or production financial records.** Keep `.env`, keys, dumps, and confidential folders excluded from Git and Graphify.
18. **Do not proceed to another development phase without approval.** Complete and verify the current phase before starting the next.
