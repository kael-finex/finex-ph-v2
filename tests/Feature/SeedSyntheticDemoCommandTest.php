<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedSyntheticDemoCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_refuses_unmarked_or_populated_database_even_for_dry_run(): void
    {
        config()->set('finex.demo_database', null);
        $this->artisan('demo:seed', ['--dry-run' => true])->assertFailed();

        config()->set('finex.demo_database', ':memory:');
        $this->artisan('demo:seed', ['--dry-run' => true])->assertSuccessful();

        Client::query()->create([
            'client_code' => 'REAL-001',
            'client_type' => 'corporate',
            'display_name' => 'Protected test record',
            'status' => 'active',
        ]);
        $this->artisan('demo:seed', ['--dry-run' => true])->assertFailed();
        $this->assertDatabaseHas('clients', ['client_code' => 'REAL-001']);
    }
}
