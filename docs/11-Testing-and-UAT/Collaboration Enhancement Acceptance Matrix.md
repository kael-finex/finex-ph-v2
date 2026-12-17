# Collaboration Enhancement Acceptance Matrix

Date: 2026-12-17 (Asia/Manila)

Baseline commit: `1db59b2f733a039723443f436391088ad9725001`

## Matrix

| Requirement | Status | UI location / evidence | Security and remaining blocker |
|---|---|---|---|
| Employee identity, title, role and private avatar | Implemented and verified | Settings → Profile; live `https://finex.test/settings/profile` displayed the title, role and Choose photo control. | Avatar endpoint is authorization-checked and private. Upload mutation was covered with fake storage tests; no live photo was uploaded. |
| Lead Kanban collaboration entry | Implemented and browser-verified | Live `https://finex.test/crm/leads` Lead card `LD-SENI1YS` opened the modal. The modal loaded the real title, reference, status, stage, department and responsible employee, and the Updates tab showed the persisted zero-update state. | No mutation was performed against the shared record. Isolated QA data is still required for posting/comment lifecycle verification. |
| Opportunity Kanban collaboration entry | Implemented; live card verification blocked | Live `https://finex.test/opportunities` rendered all 13 canonical FLSC columns, but every column contained zero records, so no safe Opportunity card was available to open. | Requires an isolated QA Opportunity record and authenticated Playwright state; no shared record was created. |
| Record modal tabs and full-record link | Partially implemented; Lead modal browser-verified | Lead modal visibly exposed Overview, Updates, Tasks (0), Documents (0), Activity and Open Full Record. | Attachments/reactions/pinning/edit history are not implemented. Opportunity modal remains browser-unverified because the live board is empty. |
| Employee identity on task cards and delegation | Implemented and verified in feature tests | My Tasks and modal task lists show assignee popovers, required role and delegation indicator. | Role mismatch, operational status, audit logging and notification are enforced. Revocation/subtasks/task verification remain incomplete. |
| Threaded internal updates | Implemented and verified in feature tests; Lead Updates UI verified | Updates tab and workflow support replies with `parent_comment_id`; same-record validation is enforced. The live Lead modal rendered the composer and persisted update count. | No shared-record mutation was performed. Rich text, attachments, reactions, pinned updates and edit/delete lifecycle remain incomplete. |
| Employee mentions | Partially implemented | Updates composer offers authorized employee suggestions after `@` and submits validated IDs. | Role/department aliases are not implemented. Notifications are restricted to assigned employees/departments and do not grant access. |
| Stage-specific task automation | Implemented; feature-tested | Existing workflow automation creates required-role tasks and leaves role-mismatched assignments pending. | Duplicate/concurrent transition evidence and the complete Lead/Opportunity stage matrix require isolated QA execution. |
| Real-time collaboration | Implemented; infrastructure verification blocked | Existing `WorkflowSynchronized` user/department channels are reused for comments and delegation. | Two authenticated browser Reverb verification is blocked by missing isolated QA auth state and records. |
| Collections preservation | Intentionally deferred | No Collections code or routes were changed. | Must remain unchanged. |

## Monday-style record workspace correction

| Requirement | Status | Evidence / limitation |
|---|---|---|
| Large split-panel record workspace | Implemented and live-verified for Lead | The authenticated Lead card opened a 96%-width workspace with a fixed header, independently scrollable record and collaboration panels, section navigation and responsive mobile side switching. |
| Open Full Record removal | Implemented and live-verified | The modal no longer renders an Open Full Record or equivalent navigation button. Existing direct record routes remain available for bookmarks and notifications. |
| Lead record operations inside workspace | Partially implemented | Lead field editing, save feedback, requirement upload, requirement progress, lifecycle actions, notes, updates, tasks and audit history are available in-panel. Full parity with every legacy detail-page form still requires isolated QA verification. |
| Opportunity record workspace | Implemented in code; browser card verification blocked | The same workspace is wired to the Opportunity endpoint and exposes application details, requirements, workflow actions and collaboration. The live Opportunity board currently has no cards. |
| Collaboration tabs | Implemented and live-verified for Lead | Updates, Tasks, Notes, Attachments and Activity are visible in the right panel with persisted backend data and meaningful empty states. Rich-text editing, reactions, pinning and advanced note lifecycle remain incomplete. |
| Employee popover clipping and initials | Implemented; browser visual spot-check passed | Popovers now render through a fixed-position body portal with viewport collision handling. Parenthetical role suffixes no longer produce broken initials such as `D(`. |
| Role-label duplication | Implemented | Kanban cards suppress a duplicated role label when the display name already contains the same parenthetical role. |

## Automated evidence

- Collaboration feature suite: **7 passed, 32 assertions**.
- Full PHPUnit suite: **178 tests, 167 passed, 11 skipped, 1,293 assertions**.
- TypeScript compilation: passed (`npm run types:check`).
- Production Vite build: passed (`npm run build`; only the existing optional Fontaine and chunk-size advisories were emitted).
- Playwright smoke suite: **1 passed** (`tests/Browser/login-shell.spec.ts`).
- Composer audit: no security vulnerability advisories found.
- npm audit: 0 vulnerabilities.
- Scoped Laravel Pint check: passed.
- `npm run check`: not clean because the repository has a pre-existing 357-file formatting backlog; no `npm run lint` script exists in `package.json`.

## Isolated browser blocker

The live authenticated account at `https://finex.test` has visible Lead cards but no safe disposable record for mutation testing, and the Opportunity board currently has no cards. Mutation testing therefore must use a dedicated QA database and an approved Playwright authentication state. Credentials and auth state must not be committed.
