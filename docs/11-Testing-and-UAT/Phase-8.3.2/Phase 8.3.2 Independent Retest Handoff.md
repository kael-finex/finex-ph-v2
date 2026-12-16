# Phase 8.3.2 Independent Retest Handoff

Implementation verification, 16 December 2026. Code revision `d79d61dd78fe219fc7be39f925ea9563b739a663`. This is not independent acceptance. Original independent QA records are preserved.

Use the isolated branch/worktree, not Antigravity's active checkout. Starting revision: 0d3dcc44c8c6b9af0f283f6cbd791ff2c66d28f4. Application implementation revision: d79d61dd78fe219fc7be39f925ea9563b739a663. The final documentation/runtime commit is identified by the delivered Git HEAD; a commit cannot embed its own hash. Original baseline and a6dce56 retest reports remain unchanged outside this checkout.

Review Finding-Closure-Matrix.csv row by row, diff from both the original audit and confirmed starting baseline, and preserve the 49 original acceptance criteria plus all new criteria. Do not accept a closure based solely on this report or passing HTTP. Inspect persisted state, complete payloads, actual object/version identities, WebSocket frames and actual pointer behavior. implementation-revision.txt scopes evidence to application code; evidence hashes identify the delivered artifacts.

PHPUnit: use php 8.5.13 with PHPRC pointing at the isolated-compatible PHP configuration, APP_ENV=testing, a generated QA APP_KEY, sqlite :memory:, array cache/session, sync queues, null broadcasts, local storage and inaccessible Redis/S3 endpoints. Run vendor/phpunit/phpunit/phpunit --log-junit <outside-repo-evidence.xml>. Keep Vite assets stable throughout this run. Do not use the shared .env or shared DB. Final suite has 136 tests / 125 passed / 11 feature-guard skips / 874 assertions.

Live scripts in scripts/qa require dedicated schema finex_qa_832_runtime / MariaDB 13362 or QA bucket endpoint 19632; fixture/password paths are arguments and generated secrets stay outside Git. Runtime data/credentials/config are outside the worktree in Finex-QA/Phase-8.3.2/runtime. Never print or commit them. Provision equivalent private services if restarting independently; use new test namespace/data directories and restricted bucket identity. Application HTTP 18362, Reverb 18363, Redis 16362, MinIO 19632/19633. Shared services are not used.

Reproduce scripts: seed-runtime.php only in fresh dedicated schema; prepare-board.php before browser.mjs; storage-probe.php; concurrency.php for overlap, adjacent, nonoverlap, reschedule, reassignment, cancel-reschedule and rollback. calendar-browser.mjs uses explicit December 2026 fixture dates and three browser zones; fresh QA data/times are required on repetition to avoid deliberate duplicate/overlap protection. read-calendar.php asserts actual database values. calendar-overlap.mjs depends on latest calendar-runtime.json. lifecycle.php stops at the real scanner-unavailable gate. Tests use synthetic records exclusively.

Priority independent tests: Developer direct/role permission escalation and business persisted denial; CRO/outsider/category/history/carryover access; full HR/CI Inertia payloads; unknown scan states; every readiness entry path and missing prerequisite; conditional denominator/conversion flags; parent-before-assignment authorization; simultaneous MariaDB workers; actual pointer/keyboard/touch/navigation at six sizes; timezone create/select/drop/resize and overlap restoration; all event types in two browser sessions; complete official-role lifecycle after approved policies and actual scanner.

Do not manually mark live files clean or invent templates/approval authority to complete the lifecycle. Distinguish environment, policy, partial and not-tested outcomes. Stakeholder UAT and production remain NO-GO until the stated conditions are met and separately accepted.


## Concurrent development boundary

Final read-only check found the shared workspace at `f7233f0e6075f7de9fb6a89487762ed1c9fd6f2f` with uncommitted File Explorer work (including role/document/route changes). Those later changes are excluded from this branch and all reported tests. Do not treat these results as acceptance of the newer shared checkout or integrate without a fresh diff and regression review. No shared files were changed by this task.

Local implementation commit: `d79d61dd78fe219fc7be39f925ea9563b739a663`. Runtime verification harness commit: `f96a03fe1b9d1d2be22fa58a85bc144ebd970cab`. Documentation/evidence commit: delivered Git HEAD.

Graphify was updated locally without external AI; explicit Obsidian link edges were added and clustered without labels. See evidence/graphify-summary.json. Generated graph remains ignored in the isolated worktree. QA services were left on their dedicated loopback ports for review; generated credentials and process inventories remain outside Git in the runtime directory. Do not stop or reuse shared service instances.
