---
title: Production Readiness Checklist
tags: [finex, phase-6, production, hardening]
date: 2026-12-15
---

# Production Readiness Checklist

- [x] `APP_ENV=production` & `APP_DEBUG=false` enforced in production template (enables mandatory MFA in `EnsureMfaEnrolled` and disables `/dev/quick-login`).
- [x] Apache HTTPS (`443`) + WSS TLS reverse proxy (`8443` -> Reverb `127.0.0.1:8080`) verified in Phase 4/5.
- [x] Redis queue worker (`high,notifications,default`) & private channel authorization configured.
- [ ] Run online `composer audit` and `npm audit --omit=dev` in CI/CD before production release.
- [ ] Approve & configure `AUTH-CH`, `AUTH-CC`, `AUTH-CEO` thresholds in `approval_authority_rules`.
- [ ] Approve Chart of Accounts & automated GL posting rules (`pending_accounting_policy`).
- [ ] Approve regulatory reporting thresholds & penalty/interest policies (`pending_compliance_policy`).
- [ ] Configure automated MySQL/MariaDB backups, private storage backups, log rotation, and Linux Horizon supervisor workers.
- [ ] Complete formal stakeholder UAT sign-off (`Role-Based UAT Scenarios.md`).
