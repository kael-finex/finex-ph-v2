---
doc_id: DOC-P3-REC-001
title: Record Detail Architecture
tags: [finex, ui-ux, record-detail]
status: proposed
version: 1.0
---

# Record Detail Architecture

Consistent Odoo/LoanDisk-inspired record detail layout for Applications, Loans, Collection Cases, and Extension Requests:
- **Header:** Record title, reference number, primary/contextual action buttons, and **Smart Buttons** (showing authorized counts for related Loans, Documents, Payments, Cheques, Collection Cases, Extensions, Tasks).
- **Workflow Status Bar:** Interactive phase/stage chevron bar showing current step and mandatory gates.
- **Main Pane (Tabbed):** Summary fields (with field-level masking), Assigned Users & Department, Document Attachments, Activity History, Approval History, and Audit Timeline.
- **Side Pane:** [[Chatter and Collaboration Architecture|Chatter Panel]] (comments, mentions, followers, system transition summaries).

## Related
- [[Chatter and Collaboration Architecture]]
- [[Universal View Architecture]]
