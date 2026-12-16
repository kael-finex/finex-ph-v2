<?php

use App\Domain\Lending\IndustryChecklistService;
use App\Domain\Lending\InvestigationSchedulingService;
use App\Models\Industry;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.connections.mysql.database') !== 'finex_qa_832_runtime') {
    throw new LogicException('QA schema required.');
}
$fixture = json_decode(file_get_contents($argv[1].'/fixtures.json'), true);
$actor = User::query()->findOrFail($fixture['users']['Client Relations Officer']['id']);
$industry = Industry::query()->where('code', 'IND-01')->firstOrFail();
foreach ($fixture['leads'] as $id) {
    $lead = Lead::query()->findOrFail($id);
    $lead->update(['industry_id' => $industry->id]);
    app(IndustryChecklistService::class)->syncLeadChecklist($lead, $industry->id, $actor);
}
$fresh = Lead::query()->findOrFail($fixture['leads']['qualified'])->replicate(['uuid', 'lead_code']);
$fresh->stage = 'qualified';
$fresh->save();
app(IndustryChecklistService::class)->syncLeadChecklist($fresh, $industry->id, $actor);
$fixture['leads']['qualified'] = $fresh->id;
$newApp = LoanApplication::query()->findOrFail($fixture['opportunity'])->replicate(['uuid', 'application_no']);
$newApp->opportunity_stage = 'new';
$newApp->save();
$cad = User::query()->findOrFail($fixture['users']['Credit Assessment Department']['id']);
app(InvestigationSchedulingService::class)->scheduleAppointment($newApp, ['assigned_investigator_id' => $fixture['users']['Credit Investigator']['id'], 'scheduled_date' => sprintf('%04d-%02d-%02d', 2028 + intdiv($newApp->id, 336), 1 + intdiv($newApp->id % 336, 28), 1 + ($newApp->id % 28)), 'start_time' => '09:00', 'end_time' => '10:00', 'visit_type' => 'business', 'location' => 'Synthetic browser fixture'], $cad);
$fixture['opportunity'] = $newApp->id;
file_put_contents($argv[1].'/fixtures.json', json_encode($fixture, JSON_PRETTY_PRINT));
echo "Prepared real industry checklists with zero document evidence for synthetic board records.\n";
