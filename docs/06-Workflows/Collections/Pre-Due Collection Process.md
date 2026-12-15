---
doc_id: DOC-WF-COL-PRE
title: Pre-Due Collection Process
tags: [finex, phase-1, workflow, collections, bp-002]
status: active
version: 1.0
---

# BP-002 — Collection Process: Pre-Due (Steps 01–09)

**Workflow ID:** `WF-002` | **Steps:** `9` (`STEP-0035` to `STEP-0043`) | **Verification:** `SOURCE-EXTRACTED`

## Pre-Due Timeline & Dual-Signature Gate (Mermaid)

```mermaid
flowchart TD
    S01[Step 01: AR Projection Report - Fixed Date] --> S02[Step 02: Draft & Schedule -12d]
    S02 --> S03[Step 03: Email Reminder -11d]
    S03 --> S04[Step 04: Messaging Reminder -9d]
    S04 --> S05[Step 05: Call Reminder -8d]
    S05 --> S06{Step 06: Extension Deadline -7d}
    S06 -->|Written Request <= -7d| EXT[Branch to BP-003 Extension]
    S06 -->|No Request / Late| S07[Step 07: AR Projection Meeting -5d]
    EXT --> S07
    S07 --> S08{Step 08: Dual-Signature Deposit Request -2d}
    S08 -->|2 Distinct Signatures| S09[Step 09: Finance Deposits Cheques - Due Date]
    S09 -->|Cleared| NORM[Normal Cycle]
    S09 -->|Returned| POST[Enter BP-004 Post-Due]
```

## Step Specifications

| Step ID | Orig # | Step Name | Timing | Responsible Role (Dept) | Mandatory Controls & Outputs | Verification |
|---|---|---|---|---|---|---|
| `STEP-0035` | 01 | AR Projection Report | Fixed calendar date | Finance Admin & Client Services (`DEPT-007`) | Authoritative cycle list (`20th`, `28th`, `5th`, `12th`) | SOURCE-EXTRACTED |
| `STEP-0036` | 02 | Drafting and Scheduling | -12 days | Collection Officer (`DEPT-010`) | Prepare & schedule obligation-specific reminders | SOURCE-EXTRACTED |
| `STEP-0037` | 03 | Repayment Reminder: Email | -11 days | Collection Officer (`DEPT-010`) | Send email reminder (explicit LMS automation target) | SOURCE-EXTRACTED |
| `STEP-0038` | 04 | Repayment Reminder: Messaging | -9 days | Collection Officer (`DEPT-010`) | Send via approved Viber/WhatsApp group only | SOURCE-EXTRACTED |
| `STEP-0039` | 05 | Repayment Reminder: Call | -8 days | Collection Officer & Collections Accounting Officer (`DEPT-010`) | Call borrower & log reminder activity | SOURCE-EXTRACTED |
| `STEP-0040` | 06 | Extension Deadline | -7 days | Collections (`DEPT-010`) | **Gate (`RULE-0011`):** No extension considered after -7d; written requests enter BP-003 | SOURCE-EXTRACTED |
| `STEP-0041` | 07 | AR Projection Meeting | -5 days | Finance Admin, Collection Officer, Collections Accounting Officer | **Gate (`RULE-0012`):** Explicit disposition (deposit/hold/extension) for every cheque; falls on fee cutoff | SOURCE-EXTRACTED |
| `STEP-0042` | 08 | Check Deposit Request | -2 days | Finance Admin (prepares) + Collections Accounting Officer (countersigns) | **Gate (`RULE-0013`):** Two signatures required; submit to Finance | SOURCE-EXTRACTED |
| `STEP-0043` | 09 | Finance Deposits Cheques for Clearing | Due date | Finance (`DEPT-007`) | Deposit per approved projection; cleared -> normal cycle; returned -> BP-004 | SOURCE-EXTRACTED |

## Related
- [[Home]]
- [[Collection Cycle Calendar]]
- [[Extension Request Process]]
- [[Post-Due Collection Process]]
