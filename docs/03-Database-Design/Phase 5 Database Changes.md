# Phase 5 Database Changes

Related: [[Phase 5 Completion Report]], [[Database Schema Specification]], [[Home]]

## Additive Phase 5 Migrations
1. `2026_12_15_150000_create_clients_and_borrowers_tables.php`
   - `clients`, `individual_borrowers`, `corporate_clients`, `corporate_representatives`
   - Stores masked IDs/registration numbers (`*_masked`) and SHA-256 hashes (`*_hash`) for duplicate detection without exposing raw identifiers.
2. `2026_12_15_150100_create_loan_applications_and_checklists_tables.php`
   - `industries`, `industry_document_requirements`, `loan_applications`, `loan_application_borrowers`
   - Uses `decimal(15,2)` for `requested_amount` (`currency = 'PHP'`).
3. `2026_12_15_150200_create_credit_assessment_domain_tables.php`
   - `credit_verifications`, `credit_investigations`, `financial_assessments`, `compliance_screenings`, `credit_committee_reviews`, `insurance_records`, `loan_documentations`, `department_handoffs`
   - Uses `decimal(15,2)` for monetary fields and `calculation_config_status = 'pending_configuration'` when approved formulas are not yet configured.
