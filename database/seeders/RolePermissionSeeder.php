<?php

namespace Database\Seeders;

use App\Models\Admin\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $guard = config('admin_permissions.guard', 'admin');
        $superAdminName = config('admin_permissions.super_admin_role', 'Super Admin');
        $allActions = config('admin_permissions.actions', []);
        $modules = config('admin_permissions.modules', []);

        // Non-destructive sync: preserve existing custom roles and their assigned permissions.
        Role::firstOrCreate(['name' => $superAdminName, 'guard_name' => $guard]);

        $allPermissionNames = [];
        foreach ($modules as $moduleKey => $module) {
            $moduleName = $module['label'] ?? ucfirst(str_replace('_', ' ', $moduleKey));
            $actions = $module['actions'] ?? $allActions;

            foreach ($actions as $action) {
                $name = $moduleKey . '.' . $action;
                Permission::updateOrCreate(
                    ['name' => $name, 'guard_name' => $guard],
                    ['module_name' => $moduleName]
                );
                $allPermissionNames[] = $name;
            }
        }

        // Sync Branch guard permissions
        $branchGuard = config('branch_permissions.guard', 'branch');
        $branchAdminRoleName = config('branch_permissions.admin_role', 'Branch Admin');
        $branchModules = config('branch_permissions.modules', []);
        $branchPermissionNames = [];

        foreach ($branchModules as $moduleKey => $module) {
            $moduleName = $module['label'] ?? ucfirst(str_replace('_', ' ', $moduleKey));
            foreach ($module['actions'] ?? [] as $action) {
                $name = $moduleKey . '.' . $action;
                Permission::updateOrCreate(
                    ['name' => $name, 'guard_name' => $branchGuard],
                    ['module_name' => $moduleName]
                );
                $branchPermissionNames[] = $name;
            }
        }

        // Sync default Branch Admin role permissions for all Branch Admin roles
        $branchAdminRole = Role::firstOrCreate([
            'name' => $branchAdminRoleName,
            'guard_name' => $branchGuard,
            'branch_id' => null,
        ]);
        $branchAdminRole->syncPermissions($branchPermissionNames);

        Role::where('guard_name', $branchGuard)
            ->where('name', $branchAdminRoleName)
            ->each(function (Role $role) use ($branchPermissionNames) {
                $role->syncPermissions($branchPermissionNames);
            });

        $superAdmin = Role::findByName($superAdminName, $guard);
        $superAdmin->syncPermissions($allPermissionNames);

        // Ensure every existing Super Admin user keeps full access.
        Admin::query()
            ->whereHas('roles', function ($q) use ($superAdminName, $guard) {
                $q->where('name', $superAdminName)->where('guard_name', $guard);
            })
            ->each(function (Admin $admin) use ($superAdmin) {
                $admin->syncRoles([$superAdmin]);
            });

        // Also grant Super Admin role to first admin if nobody has it yet.
        if (!Admin::role($superAdminName)->exists()) {
            $first = Admin::query()->orderBy('id')->first();
            if ($first) {
                $first->assignRole($superAdmin);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command?->info('Admin permissions synced safely: ' . count($allPermissionNames) . ' permissions → Super Admin.');
    }
}
