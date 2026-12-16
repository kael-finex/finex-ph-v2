<?php

namespace App\Console\Commands;

use Database\Seeders\SyntheticDemoDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SeedSyntheticDemoCommand extends Command
{
    protected $signature = 'demo:seed
        {--dataset=finex-demo : Stable dataset identifier for operator evidence}
        {--dry-run : Validate safety and report existing demo markers without writing}
        {--reset : Request a demo-only reset (never affects production records)}
        {--confirm-reset : Explicitly confirm the requested demo reset}';

    protected $description = 'Seed deterministic synthetic FINEX demonstration data with production safeguards';

    public function handle(DatabaseManager $db): int
    {
        if (app()->environment('production')) {
            $this->error('Synthetic demo data is prohibited in production.');

            return self::FAILURE;
        }

        $dataset = trim((string) $this->option('dataset'));
        if ($dataset === '' || ! preg_match('/^[a-z0-9][a-z0-9_-]{2,63}$/', $dataset)) {
            $this->error('Dataset must use 3-64 lowercase letters, numbers, hyphens or underscores.');

            return self::FAILURE;
        }

        if ($this->option('reset') && ! $this->option('confirm-reset')) {
            $this->error('A demo reset requires --confirm-reset. No records were changed.');

            return self::FAILURE;
        }

        if ($this->option('reset')) {
            $this->error('Reset is intentionally unavailable until every demo-owned table has a verified dependency-safe cleanup plan.');

            return self::FAILURE;
        }

        $expectedDatabase = trim((string) config('finex.demo_database'));
        $actualDatabase = (string) $db->connection()->getDatabaseName();
        if ($expectedDatabase === '' || $actualDatabase !== $expectedDatabase) {
            $this->error('Demo seeding requires FINEX_DEMO_DATABASE to exactly match the isolated active database.');

            return self::FAILURE;
        }

        foreach ([
            'clients' => ['client_code', 'CL-DEMO-%'],
            'loan_accounts' => ['account_no', 'LN-DEMO-%'],
            'journal_entries' => ['entry_number', 'JE-DEMO-%'],
            'accounting_payments' => ['payment_number', 'PAY-DISB-%'],
        ] as $table => [$column, $demoPattern]) {
            $query = DB::table($table);
            if ($table === 'accounting_payments') {
                $query->whereNotIn($column, ['PAY-DISB-0001', 'PAY-FEE-0001', 'PAY-COL-0001']);
            } else {
                $query->where($column, 'not like', $demoPattern);
            }
            if ($query->exists()) {
                $this->error("Demo seeding refused: {$table} contains records outside the synthetic dataset.");

                return self::FAILURE;
            }
        }

        $this->info("Dataset: {$dataset}");
        if ($this->option('dry-run')) {
            $this->info('Dry run complete. No records were changed.');

            return self::SUCCESS;
        }

        try {
            $db->connection()->transaction(function (): void {
                $this->call(SyntheticDemoDataSeeder::class);
            });
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Synthetic demonstration data seeded through the existing domain seeder.');

        return self::SUCCESS;
    }
}
