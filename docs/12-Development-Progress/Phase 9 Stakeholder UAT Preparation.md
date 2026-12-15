# Phase 9 Stakeholder UAT Preparation

## UAT Readiness Assessment
The FINEX.PH Integrated Lending Management System is **ready for controlled stakeholder UAT** on `feature/phase-8.1-functional-verification`, subject to the open policy items in [[Master Open Questions Register]].

## Pre-UAT Checklist
1. **Stakeholder Policy Decisions Required:**
   - Confirm final Leads pipeline stages (currently provisional 7 stages).
   - Review and approve the 375 industry-specific proposed Completion Pack items (`OQ-066`) via `/settings/lending/industries`.
   - Confirm credit approval authority thresholds, interest/penalty formulas, and Chart of Accounts mappings.
2. **Technical UAT Actions:**
   - Verify Dark Mode visual surface contrast on `/crm/leads` in browser.
   - Run live 2-browser WebSocket Kanban sync walkthrough with Sales CRO + CAD Officer accounts.
   - Ensure `APP_ENV=production` / `APP_DEBUG=false` and Quick Login disabled before any staging/production deployment.


## Phase 8.2 Official Leads Pipeline UAT Scope
- Confirm the 6 official Leads stages (`New`, `Contacted`, `Qualified`, `Requirements Collected`, `Complete`, `Converted / Won`) and `Active`/`Converted / Won`/`Lost`/`All` outcome filters.
- Validate the `Complete` conversion gate and core Endorsement Pack requirements (`E01`, `E02`, `E03`, `E26`) during CRO-to-CAD handoff.
