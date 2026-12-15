---
doc_id: DOC-P3-APA-001
title: Apache Security Configuration
tags: [finex, phase-3, apache, security]
status: active
version: 1.0
---

# Apache Security Configuration

- **Project-Level (`public/.htaccess`):** Enforced top-level `Options -Indexes` and `<FilesMatch "^\.(env|git|htaccess)"> Require all denied </FilesMatch>`, plus `SecurityHeadersMiddleware` (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`).
- **Manual `envkit` Note:** Global `envkit-apache.conf` (`Options Indexes FollowSymLinks ExecCGI` on `finex.test` and `Listen 0.0.0.0:80/443`) was not modified directly to avoid breaking `envkit`-managed regeneration or unrelated sites; harden before any non-local exposure.

## Related
- [[Security Readiness Report]]
- [[Multi-Layer Security Architecture]]
