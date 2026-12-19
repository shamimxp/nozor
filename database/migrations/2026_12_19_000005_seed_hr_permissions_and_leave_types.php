<?php

use App\Models\HrLeaveType;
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
            'hr.list',
            'hr.create',
            'hr.edit',
            'hr.delete',
            'hr.approve',
            'hr.payroll',
        ];

        $created = [];
        foreach ($perms as $name) {
            $created[] = Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'admin'],
                ['module_name' => 'HR']
            );
        }

        $roles = Role::where('guard_name', 'admin')
            ->whereIn('name', ['Super Admin', 'manager'])
            ->get();

        foreach ($roles as $role) {
            $role->givePermissionTo($created);
        }

        // Seed standard default leave types (shared across branches)
        $defaultLeaveTypes = [
            ['name' => 'Casual Leave', 'annual_quota' => 10, 'is_paid' => true, 'status' => 'active'],
            ['name' => 'Sick Leave', 'annual_quota' => 14, 'is_paid' => true, 'status' => 'active'],
            ['name' => 'Annual Leave', 'annual_quota' => 15, 'is_paid' => true, 'status' => 'active'],
            ['name' => 'Unpaid Leave', 'annual_quota' => null, 'is_paid' => false, 'status' => 'active'],
        ];

        foreach ($defaultLeaveTypes as $lt) {
            HrLeaveType::firstOrCreate(
                ['name' => $lt['name'], 'branch_id' => null],
                $lt
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::where('guard_name', 'admin')
            ->whereIn('name', ['hr.list', 'hr.create', 'hr.edit', 'hr.delete', 'hr.approve', 'hr.payroll'])
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
