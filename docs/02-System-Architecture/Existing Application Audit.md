---
title: Existing Application Audit
tags: [finex, audit, architecture, laravel, react]
status: complete
---

# Existing Application Audit

## Observed Architecture
- **Stack Type:** Full-stack **Inertia.js v3** monolith (`inertiajs/inertia-laravel ^3.0`, `@inertiajs/react ^3.0.0`, `@inertiajs/vite ^3.0.0`).
- **API Style:** Server-driven Inertia responses with **Laravel Wayfinder** (`laravel/wayfinder ^0.1.14`, `@laravel/vite-plugin-wayfinder ^0.1.3`) generating typed TypeScript route/action helpers under `resources/js/actions/` and `resources/js/routes/`. There is **no separate REST API** (`routes/api.php` does not exist).
- **Build & Tooling:** `vite-plus` (`1.8.0` / `@voidzero-dev/vite-plus-core`), React `19.2.0`, TypeScript `5.7.2`, Tailwind CSS v4 (`@tailwindcss/vite ^4.1.11`), Radix UI primitives.

## Authentication & Security Implementation
- **Authentication:** **Laravel Fortify** (`^1.45.0`) using `web` session guard (`email` username, lowercase usernames enabled, home `/dashboard`).
- **MFA & Passkeys:** Two-factor authentication (`TwoFactorAuthenticatable`) and WebAuthn/Passkeys (`PasskeyAuthenticatable`, `@laravel/passkeys ^0.2.0`, `.well-known/passkey-endpoints`).
- **User Model:** `app/Models/User.php` implements `MustVerifyEmail` and `PasskeyUser`, with `#[Hidden]` on `password`, `two_factor_secret`, `two_factor_recovery_codes`, and `remember_token`.
- **Routes:** `routes/web.php` (`/` welcome, `/dashboard` behind `auth` + `verified`) and `routes/settings.php` (profile, password update throttled `6,1`, security settings behind `RequirePassword`).

## Database, Migrations & Testing
- **Migrations:** 5 starter migrations (`users`, `cache`, `jobs`, `passkeys`, `two_factor_columns`).
- **Runtime Env (Non-Secret):** `APP_ENV=local`, `APP_URL=https://finex.test`, `DB_CONNECTION=mysql` (`127.0.0.1:3306`), `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`.
- **Tests & Quality:** PHPUnit `12.5.23` (`42` tests, `147` assertions passing using SQLite `:memory:` in `phpunit.xml`), Larastan `^3.9` (`phpstan.neon`), Laravel Pint `^1.27` (`pint.json`), TypeScript `tsc --noEmit` passing with 0 errors.

## Related
- [[Home]]
- [[Architecture Overview]]
- [[Technology Stack]]
- [[Dependency Compatibility Report]]
- [[Security Readiness Report]]
