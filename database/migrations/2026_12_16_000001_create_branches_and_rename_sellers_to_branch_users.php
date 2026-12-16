<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('branches')) {
            Schema::create('branches', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code', 32)->unique();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_main')->default(false)->index();
                $table->boolean('status')->default(true)->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        // Seed Main Branch (id = 1) if not exists
        if (!DB::table('branches')->where('is_main', true)->exists()) {
            DB::table('branches')->insert([
                'id' => 1,
                'name' => 'Main Branch',
                'code' => 'MAIN',
                'is_main' => true,
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Rename sellers -> branch_users
        if (Schema::hasTable('sellers') && !Schema::hasTable('branch_users')) {
            Schema::rename('sellers', 'branch_users');
        }

        if (Schema::hasTable('branch_users')) {
            Schema::table('branch_users', function (Blueprint $table) {
                if (!Schema::hasColumn('branch_users', 'branch_id')) {
                    $table->unsignedBigInteger('branch_id')->default(1)->after('id')->index();
                }
                if (!Schema::hasColumn('branch_users', 'status')) {
                    $table->boolean('status')->default(true)->after('password');
                }
            });

            // Ensure existing rows point to Main Branch
            DB::table('branch_users')->whereNull('branch_id')->update(['branch_id' => 1]);
        }

        // Add branch_id to roles table for branch-scoped roles
        if (Schema::hasTable('roles') && !Schema::hasColumn('roles', 'branch_id')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->unsignedBigInteger('branch_id')->nullable()->after('guard_name')->index();
            });
        }

        // Migrate Spatie guard & morph class from seller -> branch
        if (Schema::hasTable('roles')) {
            DB::table('roles')->where('guard_name', 'seller')->update(['guard_name' => 'branch']);
        }
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('guard_name', 'seller')->update(['guard_name' => 'branch']);
        }
        if (Schema::hasTable('model_has_roles')) {
            DB::table('model_has_roles')
                ->where('model_type', 'App\\Models\\Seller\\Seller')
                ->update(['model_type' => 'App\\Models\\Branch\\BranchUser']);
        }
        if (Schema::hasTable('model_has_permissions')) {
            DB::table('model_has_permissions')
                ->where('model_type', 'App\\Models\\Seller\\Seller')
                ->update(['model_type' => 'App\\Models\\Branch\\BranchUser']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('model_has_roles')) {
            DB::table('model_has_roles')
                ->where('model_type', 'App\\Models\\Branch\\BranchUser')
                ->update(['model_type' => 'App\\Models\\Seller\\Seller']);
        }
        if (Schema::hasTable('model_has_permissions')) {
            DB::table('model_has_permissions')
                ->where('model_type', 'App\\Models\\Branch\\BranchUser')
                ->update(['model_type' => 'App\\Models\\Seller\\Seller']);
        }
        if (Schema::hasTable('roles')) {
            DB::table('roles')->where('guard_name', 'branch')->update(['guard_name' => 'seller']);
            if (Schema::hasColumn('roles', 'branch_id')) {
                Schema::table('roles', function (Blueprint $table) {
                    $table->dropColumn('branch_id');
                });
            }
        }
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('guard_name', 'branch')->update(['guard_name' => 'seller']);
        }

        if (Schema::hasTable('branch_users') && !Schema::hasTable('sellers')) {
            Schema::table('branch_users', function (Blueprint $table) {
                if (Schema::hasColumn('branch_users', 'branch_id')) {
                    $table->dropColumn('branch_id');
                }
                if (Schema::hasColumn('branch_users', 'status')) {
                    $table->dropColumn('status');
                }
            });
            Schema::rename('branch_users', 'sellers');
        }

        Schema::dropIfExists('branches');
    }
};
