# Isolated QA Environment Report

The browser smoke test used a temporary SQLite database outside the repository, local session/cache drivers, synchronous queueing and synthetic accounts seeded by `finex:seed-isolated-lending-qa --force`.

The command refuses execution unless `FINEX_QA_ISOLATED=true`, a local/testing environment, a database name ending `_qa`, `--force` and a supplied synthetic seed password are present. No Quick Login route was added. The shared checkout and database were not modified.
