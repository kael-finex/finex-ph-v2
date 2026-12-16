<?php

namespace App\Console\Commands;

use App\Domain\Audit\AuditLogger;
use App\Models\DocumentVersion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MigrateDocumentsToS3Command extends Command
{
    protected $signature = 'documents:migrate-s3
        {--dry-run : Inventory source and destination without uploading or mutating database}
        {--limit=0 : Maximum number of versions to process (0 = all)}';

    protected $description = 'Safely migrate existing local document versions to private MinIO S3 storage with SHA-256 verification.';

    public function handle(AuditLogger $auditLogger): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $limit = (int) $this->option('limit');
        $bucket = (string) config('filesystems.disks.s3.bucket', 'finex-documents');

        $query = DocumentVersion::query()
            ->with('document')
            ->where('storage_disk', '!=', 's3')
            ->orderBy('id');

        if ($limit > 0) {
            $query->limit($limit);
        }

        $versions = $query->get();
        $this->info(($dryRun ? '[DRY-RUN] ' : '')."Found {$versions->count()} local document version(s) eligible for S3 migration (bucket: {$bucket}).");

        $migrated = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($versions as $version) {
            $doc = $version->document;
            if (! $doc) {
                $skipped++;

                continue;
            }

            $sourceDisk = $version->storage_disk ?: 'local';
            if (! Storage::disk($sourceDisk)->exists($version->storage_path)) {
                $this->warn("Missing source file for version #{$version->id}: {$sourceDisk}://{$version->storage_path}");
                $failed++;

                continue;
            }

            $ext = pathinfo($version->safe_filename ?: $version->original_filename, PATHINFO_EXTENSION) ?: 'bin';
            $recordSegment = Str::slug((string) class_basename($doc->subject_type)).'-'.$doc->subject_id;
            $reqSegment = $doc->requirement_uuid ?: 'general';
            $targetKey = "documents/{$recordSegment}/{$reqSegment}/{$doc->uuid}/".Str::uuid()->toString().".{$ext}";

            if ($dryRun) {
                $this->line("  [DRY-RUN] v{$version->id}: {$sourceDisk}://{$version->storage_path} -> s3://{$bucket}/{$targetKey}");
                $migrated++;

                continue;
            }

            try {
                $contents = Storage::disk($sourceDisk)->get($version->storage_path);
                $sourceHash = hash('sha256', $contents);

                Storage::disk('s3')->put($targetKey, $contents, ['visibility' => 'private']);

                $destContents = Storage::disk('s3')->get($targetKey);
                $destHash = hash('sha256', $destContents);

                if ($sourceHash !== $destHash || ($version->sha256_hash && $destHash !== $version->sha256_hash)) {
                    Storage::disk('s3')->delete($targetKey);
                    $this->error("Checksum mismatch for version #{$version->id}; rolled back S3 object.");
                    $failed++;

                    continue;
                }

                $oldValues = ['storage_disk' => $version->storage_disk, 'storage_path' => $version->storage_path];
                $version->update([
                    'storage_disk' => 's3',
                    'bucket' => $bucket,
                    'storage_path' => $targetKey,
                    'sha256_hash' => $destHash,
                ]);

                $auditLogger->log(
                    'document_version.migrated_to_s3',
                    DocumentVersion::class,
                    $version->id,
                    $oldValues,
                    ['storage_disk' => 's3', 'bucket' => $bucket, 'storage_path' => $targetKey, 'sha256' => $destHash],
                );

                // Retain original local file until recovery verification is complete.
                $migrated++;
            } catch (\Throwable $e) {
                $this->error("Failed version #{$version->id}: {$e->getMessage()}");
                $failed++;
            }
        }

        $this->info("Completed: migrated={$migrated}, skipped={$skipped}, failed={$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
