# Controlled Integration Change Register

| Item | Candidate action | Status |
| --- | --- | --- |
| Candidate worktree | Created from `162adc30bacb94728660fe485ccf1bc52ef00da2` at `C:\Users\it\.codex\worktrees\mobile-gateway-controlled-integration` | Complete |
| Shared checkout | Read-only inspection; branch `feature/accounting-financial-management-executive-intelligence`, dirty at `9e76e20` | Preserved |
| Mobile compatibility source | Reused commits `dee02a4`, `18f9c49`, and existing controller/tests | Verified |
| Security notifications | Reused `550e6dc` and `450959d`; no broadening of recipients | Verified |
| Dependency lock | Forward-updated Guzzle/Symfony to protected versions | Verified |
| Frontend assets | Built only in candidate; no shared assets changed | Verified |
| Cloudflare tunnel | Read-only hostname/origin/readiness inspection | Not redirected |
| Shared database | No writes, migrations, seeds, or resets | Preserved |
| Physical Android | Checklist prepared; no device/operator evidence available | Pending |
| Live SMS/call | Not attempted | Pending |
| CRM/lending/accounting | Not modified in this integration candidate | Preserved |

No merge, push, deployment, tunnel restart, or shared application restart was performed.
