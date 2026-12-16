# Document Collection Progress Rules

- **Status Mapping:**
  - `pending` → **Empty (Pending)**
  - `received` → **Not Verified (Collected)**
  - `verified` → **Verified** (CAD / CI only)
  - `not_applicable` → **Not Applicable** (CAD / CI only, justification remarks required)
  - `rejected` / `resubmission_required` → **Rejected / Resubmission Required** (CAD / CI only)
- **Progress Separation:** Collection progress (`received`, `verified`, `not_applicable`) is tracked independently from verification progress (`verified`, `not_applicable`) across Endorsement Pack, Completion Pack, Industry-Specific Draft items, and Overall.
- **Draft Protection:** Provisional industry-specific items (`is_provisional = true`) never block Lead conversion or Opportunity advancement until formally approved.
