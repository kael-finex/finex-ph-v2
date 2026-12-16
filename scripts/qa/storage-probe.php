<?php

use Aws\S3\Exception\S3Exception;
use Aws\S3\S3Client;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('filesystems.disks.s3.endpoint') !== 'http://127.0.0.1:19632' || config('filesystems.disks.s3.bucket') !== 'finex-qa-832') {
    throw new LogicException('QA bucket required.');
}
$client = new S3Client(['version' => 'latest', 'region' => 'us-east-1', 'endpoint' => config('filesystems.disks.s3.endpoint'), 'use_path_style_endpoint' => true,
    'credentials' => ['key' => config('filesystems.disks.s3.key'), 'secret' => config('filesystems.disks.s3.secret')]]);
$bucket = 'finex-qa-832';
$key = 'qa-probes/'.Str::uuid().'.txt';
$v1 = $client->putObject(['Bucket' => $bucket, 'Key' => $key, 'Body' => 'Synthetic first version']);
$v2 = $client->putObject(['Bucket' => $bucket, 'Key' => $key, 'Body' => 'Synthetic second version']);
$old = $client->getObject(['Bucket' => $bucket, 'Key' => $key, 'VersionId' => $v1['VersionId']]);
$denied = false;
try {
    $client->listObjectsV2(['Bucket' => 'finex-qa-denied']);
} catch (S3Exception $ex) {
    $denied = $ex->getStatusCode() === 403;
}
$anonymous = Http::get('http://127.0.0.1:19632/'.$bucket.'/'.$key)->status();
$result = ['bucket' => $bucket, 'private_anonymous_denied' => $anonymous === 403, 'restricted_identity_denies_other_bucket' => $denied,
    'native_version_ids_distinct' => (string) $v1['VersionId'] !== (string) $v2['VersionId'],
    'historical_checksum_matches' => hash('sha256', (string) $old['Body']) === hash('sha256', 'Synthetic first version'),
    'versioning' => $client->getBucketVersioning(['Bucket' => $bucket])['Status'], 'scanner' => 'ENVIRONMENT BLOCKED: no scanner provisioned; no live files marked clean'];
file_put_contents($argv[1], json_encode($result, JSON_PRETTY_PRINT));
if (! $denied || $anonymous !== 403 || ! $result['native_version_ids_distinct'] || ! $result['historical_checksum_matches']) {
    exit(1);
}
echo "Live private bucket, restricted IAM, native versions and checksum assertions passed.\n";
