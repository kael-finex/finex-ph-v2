<?php

use App\Domain\Clients\ClientService;
use App\Domain\Lending\InvestigationSchedulingService;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\User;
use Database\Seeders\ChecklistCatalogSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\IndustryChecklist75Seeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Database\Seeders\PipelineStageSeeder;
use Illuminate\Contracts\Console\Kernel;

// CLI-only synthetic data. Refuse every database except the dedicated QA schema.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || config('database.connections.mysql.host') !== '127.0.0.1'
    || (int) config('database.connections.mysql.port') !== 13362 || config('database.connections.mysql.database') !== 'finex_qa_832_runtime') {
    throw new LogicException('Synthetic seeding requires the dedicated Phase 8.3.2 QA instance.');
}
$password = trim(file_get_contents($argv[1] ?? ''));
if (strlen($password) < 20) {
    throw new LogicException('Provide a generated QA-only password file.');
}
foreach ([Phase4PermissionSeeder::class, Phase5PermissionSeeder::class,
    EnterpriseOrgAndRbacSeeder::class, PipelineStageSeeder::class,
    ChecklistCatalogSeeder::class, IndustryChecklist75Seeder::class,
    OfficialRolesSeeder::class] as $seeder) {
    app($seeder)->run();
}
$roles = [];
foreach (OfficialRolesSeeder::OFFICIAL_ROLES as $i => $role) {
    $user = User::factory()->create(['name' => 'Synthetic QA '.($i + 1), 'email' => 'role'.($i + 1).'@qa.invalid',
        'password' => $password, 'account_status' => 'active', 'must_change_password' => false, 'two_factor_confirmed_at' => now()]);
    $user->assignRole($role);
    $roles[$role] = $user;
}
$cro = $roles['Client Relations Officer'];
$cad = $roles['Credit Assessment Department'];
$ci = $roles['Credit Investigator'];
$client = app(ClientService::class)->createClient(['client_type' => 'corporate', 'registered_name' => 'Synthetic QA Company', 'assigned_cro_id' => $cro->id], $cro);
$leadIds = [];
foreach (['new', 'contacted', 'qualified', 'requirements_collected'] as $i => $stage) {
    $lead = Lead::query()->create(['company_or_name' => 'Synthetic QA Lead '.($i + 1), 'lead_source' => 'referral',
        'assigned_cro_id' => $cro->id, 'created_by' => $cro->id, 'stage' => $stage, 'priority' => 'normal']);
    $leadIds[$stage] = $lead->id;
}
$opportunity = LoanApplication::query()->create(['primary_client_id' => $client->id, 'requested_amount' => 1000,
    'loan_purpose' => 'Synthetic QA only', 'opportunity_stage' => 'new', 'status' => 'intake', 'assigned_cro_id' => $cro->id, 'assigned_cad_id' => $cad->id, 'created_by' => $cro->id]);
$appointment = app(InvestigationSchedulingService::class)->scheduleAppointment($opportunity, [
    'assigned_investigator_id' => $ci->id, 'scheduled_date' => '2026-12-22', 'start_time' => '09:00', 'end_time' => '10:00', 'visit_type' => 'business', 'location' => 'Synthetic QA location'], $cad);
$out = ['users' => collect($roles)->map(fn ($u) => ['id' => $u->id, 'email' => $u->email])->all(), 'leads' => $leadIds, 'opportunity' => $opportunity->id, 'appointment' => $appointment->id];
file_put_contents($argv[2], json_encode($out, JSON_PRETTY_PRINT));
echo "Created synthetic records and nine role accounts in the dedicated QA schema.\n";
