<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $perms = [
            'expense.list',
            'expense.create',
            'expense.edit',
            'expense.delete',
        ];

        $created = [];
        foreach ($perms as $name) {
            $created[] = Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'admin'],
                ['module_name' => 'Expenses']
            );
        }

        $roles = Role::where('guard_name', 'admin')
            ->whereIn('name', ['Super Admin', 'manager'])
            ->get();

        foreach ($roles as $role) {
            $role->givePermissionTo($created);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::where('guard_name', 'admin')
            ->whereIn('name', ['expense.list', 'expense.create', 'expense.edit', 'expense.delete'])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
