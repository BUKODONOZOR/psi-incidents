<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Artisan;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('cache:clear');
        app()['cache']->forget('spatie.permission.cache');

        $permissions = [
            'incidents.view',
            'incidents.create',
            'incidents.update',
            'incidents.delete',
            'incidents.assign',
            'incidents.export',
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.manage_permissions',
            'audits.view',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions($permissions);

        $agent = Role::firstOrCreate(['name' => 'agent', 'guard_name' => 'web']);
        $agent->syncPermissions([
            'incidents.view', 'incidents.create', 'incidents.update',
            'incidents.assign', 'incidents.export', 'users.view',
        ]);

        $user = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
        $user->syncPermissions(['incidents.view', 'incidents.create']);
    }
}
