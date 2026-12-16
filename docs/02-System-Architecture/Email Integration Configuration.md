---
title: Email Integration Configuration
tags: [finex, integrations, smtp, imap, security]
status: implemented_with_provider_limitations
date: 2026-12-16
---

# Email Integration Configuration

Developer administrators with `settings.manage` configure company email under `/admin/integrations` → Email Accounts. Configuration uses the existing encrypted `IntegrationSetting` record; no database migration or additional package is required.

## Configuration fields

| Area | Fields |
|---|---|
| Account | Display name, enable/disable integration, From address |
| SMTP | Host, port, STARTTLS or implicit SSL/TLS, username, password |
| IMAP | Host, port, STARTTLS or implicit SSL/TLS, username, password, mailbox/folder (`INBOX` by default) |

Standard defaults are SMTP 587 with STARTTLS, IMAP 993 with implicit SSL/TLS. IMAP STARTTLS commonly uses port 143. Administrators must use their provider's actual settings. IMAP is optional; leaving its host empty keeps an outgoing-only configuration.

Usernames are shown only on this authorized administration page. Passwords remain encrypted at rest and are never serialized to the frontend. The page receives only password-presence flags. Blank credential fields preserve saved values. Changing a server or username requires password re-entry before the stored secret can be used for that destination/account. Leading/trailing password spaces are preserved. Password and mailbox values cannot contain CR, LF or NUL characters.

Disabled drafts may be saved without IMAP credentials. Enabling email with an IMAP host requires both IMAP credentials as well as the SMTP password. Saving settings does not assert that provider authentication succeeded. The global enable flag is not changed by connection tests.

## Save and test behavior

The form displays field validation, save confirmation, test progress and per-protocol results. Unsaved changes must be saved before a test can run. Successful saves clear password inputs while retaining the saved-password indicators. Last protocol check results survive reload in the provider metadata; changing configuration clears those results.

`EmailConnectionTester` tests the saved configuration. SMTP performs an encrypted connection and authentication without issuing a mail delivery transaction. IMAP validates the server greeting, establishes verified implicit TLS or STARTTLS, logs in, and uses read-only `EXAMINE` to validate the configured folder. It does not fetch messages, set flags, append, delete or expunge. SMTP response operations use a 15-second timeout; IMAP operations have bounded reads and timeouts. Timeout and TLS/certificate failures are distinguished from rejected authentication. Token HTTP requests have a 15-second timeout and do not follow redirects. Unencrypted credential tests are refused.

Results omit credentials and server authentication transcripts. Tests do not mark an integration globally healthy or update `last_synced_at`, because authentication is not synchronization. The outgoing conversation path respects implicit SSL/TLS vs STARTTLS and records failure rather than a false `sent` status when email is disabled or the recipient address is missing.

## Provider and synchronization limitations

Outlook.com requires OAuth2/Modern Authentication. FINEX now supports Microsoft OAuth2 authorization-code sign-in with PKCE, encrypted access/refresh tokens, automatic token refresh, and XOAUTH2 authentication for both SMTP and IMAP. Password-based login to Microsoft mail endpoints is refused with setup instructions. A Microsoft app registration and the mailbox owner’s consent are required; a saved mailbox password alone does not establish that connection. See [Microsoft's official settings](https://support.microsoft.com/en-us/outlook/pop-imap-and-smtp-settings-for-outlook-com).

Automatic incoming-mail synchronization and conversation ingestion are not implemented. The UI explicitly distinguishes the read-only login/folder test from synchronization. No messages are sent by configuration tests. Live credentials and enable state are not changed during development verification.

## Verification

`EmailIntegrationSettingsTest` covers persisted SMTP/IMAP fields, encrypted storage, safe frontend projection, blank-credential retention, password-space preservation, server-change password confirmation, validation, administrative authorization, visible test results and disabled-send failure status. `EmailConnectionTesterTest` uses synthetic socket pairs to verify IMAP command escaping, read-only folder checks, authentication refusal/redaction, cleartext refusal and command-injection rejection. These protocol fixtures are not claims of live authenticated provider access.

Related: [[Integration Requirements]], [[Document Storage Architecture]], [[Multi-Layer Security Architecture]].

Initial configuration verification on 2026-12-16: 16 focused tests passed with 132 assertions (isolated SQLite and synthetic protocol fixtures); TypeScript, PHP syntax and production Vite build passed. The browser visual check was blocked by a Windows Firewall dialog. Existing account credentials and enable state were not changed.

## Microsoft OAuth2 configuration and user handoff

Use the existing FINEX app registration in Microsoft Entra. For a personal Outlook.com account, the app registration must support personal Microsoft accounts; select `consumers` in FINEX. Organizational registrations can use their directory tenant ID (single tenant), `organizations`, or `common` as appropriate for the registered account types.

1. In Microsoft Entra app registration Authentication, add a **Web** redirect URI exactly matching the URI displayed in FINEX: normally `https://finex.test/admin/integrations/email/microsoft/callback`. Do not register this server-side flow as an SPA.
2. Configure **Office 365 Exchange Online delegated** permissions `IMAP.AccessAsUser.All` and `SMTP.Send`. FINEX requests `offline_access` for refresh tokens. Outgoing-only configurations omit the IMAP access scope.
3. In FINEX Email Accounts, choose Microsoft OAuth2 and enter the Application (client) ID, account type/tenant, and client secret **value**, not the secret ID. The app secret is encrypted and is never returned in props or flashed on validation errors.
4. Use the same configured Microsoft mailbox email for SMTP and IMAP. Keep SMTP 587/STARTTLS and IMAP 993/SSL on Microsoft's mail hosts. Save settings, choose **Connect Microsoft**, and personally complete sign-in and consent in Microsoft. Existing mailbox passwords are not used for this authentication mode.
5. For Outlook.com, enable IMAP under Settings → Mail → Forwarding and IMAP. Run both saved connection tests after authorization. No test sends mail or downloads message contents.

Callback state is random, session-bound, bound to the initiating Developer, configuration and setting ID, expires after ten minutes, and is consumed once. PKCE uses S256. Configuration changes invalidate pending authorization; changes to the app/account/server binding invalidate old tokens. Refresh operations use a cache lock. Microsoft tokens are refused for non-Microsoft mail hosts, and all TLS certificate checks remain enabled. Disconnect removes local tokens without deleting stored account/app credentials or automatically revoking provider consent.

The connection UI is implemented and tested with fake token responses and synthetic protocol sockets. Actual end-to-end Microsoft consent/login cannot be certified until the owner enters the real app registration and authorizes the account. No live account settings, app registration, credentials or mailbox permissions were changed during code verification. No real messages were sent.

References: [Microsoft SMTP/IMAP OAuth](https://learn.microsoft.com/en-us/exchange/client-developer/legacy-protocols/how-to-authenticate-an-imap-pop-smtp-application-by-using-oauth), [authorization code and PKCE flow](https://learn.microsoft.com/en-us/entra/identity-platform/v2-oauth2-auth-code-flow).

Microsoft OAuth verification on 2026-12-16: 31 focused tests passed with 224 assertions; TypeScript and PHP syntax checks passed. Tests cover PKCE/state, actor/setting/config binding, expiry/replay refusal, token encryption and refresh, non-Microsoft host denial, OAuth command framing/cancellation, safe validation sessions, and existing configuration/communications regressions. Provider token responses and protocol servers are synthetic fixtures. A live unauthenticated SMTP connection passed verified TLS in under one second. Actual Microsoft account consent and authenticated mailbox checks await owner-entered app registration details.
