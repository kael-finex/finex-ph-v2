<?php

namespace App\Console\Commands;

use Database\Seeders\IsolatedLendingQaSeeder;
use Illuminate\Console\Command;

class SeedIsolatedLendingQaCommand extends Command
{
    protected $signature = 'finex:seed-isolated-lending-qa {--force : Confirm the guarded isolated environment explicitly}';

    protected $description = 'Seed fictional lending QA users into a separately named local QA database';

    public function handle(): int
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        $isolated = (bool) env('FINEX_QA_ISOLATED', false);
        $isLocal = app()->environment('local', 'testing');
        if (! $this->option('force') || ! $isolated || ! $isLocal || ! str_ends_with(strtolower($database), '_qa')) {
            $this->error('Refusing to seed: require --force, FINEX_QA_ISOLATED=true, local/testing environment, and a database name ending in _qa.');

            return self::FAILURE;
        }
        if (! env('FINEX_QA_SEED_PASSWORD')) {
            $this->error('Set FINEX_QA_SEED_PASSWORD only in the isolated QA environment; no password is embedded in the seeder.');

            return self::FAILURE;
        }

        $this->call('db:seed', ['--class' => IsolatedLendingQaSeeder::class, '--force' => true]);
        $this->info('Isolated fictional lending QA users seeded. Normal authentication and RBAC remain active.');

        return self::SUCCESS;
    }
}
