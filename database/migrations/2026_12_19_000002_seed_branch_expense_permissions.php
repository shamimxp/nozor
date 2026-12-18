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
                ['name' => $name, 'guard_name' => 'branch'],
                ['module_name' => 'Expenses']
            );
        }

        // Grant to Super Admin, Branch Admin, and manager roles on branch guard
        $roles = Role::where('guard_name', 'branch')
            ->whereIn('name', ['Super Admin', 'Branch Admin', 'manager'])
            ->get();

        foreach ($roles as $role) {
            $role->givePermissionTo($created);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::where('guard_name', 'branch')
            ->whereIn('name', ['expense.list', 'expense.create', 'expense.edit', 'expense.delete'])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
