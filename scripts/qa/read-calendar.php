<?php

use App\Models\CreditInvestigation;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || config('database.connections.mysql.database') !== 'finex_qa_832_runtime' || (int) config('database.connections.mysql.port') !== 13362) {
    throw new LogicException('Isolated QA schema required.');
}
echo CreditInvestigation::query()->where('location', $argv[1])->orderByDesc('id')->get(['id', 'scheduled_date', 'start_time', 'end_time', 'appointment_status', 'location'])->toJson();
