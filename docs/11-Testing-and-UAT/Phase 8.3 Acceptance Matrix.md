# Phase 8.3 Acceptance Matrix

| Feature | Status | Evidence |
|---|---|---|
| EnvKit MinIO S3 (`finex-documents`, Versioning, Health Check) | **PASS** | `PrivateDocumentService::storageHealth()` (`healthy: true`), `Phase83MinioAndCalendarTest` |
| Immutable S3 Object Keys, SHA-256, Preview & Download, IDOR Rejection | **PASS** | `Phase83MinioAndCalendarTest`, `PrivateDocumentService` |
| Safe `documents:migrate-s3` (`--dry-run` + Live Checksum Verification) | **PASS** | `MigrateDocumentsToS3Command`, `Phase83MinioAndCalendarTest` |
| `TARGET.docx` Lead & Opportunity Stage Labels | **PASS** | `PipelineStageSeeder`, Browser verified |
| Investigation Scheduling (`CAD`/`CI`, Overlap/Duplicate Guard, `Asia/Manila` Calendar) | **PASS** | `InvestigationSchedulingService`, `Phase83MinioAndCalendarTest`, Browser verified |
| Stage-Aware Kanban Cards & Opportunity Priority Guidance | **PASS** | `OpportunityController`, `opportunities/index.tsx`, `opportunities/show.tsx` |
| Malware Scanning Integration | **ENVIRONMENT BLOCKED** | Marked `scanner_unavailable` in `DocumentVersion` (ClamAV not installed on Windows) |
| Official LTR / Credit Memo / Contract Templates | **POLICY BLOCKED** | Pending stakeholder template sign-off |
