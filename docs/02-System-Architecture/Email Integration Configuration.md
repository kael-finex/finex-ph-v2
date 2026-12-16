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

`EmailConnectionTester` tests the saved configuration. SMTP performs an encrypted connection and authentication without issuing a mail delivery transaction. IMAP validates the server greeting, establishes verified implicit TLS or STARTTLS, logs in, and uses read-only `EXAMINE` to validate the configured folder. It does not fetch messages, set flags, append, delete or expunge. Socket operations have timeouts and bounded response reads. Unencrypted credential tests are refused.

Results omit credentials and server authentication transcripts. Tests do not mark an integration globally healthy or update `last_synced_at`, because authentication is not synchronization. The outgoing conversation path respects implicit SSL/TLS vs STARTTLS and records failure rather than a false `sent` status when email is disabled or the recipient address is missing.

## Provider and synchronization limitations

Outlook.com requires OAuth2/Modern Authentication. This configuration supports password-based server login checks; Microsoft app registration, authorization consent, token refresh and OAuth mailbox connection are not implemented by these fields. A saved Microsoft password alone does not establish a working connection. See [Microsoft's official settings](https://support.microsoft.com/en-us/outlook/pop-imap-and-smtp-settings-for-outlook-com).

Automatic incoming-mail synchronization and conversation ingestion are not implemented. The UI explicitly distinguishes the read-only login/folder test from synchronization. No messages are sent by configuration tests. Live credentials and enable state are not changed during development verification.

## Verification

`EmailIntegrationSettingsTest` covers persisted SMTP/IMAP fields, encrypted storage, safe frontend projection, blank-credential retention, password-space preservation, server-change password confirmation, validation, administrative authorization, visible test results and disabled-send failure status. `EmailConnectionTesterTest` uses synthetic socket pairs to verify IMAP command escaping, read-only folder checks, authentication refusal/redaction, cleartext refusal and command-injection rejection. These protocol fixtures are not claims of live authenticated provider access.

Related: [[Integration Requirements]], [[Document Storage Architecture]], [[Multi-Layer Security Architecture]].

Verification on 2026-12-16: 16 focused tests passed with 132 assertions (isolated SQLite and synthetic protocol fixtures); TypeScript, PHP syntax and production Vite build passed. The browser visual check was blocked by a Windows Firewall dialog. Existing account credentials and enable state were not changed.
