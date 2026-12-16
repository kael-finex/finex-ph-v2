<?php

use App\Domain\Clients\ClientService;
use App\Domain\Lending\IndustryChecklistService;
use App\Domain\Pipeline\PipelineTransitionService;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || config('database.connections.mysql.database') !== 'finex_qa_832_runtime' || (int) config('database.connections.mysql.port') !== 13362) {
    throw new LogicException('Dedicated QA schema required.');
}
$f = json_decode(file_get_contents($argv[1].'/fixtures.json'), true);
$cro = User::findOrFail($f['users']['Client Relations Officer']['id']);
Auth::login($cro);
$out = ['mode' => 'Actual official CRO domain service lifecycle on isolated MariaDB/MinIO; not browser certification', 'steps' => []];
$contact = app(ClientService::class)->createClient(['client_type' => 'individual', 'first_name' => 'Synthetic', 'last_name' => 'Lifecycle '.Str::random(6), 'assigned_cro_id' => $cro->id], $cro);
$out['steps'][] = ['step' => 1, 'status' => 'EXECUTED', 'evidence' => 'Synthetic contact/client persisted', 'id' => $contact->id];
$industry = Industry::where('code', 'IND-01')->firstOrFail();
$lead = Lead::create(['company_or_name' => 'Synthetic actual-role lifecycle '.Str::random(6), 'lead_source' => 'referral', 'stage' => 'new', 'assigned_cro_id' => $cro->id, 'created_by' => $cro->id, 'industry_id' => $industry->id]);
app(IndustryChecklistService::class)->syncLeadChecklist($lead, $industry->id, $cro);
$out['steps'][] = ['step' => 2, 'status' => 'EXECUTED', 'evidence' => 'CRO-created Lead persisted', 'id' => $lead->id];
$out['steps'][] = ['step' => 3, 'status' => 'EXECUTED', 'evidence' => 'IND-01 selected'];
$out['steps'][] = ['step' => 4, 'status' => 'EXECUTED', 'evidence' => 'Dynamic checklist rows', 'count' => $lead->checklistItems()->count()];
foreach ([5 => 'contacted', 6 => 'qualified', 7 => 'requirements_collected'] as $n => $stage) {
    $lead = app(PipelineTransitionService::class)->transitionLead($lead, $stage, $cro);
    if ($lead->fresh()->stage !== $stage) {
        throw new LogicException('Stage mismatch');
    }$out['steps'][] = ['step' => $n, 'status' => 'EXECUTED', 'persisted_stage' => $stage];
}
$item = $lead->checklistItems()->where('requirement_level', 'required')->where('is_provisional', false)->firstOrFail();
$file = UploadedFile::fake()->createWithContent('synthetic-lifecycle.txt', 'Synthetic non-confidential QA evidence');
$item = app(IndustryChecklistService::class)->uploadDocumentForChecklistItem($lead, $item, $file, 'Synthetic scanner-unavailable fixture', $cro);
$v = $item->document->versions()->first();
$stored = Storage::disk($v->storage_disk)->get($v->storage_path);
if (hash('sha256', $stored) !== $v->sha256_hash || $v->scan_status !== 'scanner_unavailable') {
    throw new LogicException('Unexpected storage or scanner verdict');
}
$out['steps'][] = ['step' => 8, 'status' => 'EXECUTED', 'document_id' => $item->document_id, 'scan_status' => $v->scan_status, 'checksum_matches' => true, 'native_version_recorded' => (bool) $v->s3_version_id];
try {
    app(PipelineTransitionService::class)->transitionLead($lead, 'complete', $cro);
    throw new RuntimeException('Unsafe transition accepted');
} catch (LogicException $e) {
    $out['steps'][] = ['step' => 9, 'status' => 'ENVIRONMENT BLOCKED', 'reason' => $e->getMessage(), 'persisted_stage' => $lead->fresh()->stage];
}
for ($i = 10; $i <= 27; $i++) {
    $out['steps'][] = ['step' => $i, 'status' => 'NOT TESTED', 'reason' => 'Upstream clean evidence gate blocked; stakeholder approval/templates/financial ownership remain unresolved. No bypass or synthetic clean verdict used.'];
}
file_put_contents($argv[2], json_encode($out, JSON_PRETTY_PRINT));
echo 'Actual-role lifecycle executed through live upload; downstream clean-evidence gate remains blocked.'.PHP_EOL;
