---
doc_id: DOC-P3-KCARD-001
title: Kanban Card Specification
tags: [finex, kanban, ui-ux]
status: proposed
version: 1.0
---

# Kanban Card Specification

## Configurable Card Elements
- **Header (`KanbanCardHeader`):** Reference number (`APP-XXXX` / `LN-XXXX`), record title (authorized/masked), priority indicator, tags.
- **Metadata (`KanbanCardMetadata`):** Assigned user avatar/name, department badge, due date, `KanbanSlaIndicator` (TAT countdown/breach), document completeness ratio, approval gate badge, `KanbanActivityIndicator`.
- **Actions (`KanbanCardActions`):** Quick view, keyboard move (`Move to...`), schedule activity, and contextual approval trigger (`KanbanApprovalDialog` for sensitive financial/compliance gates).

## Related
- [[Universal Kanban Architecture]]
- [[Frontend Component Register]]
