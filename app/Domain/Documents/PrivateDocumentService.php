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

        $safeName = Str::uuid()->toString().'.'.$ext;
        $relativeDir = 'finex-docs/quarantine/'.date('Y/m');
        $storedPath = $file->storeAs($relativeDir, $safeName, 'local');
        $sha256 = hash_file('sha256', Storage::disk('local')->path($storedPath));

        return DB::transaction(function () use (
            $docType, $subjectType, $subjectId, $instance, $title, $actor, $existingDocument,
            $file, $safeName, $storedPath, $actualMime, $sizeBytes, $sha256
        ): Document {
            if ($existingDocument) {
                $doc = $existingDocument;
                $versionNo = $doc->current_version_no + 1;
                $doc->forceFill(['current_version_no' => $versionNo, 'status' => 'submitted'])->save();
            } else {
                $doc = Document::query()->create([
                    'document_type_id' => $docType->id,
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'workflow_instance_id' => $instance?->id,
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
                'storage_disk' => 'local',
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
                newValues: ['version_no' => $versionNo, 'sha256' => $sha256, 'scan_status' => 'scanner_unavailable'],
                actor: $actor,
            );

            return $doc->fresh(['versions', 'documentType']);
        });
    }

    public function review(Document $document, User $reviewer, string $decision, ?string $remarks = null): Document
    {
        if (! in_array($decision, ['verified', 'rejected', 'correction_requested'], true)) {
            throw new InvalidArgumentException("Invalid document review decision [{$decision}].");
        }

        $latestVersion = $document->versions()->firstOrFail();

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

    public function download(Document $document, User $actor, string $ipAddress): StreamedResponse
    {
        $latest = $document->versions()->firstOrFail();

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

        return Storage::disk($latest->storage_disk)->download($latest->storage_path, $latest->original_filename);
    }
}
