# MinIO Storage Architecture (EnvKit S3)

- **Service:** EnvKit MinIO (`http://127.0.0.1:9500` S3 API, `http://127.0.0.1:9501` Console)
- **Adapter:** `league/flysystem-aws-s3-v3` (`v3.35.3`) + `aws/aws-sdk-php` (`v3.415.0`)
- **Bucket:** `finex-documents` (private, bucket versioning enabled)
- **Immutable Object Key Pattern:** `documents/{record-uuid}/{requirement-uuid}/{document-uuid}/{version-uuid}.{ext}`
- **Security Controls:** Server-side MIME/extension/size validation, SHA-256 checksums (`sha256_hash`), orphan S3 cleanup on DB rollback, `X-Content-Type-Options: nosniff`, authorized `download` & `preview` routes only.
- **Security Gap Recorded:** Automated malware scanning (`clamav` / scanner daemon) is not installed in Windows EnvKit; `scan_status` remains explicitly marked `scanner_unavailable`.
