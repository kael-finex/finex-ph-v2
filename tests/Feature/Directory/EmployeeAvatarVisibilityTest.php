<?php

namespace Tests\Feature\Directory;

use App\Models\User;
use Database\Seeders\OfficialRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EmployeeAvatarVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OfficialRolesSeeder::class);
    }

    public function test_crm_and_lending_roles_can_view_employee_avatars_and_profiles(): void
    {
        Storage::fake('local');

        $target = User::factory()->create(['account_status' => 'active']);
        $target->employeeProfile()->create([
            'avatar_path' => 'employee-avatars/'.$target->id.'/synthetic.png',
            'avatar_mime' => 'image/png',
        ]);
        Storage::disk('local')->put('employee-avatars/'.$target->id.'/synthetic.png', 'synthetic image bytes');

        foreach (['Client Relations Officer', 'Credit Assessment Department'] as $role) {
            $viewer = User::factory()->create(['account_status' => 'active']);
            $viewer->assignRole($role);

            $this->actingAs($viewer)
                ->get(route('directory.employees.avatar', $target))
                ->assertOk();

            $this->actingAs($viewer)
                ->getJson(route('directory.employees.show', $target))
                ->assertOk()
                ->assertJsonPath('employee.avatar', route('directory.employees.avatar', $target));
        }
    }
}
