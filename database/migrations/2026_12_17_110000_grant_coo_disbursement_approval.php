<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::findOrCreate('disbursements.approve', 'web');
        $role = Role::query()->where('name', 'Chief Operating Officer')->where('guard_name', 'web')->first();

        if ($role) {
            $role->givePermissionTo($permission);
        }
    }

    public function down(): void
    {
        $permission = Permission::query()->where('name', 'disbursements.approve')->where('guard_name', 'web')->first();
        $role = Role::query()->where('name', 'Chief Operating Officer')->where('guard_name', 'web')->first();

        if ($permission && $role) {
            $role->revokePermissionTo($permission);
        }
    }
};
