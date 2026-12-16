<?php

namespace App\Domain\Documents;

use App\Domain\Audit\AuditLogger;
use App\Domain\Workflow\SubjectRegistry;
use App\Models\Document;
use App\Models\DocumentAccessLog;
use App\Models\DocumentReview;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Models\WorkflowInstance;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateDocumentService
{
    private const FORBIDDEN_EXTENSIONS = ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'ps1', 'sh', 'js', 'html', 'htm', 'svg'];

    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function upload(
        UploadedFile $file,
        DocumentType $docType,
        string $subjectType,
        int $subjectId,
        ?WorkflowInstance $instance,
        string $title,
        User $actor,
        ?Document $existingDocument = null,
        ?string $recordUuid = null,
        ?string $requirementUuid = null,
        ?int $checklistItemId = null,
    ): Document {
        SubjectRegistry::resolve($subjectType);

        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === '' || in_array($ext, self::FORBIDDEN_EXTENSIONS, true)) {
            throw new InvalidArgumentException("File extension [.{$ext}] is prohibited.");
        }

        $allowedMimes = array_map('trim', explode(',', $docType->allowed_mimes));
        $actualMime = (string) $file->getMimeType();
        if (! in_array($actualMime, $allowedMimes, true)) {
            throw new InvalidArgumentException("MIME type [{$actualMime}] is not permitted for [{$docType->name}].");
        }

        $sizeBytes = (int) $file->getSize();
        if ($sizeBytes <= 0 || $sizeBytes > ($docType->max_size_kb * 1024)) {
            throw new InvalidArgumentException("File size exceeds maximum limit of {$docType->max_size_kb} KB.");
        }

        if ($existingDocument && $existingDocument->status === 'verified') {
            throw new LogicException('Verified historical documents cannot be overwritten directly; create a superseding document.');
        }

        $disk = (string) config('filesystems.default', 'local');
        $bucket = $disk === 's3' ? (string) config('filesystems.disks.s3.bucket', 'finex-documents') : null;
        $recordSegment = $recordUuid ?: "{$subjectType}-{$subjectId}";
        $reqSegment = $requirementUuid ?: 'general';
        $docUuid = $existingDocument?->uuid ?: Str::uuid()->toString();
        $versionUuid = Str::uuid()->toString();
        $safeName = "{$versionUuid}.{$ext}";
        $objectKey = "documents/{$recordSegment}/{$reqSegment}/{$docUuid}/{$safeName}";

        $realPath = $file->getRealPath();
        $sha256 = $realPath ? hash_file('sha256', $realPath) : hash('sha256', (string) $file->get());

        $storedPath = Storage::disk($disk)->putFileAs(
            "documents/{$recordSegment}/{$reqSegment}/{$docUuid}",
            $file,
            $safeName,
            ['visibility' => 'private'],
        );

        if (! $storedPath) {
            throw new LogicException('Failed to store document in private object storage.');
        }

        try {
            return DB::transaction(function () use (
                $docType, $subjectType, $subjectId, $instance, $title, $actor, $existingDocument,
                $file, $safeName, $storedPath, $actualMime, $sizeBytes, $sha256, $disk, $bucket,
                $docUuid, $requirementUuid, $checklistItemId
            ): Document {
                if ($existingDocument) {
                    $doc = $existingDocument;
                    $versionNo = $doc->current_version_no + 1;
                    $doc->forceFill(['current_version_no' => $versionNo, 'status' => 'submitted'])->save();
                } else {
                    $doc = Document::query()->create([
                        'uuid' => $docUuid,
                        'document_type_id' => $docType->id,
                        'subject_type' => $subjectType,
                        'subject_id' => $subjectId,
                        'workflow_instance_id' => $instance?->id,
                        'requirement_uuid' => $requirementUuid,
                        'checklist_item_id' => $checklistItemId,
                        'title' => $title,
                        'status' => 'submitted',
                        'current_version_no' => 1,
                        'uploaded_by' => $actor->id,
                    ]);
                    $versionNo = 1;
                }

                // Malware scanner integration boundary: never mark unscanned files as clean.
                DocumentVersion::query()->create([
                    'document_id' => $doc->id,
                    'version_no' => $versionNo,
                    'original_filename' => basename($file->getClientOriginalName()),
                    'safe_filename' => $safeName,
                    'storage_disk' => $disk,
                    'bucket' => $bucket,
                    'storage_path' => $storedPath,
                    'mime_type' => $actualMime,
                    'size_bytes' => $sizeBytes,
                    'sha256_hash' => $sha256,
                    'scan_status' => 'scanner_unavailable',
                    'uploaded_by' => $actor->id,
                ]);

                $this->auditLogger->log(
                    action: 'document.uploaded',
                    resourceType: Document::class,
                    resourceId: $doc->id,
                    previousValues: null,
                    newValues: [
                        'version_no' => $versionNo,
                        'disk' => $disk,
                        'bucket' => $bucket,
                        'object_key' => $storedPath,
                        'sha256' => $sha256,
                        'scan_status' => 'scanner_unavailable',
                    ],
                    actor: $actor,
                );

                return $doc->fresh(['versions', 'documentType']);
            });
        } catch (\Throwable $e) {
            // Cleanup orphaned object if database transaction fails
            try {
                Storage::disk($disk)->delete($storedPath);
            } catch (\Throwable) {
                // Ignore secondary cleanup error
            }
            throw $e;
        }
    }

    public const SCAN_CLEAN = 'clean';

    public const SCAN_PENDING = 'pending';

    public const SCAN_QUARANTINED = 'quarantined';

    public const SCAN_FAILED = 'scan_failed';

    public const SCAN_UNAVAILABLE = 'scanner_unavailable';

    public function assertScanAllowsOperation(DocumentVersion $version, string $operation): void
    {
        $status = (string) ($version->scan_status ?? self::SCAN_UNAVAILABLE);

        if (in_array($status, [self::SCAN_QUARANTINED, self::SCAN_FAILED, self::SCAN_PENDING], true)) {
            abort(403, "Document access blocked: scan status is [{$status}].");
        }

        if ($status === self::SCAN_UNAVAILABLE) {
            $allowDevUnscanned = config('app.env') !== 'production'
                && (bool) config('filesystems.allow_unscanned_in_dev', true);

            if (! $allowDevUnscanned) {
                abort(403, "Document {$operation} blocked: malware scanner is unavailable and unscanned access is disabled.");
            }
        }
    }

    public function review(Document $document, User $reviewer, string $decision, ?string $remarks = null): Document
    {
        if (! in_array($decision, ['verified', 'rejected', 'correction_requested'], true)) {
            throw new InvalidArgumentException("Invalid document review decision [{$decision}].");
        }

        $latestVersion = $document->versions()->firstOrFail();
        if ($decision === 'verified') {
            $this->assertScanAllowsOperation($latestVersion, 'verification');
        }

        return DB::transaction(function () use ($document, $latestVersion, $reviewer, $decision, $remarks): Document {
            DocumentReview::query()->create([
                'document_id' => $document->id,
                'document_version_id' => $latestVersion->id,
                'reviewer_id' => $reviewer->id,
                'decision' => $decision,
                'remarks' => $remarks,
                'reviewed_at' => now(),
            ]);

            $newStatus = $decision === 'verified' ? 'verified' : 'rejected';
            $document->forceFill(['status' => $newStatus])->save();

            $this->auditLogger->log(
                action: "document.{$decision}",
                resourceType: Document::class,
                resourceId: $document->id,
                previousValues: null,
                newValues: ['status' => $newStatus, 'remarks' => $remarks],
                actor: $reviewer,
            );

            return $document->fresh(['reviews', 'versions']);
        });
    }

    public function resolveAuthorizedVersion(Document $document, ?int $versionId = null): DocumentVersion
    {
        if ($versionId !== null) {
            return $document->versions()->whereKey($versionId)->firstOrFail();
        }

        return $document->versions()->firstOrFail();
    }

    public function download(Document $document, User $actor, string $ipAddress, ?int $versionId = null): StreamedResponse
    {
        $latest = $this->resolveAuthorizedVersion($document, $versionId);
        $this->assertScanAllowsOperation($latest, 'download');

        if (! Storage::disk($latest->storage_disk)->exists($latest->storage_path)) {
            abort(404, 'Document file not found.');
        }

        DocumentAccessLog::query()->create([
            'document_id' => $document->id,
            'user_id' => $actor->id,
            'action' => 'download',
            'ip_address' => $ipAddress,
            'accessed_at' => now(),
        ]);

        $this->auditLogger->log('document.downloaded', Document::class, $document->id, null, ['version_no' => $latest->version_no], $actor);

        return Storage::disk($latest->storage_disk)->download($latest->storage_path, $latest->original_filename, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function preview(Document $document, User $actor, string $ipAddress, ?int $versionId = null): StreamedResponse
    {
        $latest = $this->resolveAuthorizedVersion($document, $versionId);
        $this->assertScanAllowsOperation($latest, 'preview');

        if (! Storage::disk($latest->storage_disk)->exists($latest->storage_path)) {
            abort(404, 'Document file not found.');
        }

        $safePreviewMimes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/bmp',
            'image/x-ms-bmp',
            'text/plain',
            'text/csv',
            'application/csv',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
        if (! in_array($latest->mime_type, $safePreviewMimes, true)) {
            return $this->download($document, $actor, $ipAddress, $versionId);
        }

        DocumentAccessLog::query()->create([
            'document_id' => $document->id,
            'user_id' => $actor->id,
            'action' => 'preview',
            'ip_address' => $ipAddress,
            'accessed_at' => now(),
        ]);

        $this->auditLogger->log('document.previewed', Document::class, $document->id, null, ['version_no' => $latest->version_no], $actor);

        return Storage::disk($latest->storage_disk)->response($latest->storage_path, $latest->original_filename, [
            'Content-Type' => $latest->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array{disk: string, bucket: ?string, healthy: bool, error: ?string}
     */
    public function storageHealth(): array
    {
        $disk = (string) config('filesystems.default', 'local');
        $bucket = $disk === 's3' ? (string) config('filesystems.disks.s3.bucket', '') : null;

        try {
            $probeKey = 'healthchecks/probe-'.Str::uuid()->toString().'.txt';
            Storage::disk($disk)->put($probeKey, 'ok');
            $exists = Storage::disk($disk)->exists($probeKey);
            Storage::disk($disk)->delete($probeKey);

            return ['disk' => $disk, 'bucket' => $bucket, 'healthy' => $exists, 'error' => null];
        } catch (\Throwable $e) {
            return ['disk' => $disk, 'bucket' => $bucket, 'healthy' => false, 'error' => $e->getMessage()];
        }
    }
}
