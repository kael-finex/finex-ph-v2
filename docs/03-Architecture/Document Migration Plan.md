# Document Migration Plan (`documents:migrate-s3`)

- **Command:** `php artisan documents:migrate-s3 {--dry-run} {--limit=0}` (`MigrateDocumentsToS3Command`)
- **Procedure:**
  1. Run `--dry-run` to inventory local `DocumentVersion` records (`storage_disk != 's3'`) and preview target immutable S3 keys.
  2. Execute live migration: uploads each file to `finex-documents` (`visibility => private`), computes & compares SHA-256 checksums, updates `storage_disk = 's3'`, `bucket`, and `storage_path` **only after** checksum verification, and logs `document_version.migrated_to_s3` in `audit_logs`.
  3. Original local files are retained until recovery verification is signed off.
