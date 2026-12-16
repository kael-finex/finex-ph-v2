<?php

use App\Domain\Lending\InvestigationSchedulingService;
use App\Models\CreditInvestigation;
use App\Models\LoanApplication;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.connections.mysql.database') !== 'finex_qa_832_runtime' || (int) config('database.connections.mysql.port') !== 13362) {
    throw new LogicException('Dedicated QA schema required.');
}
$runtime = $argv[1];
$fixture = json_decode(file_get_contents($runtime.'/fixtures.json'), true);
$mode = ($argv[2] ?? '') === 'worker' ? ($argv[5] ?? 'overlap') : ($argv[3] ?? 'overlap');
$ci = User::query()->findOrFail($fixture['users']['Credit Investigator']['id']);
if (($argv[2] ?? '') === 'worker') {
    $index = (int) ($argv[6] ?? 0);
    $target = (int) ($argv[7] ?? $ci->id);
    $data = ['assigned_investigator_id' => $target, 'scheduled_date' => $argv[4], 'start_time' => ($index === 1 && $mode === 'adjacent') ? '10:00' : (($index === 1 && in_array($mode, ['nonoverlap', 'rollback'], true)) ? '11:00' : '09:00'), 'end_time' => ($index === 1 && $mode === 'adjacent') ? '11:00' : (($index === 1 && in_array($mode, ['nonoverlap', 'rollback'], true)) ? '12:00' : '10:00'), 'visit_type' => 'business', 'location' => 'Synthetic concurrency fixture'];
    try {
        $svc = app(InvestigationSchedulingService::class);
        if (in_array($mode, ['reschedule', 'reassignment', 'cancel-reschedule'], true)) {
            $appointment = CreditInvestigation::query()->findOrFail((int) $argv[3]);
            $actor = $mode === 'reassignment' ? User::query()->findOrFail($fixture['users']['Credit Assessment Department']['id']) : $ci;
            if ($mode === 'cancel-reschedule' && $index === 0) {
                $svc->cancelAppointment($appointment, 'Synthetic race cancellation', $actor);
            } else {
                $svc->rescheduleAppointment($appointment, $data, $actor);
            }
        } else {
            $record = LoanApplication::query()->findOrFail((int) $argv[3]);
            if ($mode === 'rollback' && $index === 0) {
                DB::transaction(function () use ($svc, $record, $data, $ci) {
                    $svc->scheduleAppointment($record, $data, $ci);
                    throw new RuntimeException('Expected synthetic rollback');
                }, 3);
            } else {
                $svc->scheduleAppointment($record, $data, $ci);
            }
        }
        echo 'committed';
    } catch (Throwable $e) {
        echo get_class($e).': '.$e->getMessage();
    }
    exit;
}
$base = LoanApplication::query()->findOrFail($fixture['opportunity']);
$ids = [];
$appointments = [];
$date = '2027-'.str_pad((string) random_int(1, 12), 2, '0', STR_PAD_LEFT).'-'.str_pad((string) random_int(1, 28), 2, '0', STR_PAD_LEFT);
for ($i = 0; $i < 2; $i++) {
    $record = $base->replicate(['uuid', 'application_no']);
    $record->opportunity_stage = 'scheduled';
    $record->save();
    $ids[] = $record->id;
    $appointments[] = CreditInvestigation::query()->create(['loan_application_id' => $record->id, 'investigation_type' => 'external', 'visit_type' => 'business', 'assigned_investigator_id' => $ci->id, 'scheduled_date' => '2026-12-25', 'start_time' => $i === 0 ? '12:00' : '14:00', 'end_time' => $i === 0 ? '13:00' : '15:00', 'appointment_status' => in_array($mode, ['reschedule', 'reassignment', 'cancel-reschedule'], true) ? 'scheduled' : 'completed', 'status' => 'scheduled']);
}
$sequence = $ids[0];
$date = sprintf('%04d-%02d-%02d', 2030 + intdiv($sequence, 336), 1 + intdiv($sequence % 336, 28), 1 + ($sequence % 28));
$target = $ci->id;
if ($mode === 'reassignment') {
    $user = User::factory()->create(['account_status' => 'active']);
    $user->assignRole('Credit Investigator');
    $target = $user->id;
}
DB::beginTransaction();
if ($mode === 'cancel-reschedule') {
    CreditInvestigation::query()->whereKey($appointments[0]->id)->lockForUpdate()->firstOrFail();
} else {
    User::query()->whereKey($target)->lockForUpdate()->firstOrFail();
}
$processes = [];
foreach ($ids as $i => $id) {
    $processes[] = proc_open([PHP_BINARY, __FILE__, $runtime, 'worker', (string) (in_array($mode, ['reschedule', 'reassignment', 'cancel-reschedule'], true) ? $appointments[$mode === 'cancel-reschedule' ? 0 : $i]->id : $id), $date, $mode, (string) $i, (string) $target], [0 => ['pipe', 'r'], 1 => ['file', $runtime.'/race-'.$i.'.txt', 'w'], 2 => ['file', $runtime.'/race-'.$i.'-err.txt', 'w']], $pipes);
}
$deadline = microtime(true) + 15;
$waiting = 0;
while (microtime(true) < $deadline) {
    $waiting = collect(DB::select('SHOW PROCESSLIST'))->filter(fn ($p) => str_contains(strtolower((string) $p->Info), $mode === 'cancel-reschedule' ? 'from `credit_investigations`' : 'from `users`') && str_contains(strtolower((string) $p->Info), 'for update'))->count();
    if ($waiting >= 2) {
        break;
    }
    usleep(20000);
}
DB::commit();
foreach ($processes as $p) {
    proc_close($p);
}
$count = CreditInvestigation::query()->whereIn('loan_application_id', $ids)->where('scheduled_date', $date)->where('appointment_status', 'scheduled')->count();
$result = ['scenario' => $mode, 'engine' => DB::selectOne('SELECT VERSION() as version')->version, 'isolation' => DB::selectOne('SELECT @@transaction_isolation as level')->level, 'independent_waiting_connections' => $waiting, 'committed_overlapping_appointments' => $count, 'worker_results' => [file_get_contents($runtime.'/race-0.txt'), file_get_contents($runtime.'/race-1.txt')]];
file_put_contents($argv[2], json_encode($result, JSON_PRETTY_PRINT));
echo json_encode($result).PHP_EOL;
$expected = in_array($mode, ['adjacent', 'nonoverlap'], true) ? 2 : 1;
$pass = $mode === 'cancel-reschedule' ? ($count <= 1 && count(array_filter($result['worker_results'], fn ($v) => $v === 'committed')) === 1) : $count === $expected;
exit($waiting >= 2 && $pass ? 0 : 1);
